<?php

namespace App\Modules\Brands\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class BrandKit extends Model
{
    use BelongsToOrganization, HasUlids;

    public const TEXTS = ['institutional_description', 'target_audience', 'tone_of_voice'];

    public const LISTS = [
        'differentials', 'products', 'colors', 'fonts',
        'recommended_words', 'forbidden_words', 'approved_examples',
    ];

    protected $fillable = ['brand_id', 'logo_media_id', 'reference_media_ids', 'whatsapp_number', ...self::TEXTS, ...self::LISTS];

    protected function casts(): array
    {
        return array_fill_keys(self::LISTS, 'array') + ['reference_media_ids' => 'array'];
    }
}
