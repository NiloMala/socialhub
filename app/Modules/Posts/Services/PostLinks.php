<?php

namespace App\Modules\Posts\Services;

use App\Modules\Brands\Models\Brand;
use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostTarget;
use Illuminate\Support\Str;

/** Link de cada publicação e rede para o WhatsApp da marca. Conta cliques, não conversas. */
class PostLinks
{
    /** Nestas redes o link no texto não é clicável. */
    private const NOT_CLICKABLE = ['instagram', 'tiktok'];

    public function wanted(Post $post): bool
    {
        return filled($post->whatsapp_message);
    }

    public function applies(Post $post, PostTarget $target): bool
    {
        return $this->wanted($post) && $post->format !== 'story'
            && ! in_array($target->account?->provider, self::NOT_CLICKABLE, true);
    }

    public function number(Post $post): ?string
    {
        if (! $post->brand_id) {
            return null;
        }

        $brand = Brand::withoutGlobalScopes()->where('workspace_id', $post->workspace_id)
            ->whereNull('deleted_at')->find($post->brand_id);

        return $brand?->kit()->withoutGlobalScopes()->value('whatsapp_number');
    }

    /** Endereço que vai no texto. Antes do envio, um modelo do mesmo tamanho, para contar os caracteres. */
    public function url(PostTarget $target): string
    {
        return url('/r/'.($target->trackingLink?->code ?? str_repeat('x', 8)));
    }

    /** Cria o link no envio; uma nova tentativa reaproveita o mesmo. */
    public function ensure(Post $post, PostTarget $target): void
    {
        $number = $this->number($post);

        if (! $this->applies($post, $target) || ! $number) {
            return;
        }

        $link = TrackingLink::withoutGlobalScopes()->firstOrNew(['post_target_id' => $target->id]);

        if (! $link->exists) {
            $link->forceFill([
                'organization_id' => $target->organization_id, 'workspace_id' => $post->workspace_id,
                'campaign_id' => null, 'creator_id' => null, 'coupon' => null, 'clicks' => 0, 'code' => Str::random(8),
            ]);
        }

        $link->target_url = 'https://wa.me/'.$number.'?text='.rawurlencode((string) $post->whatsapp_message);
        $link->save();
        $target->setRelation('trackingLink', $link);
    }
}
