<?php

namespace App\Modules\Posts\Services;

use App\Modules\Posts\Models\Post;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Criação e edição de posts. A API pública e o MCP usam a mesma classe. */
class PostWriter
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function validate(array $input, bool $creating): array
    {
        $workspace = $this->tenant->workspace()->id;
        $sometimes = $creating ? [] : ['sometimes'];

        return Validator::make($input, [
            'brand_id' => ['sometimes', 'nullable', 'string', Rule::exists('brands', 'id')->where('workspace_id', $workspace)->whereNull('deleted_at')],
            'title' => ['sometimes', 'nullable', 'string', 'max:190'],
            'format' => ['sometimes', Rule::in(['feed', 'story'])],
            'text' => [...$sometimes, 'present', 'nullable', 'string', 'max:5000'],
            'link' => ['sometimes', 'nullable', 'string', 'max:1000', 'url:http,https'],
            'utm' => ['sometimes', 'nullable', 'array:source,medium,campaign'],
            'utm.*' => ['nullable', 'string', 'max:100'],
            'whatsapp' => ['sometimes', 'nullable', 'array:message'],
            'whatsapp.message' => [Rule::requiredIf(is_array($input['whatsapp'] ?? null)), 'string', 'max:300'],
            'media_ids' => ['sometimes', 'array', 'list', 'max:10'],
            'media_ids.*' => ['string', 'distinct', Rule::exists('media_assets', 'id')->where('workspace_id', $workspace)],
            // Rascunho pode nascer sem destino; ele é exigido para aprovar, agendar e publicar.
            'targets' => ['sometimes', 'array', 'list', 'max:20'],
            'targets.*.account_id' => ['required', 'string', 'distinct', Rule::exists('social_accounts', 'id')
                ->where('workspace_id', $workspace)->whereNot('status', 'disconnected')],
            'targets.*.text' => ['nullable', 'string', 'max:5000'],
        ])->validate();
    }

    public function save(Post $post, array $data): Post
    {
        return DB::transaction(function () use ($post, $data) {
            $attributes = array_intersect_key($data, array_flip(['brand_id', 'title', 'link', 'utm', 'format']));

            if (array_key_exists('text', $data)) {
                $attributes['text'] = (string) $data['text'];
            }

            if (array_key_exists('whatsapp', $data)) {
                $attributes['whatsapp_message'] = trim((string) ($data['whatsapp']['message'] ?? '')) ?: null;
            }

            $value = fn (string $field) => array_key_exists($field, $attributes) ? $attributes[$field] : $post->{$field};

            if (filled($value('link')) && filled($value('whatsapp_message'))) {
                throw ValidationException::withMessages(['whatsapp' => ['Use o link ou o WhatsApp, não os dois.']]);
            }

            // Qualquer edição volta a rascunho: o que foi aprovado mudou.
            $post->fill($attributes + ['status' => 'draft', 'scheduled_at' => null])->save();

            if (array_key_exists('media_ids', $data)) {
                $post->media()->sync(collect($data['media_ids'])->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]]));
            }

            if (array_key_exists('targets', $data)) {
                $keep = [];
                foreach ($data['targets'] as $target) {
                    $model = $post->targets()->firstOrNew(['social_account_id' => $target['account_id']]);
                    $model->fill(['organization_id' => $post->organization_id, 'text' => $target['text'] ?? null])->save();
                    $keep[] = $model->id;
                }
                $post->targets()->whereKeyNot($keep)->delete();
            }

            $post->targets()->update(['status' => 'draft', 'error_code' => null, 'error_message' => null, 'attempts' => 0, 'next_attempt_at' => null]);

            return $post->load(['media', 'targets.account']);
        });
    }
}
