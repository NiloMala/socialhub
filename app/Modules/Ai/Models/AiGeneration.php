<?php

namespace App\Modules\Ai\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AiGeneration extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = [
        'workspace_id', 'brand_id', 'user_id', 'kind', 'status', 'input', 'output',
        'model', 'input_tokens', 'output_tokens', 'cost_usd_micros', 'error_code', 'own_key',
    ];

    protected function casts(): array
    {
        return ['input' => 'array', 'output' => 'array'];
    }
}
