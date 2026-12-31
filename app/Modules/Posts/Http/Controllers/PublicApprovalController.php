<?php

namespace App\Modules\Posts\Http\Controllers;

use App\Modules\Brands\Models\Brand;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostApprovalLink;
use App\Modules\Posts\Services\ApprovalLinks;
use App\Modules\Posts\Services\PostContent;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/** A página que o cliente abre. O token do endereço é a única credencial. */
class PublicApprovalController
{
    private const NETWORKS = [
        'instagram' => 'Instagram', 'facebook' => 'Facebook', 'threads' => 'Threads', 'tiktok' => 'TikTok',
        'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'bluesky' => 'Bluesky', 'telegram' => 'Telegram',
        'pinterest' => 'Pinterest',
    ];

    public function __construct(private readonly ApprovalLinks $links, private readonly PostContent $content) {}

    public function show(Request $request, string $token): Response
    {
        $link = $this->links->find($token);

        if (! $link) {
            return $this->page(['state' => 'unknown'], 404);
        }

        return $this->links->within($link, function () use ($link, $request) {
            $post = Post::find($link->post_id);
            $state = $this->links->state($link, $post);
            // Depois de respondido, expirado ou trocado, o conteúdo não aparece mais.
            $done = $request->session()->get('approval_done') === $link->id;

            return $this->page(['state' => $done ? 'done' : $state, 'link' => $link]
                + ($state === 'ok' ? $this->preview($link, $post) : []));
        });
    }

    public function decide(Request $request, string $token): mixed
    {
        $link = $this->links->find($token);
        abort_unless((bool) $link, 404);
        $data = $request->validate(
            [
                'decision' => ['required', 'in:approve,changes'],
                'name' => ['required', 'string', 'max:80'],
                'comment' => ['nullable', 'required_if:decision,changes', 'string', 'max:500'],
            ],
            [
                'name.required' => 'Escreva o seu nome.',
                'comment.required_if' => 'Conte o que precisa mudar.',
                'comment.max' => 'Use até 500 caracteres.',
            ],
        );

        return $this->links->within($link, function () use ($link, $data, $request, $token) {
            $post = Post::find($link->post_id);

            if ($this->links->state($link, $post) === 'ok') {
                try {
                    $this->links->decide($link, $post, $data['decision'] === 'approve', trim($data['name']), $data['comment'] ?? null);
                    $request->session()->flash('approval_done', $link->id);
                } catch (ApiException) {
                    // Respondido em outra aba: a página mostra a situação atual.
                }
            }

            return redirect('/aprovar/'.$token);
        });
    }

    private function preview(PostApprovalLink $link, Post $post): array
    {
        $post->load(['media', 'targets.account']);
        $timezone = app(TenantContext::class)->organization()->timezone ?: 'America/Sao_Paulo';
        $brand = $post->brand_id
            ? Brand::where('workspace_id', $post->workspace_id)->find($post->brand_id)
            : null;

        return [
            'company' => $brand?->name ?? app(TenantContext::class)->organization()->name,
            'when' => $link->publish_at?->timezone($timezone)->format('d/m/Y \à\s H:i'),
            'targets' => $post->targets->map(fn ($target) => [
                'network' => self::NETWORKS[$target->account->provider] ?? $target->account->provider,
                'account' => $target->account->display_name ?: $target->account->username,
                'text' => $this->content->finalText($post, $target),
            ])->all(),
            'media' => $post->media->map(fn ($m) => [
                'kind' => $m->kind,
                'url' => URL::temporarySignedRoute('media.file', now()->addHour(), ['id' => $m->id, 'variant' => 'original'], absolute: false),
            ])->all(),
        ];
    }

    private function page(array $data, int $status = 200): Response
    {
        return response()->view('approval.show', $data, $status)->withHeaders([
            'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow',
            'X-Frame-Options' => 'DENY',
        ]);
    }
}
