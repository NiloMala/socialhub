<?php

namespace App\Modules\Posts\Models;

use App\Modules\Media\Models\MediaAsset;
use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    protected $attributes = ['format' => 'feed'];

    use BelongsToOrganization, HasUlids;

    public const EDITABLE = ['draft', 'pending_approval', 'approved', 'cancelled', 'failed'];

    /** Estados em que os arquivos do post ainda serão usados. */
    public const PENDING = ['draft', 'pending_approval', 'approved', 'scheduled', 'queued', 'processing'];

    protected $fillable = [
        'workspace_id', 'brand_id', 'created_by', 'format', 'title', 'text', 'link', 'utm', 'whatsapp_message', 'status', 'scheduled_at', 'published_at',
    ];

    protected function casts(): array
    {
        return ['utm' => 'array', 'scheduled_at' => 'datetime', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $post): void {
            $post->agent_name = self::currentAgent();
        });
    }

    /** Agente (chave de API ou conexão por login) que está fazendo a requisição; null é uma pessoa. */
    private static function currentAgent(): ?string
    {
        return request()->attributes->get('api_key')?->agentName();
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PostTarget::class)->orderBy('id');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'post_media', 'post_id', 'media_id')
            ->withPivot('position')->orderByPivot('position');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PostEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function log(string $type, ?string $message = null, ?string $targetId = null, ?string $userId = null): void
    {
        if ($agent = self::currentAgent()) {
            $message = ($message ? $message.' · ' : '').'via '.$agent;
        }

        $this->events()->create([
            'organization_id' => $this->organization_id, 'type' => $type, 'message' => $message,
            'post_target_id' => $targetId, 'user_id' => $userId,
        ]);
    }

    /** Estado do post a partir dos destinos. */
    public function syncStatus(): void
    {
        $statuses = $this->targets()->pluck('status');
        $status = match (true) {
            $statuses->contains('processing') => 'processing',
            $statuses->contains('queued') => 'queued',
            $statuses->every(fn ($s) => $s === 'published') => 'published',
            $statuses->contains('published') => 'partially_published',
            $statuses->contains('failed') => 'failed',
            default => 'cancelled',
        };

        $this->update([
            'status' => $status,
            'published_at' => $this->published_at
                ?? (in_array($status, ['published', 'partially_published'], true) ? now() : null),
        ]);
    }
}
