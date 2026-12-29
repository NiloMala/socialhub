<?php

namespace App\Modules\Automations\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Automation extends Model
{
    use BelongsToOrganization, HasUlids;

    /** Do mais contido ao mais autônomo. Nenhum agenda nem publica. */
    public const AUTONOMY = ['suggest', 'draft', 'approval'];

    protected $fillable = [
        'workspace_id', 'brand_id', 'created_by', 'name', 'autonomy', 'instructions',
        'account_ids', 'quantity', 'days', 'time', 'active', 'next_run_at',
    ];

    protected function casts(): array
    {
        return [
            'account_ids' => 'array', 'days' => 'array', 'active' => 'boolean',
            'quantity' => 'integer', 'next_run_at' => 'datetime',
        ];
    }

    /** Próximo horário (UTC) conforme os dias (0 = domingo) no fuso da organização. */
    public function nextRun(string $timezone): ?Carbon
    {
        if (! $this->active || $this->days === [] || ! $this->time) {
            return null;
        }

        [$hour, $minute] = array_map('intval', explode(':', $this->time));

        for ($i = 0; $i <= 7; $i++) {
            $at = now($timezone)->addDays($i)->setTime($hour, $minute);

            if (in_array($at->dayOfWeek, $this->days, true) && $at->isFuture()) {
                return $at->utc();
            }
        }

        return null;
    }
}
