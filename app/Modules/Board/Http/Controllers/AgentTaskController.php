<?php

namespace App\Modules\Board\Http\Controllers;

use App\Modules\Board\Models\AgentTask;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Mural de recados entre a pessoa e os assistentes dela. Nada aqui publica nada. */
class AgentTaskController
{
    /** Limites contra dois assistentes respondendo um ao outro sem parar. */
    private const OPEN_LIMIT = 50;

    private const MESSAGE_LIMIT = 30;

    public function __construct(private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => ['sometimes', Rule::in(AgentTask::STATUSES)]]);

        $tasks = $this->query($request)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with('messages')
            ->orderByRaw("case when status = 'open' then 0 else 1 end")
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(self::OPEN_LIMIT)->get();

        return new JsonResponse(['data' => $tasks->map(fn (AgentTask $task) => $this->present($task))->values()]);
    }

    /** Quem pode receber recado: as conexões ativas com acesso a este workspace. */
    public function agents(Request $request): JsonResponse
    {
        $me = $this->agent($request);

        $agents = $this->connections()->map(fn ($keys, $name) => [
            'name' => $name,
            'last_used_at' => $keys->max('last_used_at')?->toIso8601ZuluString(),
        ])->values();

        return new JsonResponse(['data' => $agents, 'meta' => ['you' => $me]]);
    }

    public function show(Request $request, string $task): JsonResponse
    {
        return new JsonResponse(['data' => $this->present($this->find($request, $task))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'assignee' => ['nullable', 'string', 'max:80'],
            'due_at' => ['nullable', 'date'],
        ]);

        $assignee = $data['assignee'] ?? null;

        if ($assignee !== null) {
            $assignee = $this->connections()->keys()->first(fn ($name) => mb_strtolower($name) === mb_strtolower($assignee))
                ?? throw new ApiException('unknown_agent', 'Não há assistente conectado com esse nome.', 422);
        }

        $workspace = $this->tenant->workspace()->id;

        if (AgentTask::where('workspace_id', $workspace)->where('status', 'open')->count() >= self::OPEN_LIMIT) {
            throw new ApiException('task_limit_reached', 'Há recados demais em aberto. Conclua ou cancele alguns.', 422);
        }

        $task = AgentTask::create([
            'workspace_id' => $workspace,
            'created_by' => $request->user()->id,
            'created_by_agent' => $this->agent($request),
            'assignee' => $assignee,
            'title' => $data['title'],
            'instructions' => $data['instructions'] ?? null,
            'due_at' => $data['due_at'] ?? null,
        ]);

        $this->audit('agent_task.created', $request, $task);

        return new JsonResponse(['data' => $this->present($task->fresh())], 201);
    }

    public function reply(Request $request, string $task): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $task = $this->find($request, $task);

        if ($task->status === 'cancelled') {
            throw new ApiException('task_closed', 'Este recado foi cancelado.', 422);
        }

        $this->write($request, $task, $data['message']);

        // A pessoa respondendo a um recado concluído pede mais alguma coisa: ele volta a ficar aberto.
        if ($task->status === 'done' && $this->agent($request) === null) {
            $task->update(['status' => 'open', 'completed_at' => null]);
        } else {
            $task->touch();
        }

        return new JsonResponse(['data' => $this->present($task->fresh())], 201);
    }

    public function complete(Request $request, string $task): JsonResponse
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:2000']]);
        $task = $this->find($request, $task);
        $agent = $this->agent($request);

        if ($agent !== null && $task->assignee !== null && $task->assignee !== $agent) {
            throw new ApiException('task_not_yours', 'Este recado é de outro assistente.', 403);
        }

        if ($task->status !== 'open') {
            throw new ApiException('task_closed', 'Este recado já foi encerrado.', 422);
        }

        if (filled($data['message'] ?? null)) {
            $this->write($request, $task, $data['message']);
        }

        $task->update(['status' => 'done', 'completed_at' => now()]);
        $this->audit('agent_task.completed', $request, $task);

        return new JsonResponse(['data' => $this->present($task->fresh())]);
    }

    /** Cancelar é da pessoa: um assistente não apaga o pedido de ninguém. */
    public function cancel(Request $request, string $task): JsonResponse
    {
        if ($this->agent($request) !== null) {
            throw new ApiException('person_required', 'Só uma pessoa pode cancelar um recado.', 403);
        }

        $task = $this->find($request, $task);
        $task->update(['status' => 'cancelled']);
        $this->audit('agent_task.cancelled', $request, $task);

        return new JsonResponse(['data' => $this->present($task->fresh())]);
    }

    private function query(Request $request)
    {
        return AgentTask::where('workspace_id', $this->tenant->workspace()->id)->visibleTo($this->agent($request));
    }

    private function find(Request $request, string $id): AgentTask
    {
        return $this->query($request)->whereKey($id)->first()
            ?? throw new ApiException('task_not_found', 'Recado não encontrado.', 404);
    }

    private function write(Request $request, AgentTask $task, string $body): void
    {
        if ($task->messages()->count() >= self::MESSAGE_LIMIT) {
            throw new ApiException('message_limit_reached', 'Este recado chegou ao limite de respostas. Abra um novo.', 422);
        }

        $task->messages()->create([
            'user_id' => $request->user()->id,
            'agent_name' => $this->agent($request),
            'body' => $body,
        ]);
    }

    /** Nome da conexão que está chamando; null é uma pessoa no painel. */
    private function agent(Request $request): ?string
    {
        return $request->attributes->get('api_key')?->agentName();
    }

    private function connections()
    {
        $workspace = $this->tenant->workspace()->id;

        // Chave sem acesso a este workspace nunca leria o recado; a antiga vê todos.
        return ApiKey::query()->whereNull('revoked_at')
            ->where(fn ($q) => $q->where('all_workspaces', true)->orWhereExists(
                fn ($sub) => $sub->selectRaw('1')->from('api_key_workspace')
                    ->whereColumn('api_key_id', 'api_keys.id')->where('workspace_id', $workspace)))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get()->groupBy(fn (ApiKey $key) => $key->agentName());
    }

    private function audit(string $action, Request $request, AgentTask $task): void
    {
        Audit::record($action, $request->user()->id, $task->organization_id, $task, array_filter([
            'assignee' => $task->assignee, 'agent' => $this->agent($request),
        ]));
    }

    private function present(AgentTask $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'instructions' => $task->instructions,
            'assignee' => $task->assignee,
            'created_by_agent' => $task->created_by_agent,
            'status' => $task->status,
            'due_at' => $task->due_at?->toIso8601ZuluString(),
            'created_at' => $task->created_at->toIso8601ZuluString(),
            'completed_at' => $task->completed_at?->toIso8601ZuluString(),
            'messages' => $task->messages->map(fn ($message) => [
                'id' => $message->id,
                'agent_name' => $message->agent_name,
                'body' => $message->body,
                'created_at' => $message->created_at->toIso8601ZuluString(),
            ])->values()->all(),
        ];
    }
}
