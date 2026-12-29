<?php

namespace App\Modules\Automations\Http\Controllers;

use App\Modules\Automations\Models\Automation;
use App\Modules\Automations\Models\AutomationRun;
use App\Modules\Automations\Services\Runner;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AutomationController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => $this->query()->orderByDesc('id')->limit(100)->get()->map($this->present(...))]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($this->query()->count() >= 20) {
            throw new ApiException('automation_limit', 'O limite é de 20 automações por workspace.', 422);
        }

        $model = new Automation($this->validated($request, creating: true) + [
            'workspace_id' => $this->tenant->workspace()->id, 'account_ids' => [], 'quantity' => 3,
            'days' => [], 'time' => null, 'active' => false, 'autonomy' => 'suggest',
        ]);

        return $this->save($request, $model, 201);
    }

    public function update(Request $request, string $automation): JsonResponse
    {
        $model = $this->query()->findOrFail($automation);
        $model->fill($this->validated($request, creating: false));

        return $this->save($request, $model, 200);
    }

    public function destroy(Request $request, string $automation): Response
    {
        $model = $this->query()->findOrFail($automation);
        $model->delete();
        Audit::record('automation.deleted', $request->user()->id, $model->organization_id, $model);

        return response()->noContent();
    }

    public function run(Request $request, Runner $runner, string $automation): JsonResponse
    {
        $model = $this->query()->findOrFail($automation);

        if (AutomationRun::where('automation_id', $model->id)->whereIn('status', ['queued', 'running'])->exists()) {
            throw new ApiException('automation_running', 'Essa automação já está em execução.', 409);
        }

        $run = $runner->queue($model);
        Audit::record('automation.run', $request->user()->id, $model->organization_id, $model);

        return new JsonResponse(['data' => $this->presentRun($run->refresh())], 202);
    }

    public function runs(string $automation): JsonResponse
    {
        $model = $this->query()->findOrFail($automation);

        return new JsonResponse(['data' => AutomationRun::where('automation_id', $model->id)
            ->orderByDesc('id')->limit(50)->get()->map($this->presentRun(...))]);
    }

    private function save(Request $request, Automation $model, int $status): JsonResponse
    {
        // Quem edita passa a responder pela automação.
        $model->created_by = $request->user()->id;
        $model->next_run_at = $model->nextRun($this->tenant->organization()->timezone);
        $model->save();
        Audit::record('automation.saved', $request->user()->id, $model->organization_id, $model);

        return new JsonResponse(['data' => $this->present($model)], $status);
    }

    private function query()
    {
        return Automation::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function validated(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';
        $workspace = $this->tenant->workspace()->id;

        return $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'brand_id' => [$required, 'string', Rule::exists('brands', 'id')->where('workspace_id', $workspace)->whereNull('deleted_at')],
            'instructions' => [$required, 'string', 'max:2000'],
            'autonomy' => ['sometimes', Rule::in(Automation::AUTONOMY)],
            'account_ids' => ['sometimes', 'array', 'list', 'max:10'],
            'account_ids.*' => ['string', 'distinct', Rule::exists('social_accounts', 'id')->where('workspace_id', $workspace)],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'days' => ['sometimes', 'array', 'list'],
            'days.*' => ['integer', 'between:0,6', 'distinct'],
            'time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'active' => ['sometimes', 'boolean'],
        ]);
    }

    private function present(Automation $a): array
    {
        return $a->only(['id', 'name', 'brand_id', 'autonomy', 'instructions', 'account_ids', 'quantity', 'days', 'time', 'active'])
            + ['next_run_at' => $a->next_run_at?->toIso8601ZuluString()];
    }

    private function presentRun(AutomationRun $run): array
    {
        return [
            'id' => $run->id, 'status' => $run->status, 'result' => $run->result, 'error' => $run->error,
            'created_at' => $run->created_at->toIso8601ZuluString(),
            'finished_at' => $run->finished_at?->toIso8601ZuluString(),
        ];
    }
}
