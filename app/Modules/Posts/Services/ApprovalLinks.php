<?php

namespace App\Modules\Posts\Services;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Insights\Services\Notifier;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostApprovalLink;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Aprovação por link: o cliente final responde sem ter conta. */
class ApprovalLinks
{
    public const DAYS = 7;

    public function __construct(private readonly TenantContext $tenant, private readonly PostContent $content) {}

    /** @return array{0: PostApprovalLink, 1: string} o link e o token, que só existe aqui */
    public function create(Post $post, string $userId, ?Carbon $publishAt): array
    {
        if (! in_array($post->status, ['draft', 'pending_approval'], true)) {
            throw new ApiException('invalid_post_status', 'Só rascunhos e posts aguardando aprovação podem ser enviados.', 409);
        }

        $this->assertValid($post);

        // No YouTube, quem publica ou agenda precisa ser a própria pessoa do painel, nunca a resposta de um link.
        if ($publishAt && $post->targets()->whereHas('account', fn ($q) => $q->where('provider', 'youtube'))->exists()) {
            throw new ApiException('human_approval_required', 'Para o YouTube, agende você mesmo depois da aprovação.', 422);
        }

        return DB::transaction(function () use ($post, $userId, $publishAt) {
            if ($post->status === 'draft') {
                $post->update(['status' => 'pending_approval']);
                $post->log('submitted', userId: $userId);
            }

            // Só o link mais novo vale.
            PostApprovalLink::where('post_id', $post->id)->whereNull('revoked_at')->whereNull('decided_at')
                ->update(['revoked_at' => now()]);

            $token = Str::random(48);
            $link = PostApprovalLink::create([
                'post_id' => $post->id, 'created_by' => $userId, 'token_hash' => hash('sha256', $token),
                'content_hash' => $this->hash($post), 'publish_at' => $publishAt, 'expires_at' => now()->addDays(self::DAYS),
            ]);
            Audit::record('post.approval_link_created', $userId, $post->organization_id, $post);

            return [$link, $token];
        });
    }

    public function find(string $token): ?PostApprovalLink
    {
        return $this->tenant->withoutTenant(
            fn () => PostApprovalLink::where('token_hash', hash('sha256', $token))->first()
        );
    }

    /** Executa na organização dona do link. */
    public function within(PostApprovalLink $link, callable $callback): mixed
    {
        return $this->tenant->runFor(Organization::findOrFail($link->organization_id), $callback);
    }

    /** ok | answered | expired | revoked | changed. Chamar dentro de within(). */
    public function state(PostApprovalLink $link, ?Post $post): string
    {
        return match (true) {
            $link->decided_at !== null => 'answered',
            $link->revoked_at !== null => 'revoked',
            $link->expires_at->isPast() => 'expired',
            ! $post || $post->status !== 'pending_approval' || $link->content_hash !== $this->hash($post) => 'changed',
            default => 'ok',
        };
    }

    /** Chamar dentro de within(). Devolve true quando a publicação ficou agendada. */
    public function decide(PostApprovalLink $link, Post $post, bool $approve, string $name, ?string $comment): bool
    {
        $schedule = $approve && $this->canSchedule($link, $post);

        DB::transaction(function () use ($link, $post, $approve, $name, $comment, $schedule) {
            // A condição garante uma resposta só, mesmo com dois toques ao mesmo tempo.
            $claimed = PostApprovalLink::whereKey($link->id)->whereNull('decided_at')->whereNull('revoked_at')->update([
                'decided_at' => now(), 'decision' => $approve ? 'approved' : 'changes',
                'approver_name' => $name, 'comment' => $comment,
            ]);
            $status = ! $approve ? 'draft' : ($schedule ? 'scheduled' : 'approved');

            if (! $claimed || ! Post::whereKey($post->id)->where('status', 'pending_approval')->update(
                ['status' => $status] + ($schedule ? ['scheduled_at' => $link->publish_at] : [])
            )) {
                throw new ApiException('invalid_post_status', 'Esta publicação já foi respondida.', 409);
            }

            $post->refresh();
            $by = "por {$name}, pelo link de aprovação".($comment ? ": {$comment}" : '');
            $post->log($approve ? 'approved' : 'rejected', Str::limit($by, 500, ''));

            if ($schedule) {
                app(PlanLimits::class)->consumePost($post);
                $post->targets()->where('status', '!=', 'published')
                    ->update(['status' => 'scheduled', 'error_code' => null, 'error_message' => null]);
                $post->log('scheduled', 'Agendado para '.$link->publish_at->toIso8601ZuluString());
            }
        });

        app(Notifier::class)->send(
            Permission::PostsApprove, $post->workspace_id, 'post.approval_answer',
            $approve ? "{$name} aprovou uma publicação" : "{$name} pediu ajuste",
            $comment ?: ($post->title ?? mb_substr($post->text, 0, 100)), '/publicacoes/'.$post->id,
            alsoUserIds: [$link->created_by],
        );
        Audit::record($approve ? 'post.approved' : 'post.rejected', null, $post->organization_id, $post, ['approver' => $name]);

        return $schedule;
    }

    /** Agenda só se a data ainda for futura, quem pediu ainda puder publicar e o plano permitir. */
    private function canSchedule(PostApprovalLink $link, Post $post): bool
    {
        if (! $link->publish_at || $link->publish_at->isPast()) {
            return false;
        }

        $member = OrganizationMember::where('organization_id', $post->organization_id)->where('user_id', $link->created_by)->first();

        if (! $member?->can(Permission::PostsPublish) || ! $member->canAccessWorkspace($post->workspace_id)) {
            return false;
        }

        try {
            $this->assertValid($post);
        } catch (ApiException) {
            return false;
        }

        return true;
    }

    private function assertValid(Post $post): void
    {
        app(PlanLimits::class)->assertActive($post->organization_id);

        if (($errors = $this->content->errors($post))->isNotEmpty()) {
            throw new ApiException('post_invalid', $errors->implode(' '), 422);
        }
    }

    private function hash(Post $post): string
    {
        $post->load(['media', 'targets']);

        $content = [
            $post->text, $post->link, $post->utm, $post->format, $post->media->pluck('id')->all(),
            $post->targets->map(fn ($t) => [$t->social_account_id, $t->text])->all(),
        ];

        // Só entra quando existe, para não invalidar os links de aprovação já enviados.
        if ($post->whatsapp_message) {
            $content[] = $post->whatsapp_message;
        }

        return hash('sha256', json_encode($content));
    }
}
