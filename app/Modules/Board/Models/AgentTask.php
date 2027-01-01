<?php

namespace App\Modules\Board\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Recado do mural: algo que uma pessoa, ou um assistente, pede para outro fazer. */
class AgentTask extends Model
{
    use BelongsToOrganization, HasUlids;

    public const STATUSES = ['open', 'done', 'cancelled'];

    protected $fillable = [
        'workspace_id', 'created_by', 'created_by_agent', 'assignee', 'title', 'instructions',
        'status', 'due_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AgentTaskMessage::class)->orderBy('id');
    }

    /** Um assistente vê o que é para ele, o que é de qualquer um e o que ele mesmo pediu. */
    public function scopeVisibleTo(Builder $query, ?string $agent): void
    {
        if ($agent === null) {
            return;
        }

        $query->where(fn (Builder $q) => $q->whereNull('assignee')
            ->orWhere('assignee', $agent)
            ->orWhere('created_by_agent', $agent));
    }
}
