<?php

namespace App\Modules\Automations\Services;

use App\Modules\Ai\Services\Copywriter;
use App\Modules\Automations\Jobs\RunAutomation;
use App\Modules\Automations\Models\Automation;
use App\Modules\Automations\Models\AutomationRun;
use App\Modules\Brands\Models\Brand;
use App\Modules\Insights\Services\Notifier;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Services\PostContent;
use App\Modules\Posts\Services\PostWriter;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Support\Str;
use Throwable;

/** Requer o TenantContext da organização. */
class Runner
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly Copywriter $copywriter,
        private readonly PostWriter $writer,
        private readonly PostContent $content,
        private readonly Notifier $notifier,
    ) {}

    public function queue(Automation $automation): AutomationRun
    {
        $run = AutomationRun::create([
            'organization_id' => $automation->organization_id, 'automation_id' => $automation->id,
            'status' => 'queued', 'result' => null, 'error' => null, 'finished_at' => null,
        ]);
        RunAutomation::dispatch($run->organization_id, $run->id)->afterCommit();

        return $run;
    }

    public function run(string $runId): void
    {
        // Só um worker executa cada rodada.
        if (! AutomationRun::whereKey($runId)->where('status', 'queued')->update(['status' => 'running', 'updated_at' => now()])) {
            return;
        }

        $run = AutomationRun::findOrFail($runId);
        $automation = Automation::findOrFail($run->automation_id);

        try {
            $result = $this->execute($automation);
            $run->update(['status' => 'succeeded', 'result' => $result, 'finished_at' => now()]);
            $this->notify($automation, 'automation.completed', 'Automação concluída: '.$automation->name);
        } catch (Throwable $e) {
            if (! $e instanceof ApiException) {
                report($e);
            }

            $run->update([
                'status' => 'failed', 'finished_at' => now(),
                'error' => $e instanceof ApiException ? mb_substr($e->getMessage(), 0, 500) : 'Erro inesperado.',
            ]);
            $this->notify($automation, 'automation.failed', 'Automação falhou: '.$automation->name);
        }
    }

    private function execute(Automation $automation): array
    {
        // A automação age em nome de quem a criou e só enquanto essa pessoa puder criar posts.
        $member = $automation->created_by ? OrganizationMember::where('organization_id', $automation->organization_id)
            ->where('user_id', $automation->created_by)->first() : null;

        if (! $member?->can(Permission::PostsCreate) || ! $member->canAccessWorkspace($automation->workspace_id)) {
            $automation->update(['active' => false, 'next_run_at' => null]);
            throw new ApiException('automation_owner_lost', 'Quem criou a automação não tem mais acesso. Ela foi desativada.', 403);
        }

        $this->tenant->setWorkspace(Workspace::findOrFail($automation->workspace_id));
        $brand = Brand::where('workspace_id', $automation->workspace_id)->findOrFail($automation->brand_id);
        $accounts = SocialAccount::where('workspace_id', $automation->workspace_id)
            ->whereIn('id', $automation->account_ids ?? [])->where('status', '!=', SocialAccount::DISCONNECTED)->get();

        if ($automation->autonomy !== 'suggest' && $accounts->isEmpty()) {
            throw new ApiException('automation_without_account', 'Nenhuma conta de destino disponível.', 422);
        }

        $recent = Post::where('brand_id', $brand->id)->whereNotNull('published_at')
            ->orderByDesc('published_at')->limit(10)->pluck('text')
            ->map(fn ($text) => '- '.Str::limit($text, 200))->implode("\n");

        $generation = $this->copywriter->generate($this->tenant->organization(), $brand, $automation->created_by, array_filter([
            'kind' => $automation->autonomy === 'suggest' ? 'ideas' : 'caption',
            'brief' => $automation->instructions.($recent ? "\n\nPublicações recentes, para não repetir:\n{$recent}" : ''),
            'network' => $accounts->first()?->provider,
            'variants' => $automation->quantity,
        ]));

        $result = ['generation_id' => $generation->id, 'post_ids' => []];

        if ($automation->autonomy === 'suggest') {
            return $result;
        }

        foreach ($generation->output['variants'] as $variant) {
            $post = $this->writer->save(new Post([
                'workspace_id' => $automation->workspace_id, 'created_by' => $automation->created_by,
                'title' => mb_substr($automation->name, 0, 190), 'link' => null, 'utm' => null, 'published_at' => null,
            ]), [
                'brand_id' => $brand->id,
                'text' => trim($variant['text']."\n\n".implode(' ', $variant['hashtags'])),
                'targets' => $accounts->map(fn ($a) => ['account_id' => $a->id])->all(),
            ]);
            $post->log('created', 'Criado pela automação '.$automation->name, userId: $automation->created_by);
            $result['post_ids'][] = $post->id;

            // Só vai para aprovação o que passa na validação da rede.
            $valid = collect($this->content->validate($post))->every(fn ($r) => $r['errors'] === []);

            if ($automation->autonomy === 'approval' && $valid) {
                $post->update(['status' => 'pending_approval']);
                $post->log('submitted', userId: $automation->created_by);
                $this->notifier->send(Permission::PostsApprove, $post->workspace_id, 'post.pending_approval',
                    'Há uma publicação para aprovar', mb_substr($post->text, 0, 100), '/publicacoes/'.$post->id);
            }
        }

        return $result;
    }

    private function notify(Automation $automation, string $type, string $title): void
    {
        $this->notifier->send(Permission::AutomationsManage, $automation->workspace_id, $type, $title, null, '/automacoes/'.$automation->id);
    }
}
