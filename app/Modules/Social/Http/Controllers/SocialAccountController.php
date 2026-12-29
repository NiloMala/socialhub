<?php

namespace App\Modules\Social\Http\Controllers;

use App\Modules\Social\Http\Resources\SocialAccountResource;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Services\AccountConnection;
use App\Modules\Social\Services\ProviderRegistry;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SocialAccountController
{
    /** Nome do campo secreto, forma de acesso e validação de cada rede. */
    private const SECRETS = [
        'bluesky' => ['app_password', 'app_password', ['required', 'string', 'regex:/^[a-z0-9]{4}(-[a-z0-9]{4}){3}$/D']],
        'telegram' => ['bot_token', 'bot_token', ['required', 'string', 'regex:/^\d{5,20}:[A-Za-z0-9_-]{30,100}$/D']],
    ];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly ProviderRegistry $providers,
        private readonly AccountConnection $connection,
    ) {}

    public function providers(): JsonResponse
    {
        return new JsonResponse(['data' => $this->providers->describe()]);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'brand_id' => ['sometimes', 'string'],
            'provider' => ['sometimes', 'string'],
            'status' => ['sometimes', Rule::in(['connected', 'expired', 'disconnected'])],
        ]);

        $query = $this->query()
            ->when($filters['brand_id'] ?? null, fn ($q, $v) => $q->where('brand_id', $v))
            ->when($filters['provider'] ?? null, fn ($q, $v) => $q->where('provider', $v))
            ->when(
                $filters['status'] ?? null,
                fn ($q, $v) => $q->where('status', $v),
                fn ($q) => $q->where('status', '!=', SocialAccount::DISCONNECTED),
            )
            ->orderBy('username')->orderBy('id');

        return Pagination::respond($query, $request, SocialAccountResource::class);
    }

    public function show(string $account): SocialAccountResource
    {
        return new SocialAccountResource($this->query()->findOrFail($account));
    }

    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('identifier'))) {
            $request->merge(['identifier' => ltrim(Str::lower(trim($request->input('identifier'))), '@')]);
        }

        $provider = is_string($request->input('provider')) ? $request->input('provider') : '';
        [$field, $method, $rules] = self::SECRETS[$provider] ?? self::SECRETS['bluesky'];

        $data = $request->validate([
            'provider' => ['required', Rule::in(array_keys(self::SECRETS))],
            'identifier' => ['required', 'string', 'max:253'],
            $field => $rules,
            'brand_id' => ['sometimes', 'nullable', ...$this->brandRule()],
            'consent' => ['required', 'accepted'],
        ]);

        $session = $this->providers->get($data['provider'])->connect($data['identifier'], $data[$field]);

        // Uma conta externa existe uma vez por organização.
        $account = SocialAccount::where('provider', $data['provider'])
            ->where('external_id', $session->externalId)->first();

        if ($account && $account->status !== SocialAccount::DISCONNECTED) {
            throw new ApiException('account_already_connected', 'Esta conta já está conectada nesta organização.', 409);
        }

        $account ??= new SocialAccount([
            'provider' => $data['provider'], 'brand_id' => null, 'responsible_user_id' => $request->user()->id,
            'display_name' => null, 'avatar_url' => null,
        ]);
        $account->fill([
            'workspace_id' => $this->tenant->workspace()->id,
            'brand_id' => $data['brand_id'] ?? null,
            'auth_method' => $method,
        ]);

        $this->connection->store($account, $session);
        $this->audit($request, 'account.connected', $account);

        return (new SocialAccountResource($account))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $account): SocialAccountResource
    {
        $model = $this->query()->findOrFail($account);

        $model->update($request->validate([
            'brand_id' => ['sometimes', 'nullable', ...$this->brandRule()],
            'responsible_user_id' => [
                'sometimes', 'nullable', 'string',
                Rule::exists('organization_members', 'user_id')
                    ->where('organization_id', $this->tenant->organization()->id),
            ],
        ]));
        $this->audit($request, 'account.updated', $model);

        return new SocialAccountResource($model);
    }

    public function assignBrand(Request $request, string $account): SocialAccountResource
    {
        $model = $this->query()->findOrFail($account);
        $model->update($request->validate(['brand_id' => ['present', 'nullable', ...$this->brandRule()]]));
        $this->audit($request, 'account.updated', $model);

        return new SocialAccountResource($model);
    }

    public function verify(string $account): SocialAccountResource
    {
        return new SocialAccountResource($this->connection->refresh($this->query()->findOrFail($account)));
    }

    public function reconnect(Request $request, string $account): SocialAccountResource
    {
        $model = $this->query()->findOrFail($account);
        if (! isset(self::SECRETS[$model->provider])) {
            throw new ApiException('provider_auth_failed', 'Reconecte pelo botão do Facebook em "Conectar conta".', 422);
        }
        [$field, , $rules] = self::SECRETS[$model->provider];
        $data = $request->validate([$field => $rules]);

        $session = $this->providers->get($model->provider)->connect($model->external_id, $data[$field]);

        if ($session->externalId !== $model->external_id) {
            throw new ApiException('provider_auth_failed', 'A credencial pertence a outra conta.', 422);
        }

        $this->connection->store($model, $session);
        $this->audit($request, 'account.reconnected', $model);

        return new SocialAccountResource($model);
    }

    public function destroy(Request $request, string $account): Response
    {
        $model = $this->query()->findOrFail($account);
        $this->connection->disconnect($model);
        $this->audit($request, 'account.disconnected', $model);

        return response()->noContent();
    }

    private function query()
    {
        return SocialAccount::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function brandRule(): array
    {
        return [
            'string',
            Rule::exists('brands', 'id')
                ->where('workspace_id', $this->tenant->workspace()->id)
                ->whereNull('deleted_at'),
        ];
    }

    private function audit(Request $request, string $action, SocialAccount $account): void
    {
        Audit::record($action, $request->user()->id, $account->organization_id, $account, ['provider' => $account->provider]);
    }
}
