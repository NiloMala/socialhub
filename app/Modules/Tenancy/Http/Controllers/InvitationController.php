<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Models\User;
use App\Modules\Identity\Http\Resources\MeResource;
use App\Modules\Tenancy\Actions\AcceptInvitation;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Http\Resources\InvitationResource;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Notifications\InvitationNotification;
use App\Modules\Tenancy\Support\MemberAccess;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class InvitationController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $query = $this->pending()->orderByDesc('created_at')->orderByDesc('id');

        return Pagination::respond($query, $request, InvitationResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $organization = $this->tenant->organization();
        $rules = MemberAccess::rules($organization->id);
        $rules['role'] = ['required', ...$rules['role']];
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:190']] + $rules);

        $role = Role::from($data['role']);
        MemberAccess::assertCanTouchOwner($this->tenant->membership(), $role);
        [$all, $ids] = MemberAccess::resolve($role, (bool) ($data['all_workspaces'] ?? true), $data['workspace_ids'] ?? []);

        if (OrganizationMember::where('organization_id', $organization->id)
            ->whereRelation('user', 'email', $data['email'])->exists()) {
            throw new ApiException('already_member', 'Esta pessoa já faz parte da equipe.', 409);
        }

        if ($this->pending()->where('email', $data['email'])->exists()) {
            throw new ApiException('invitation_pending', 'Já existe um convite para este e-mail. Reenvie-o.', 409);
        }

        $invitation = new Invitation([
            'organization_id' => $organization->id,
            'invited_by' => $request->user()->id,
            'email' => $data['email'],
            'role' => $role,
            'all_workspaces' => $all,
            'workspace_ids' => $ids,
        ]);
        $this->send($invitation);
        $this->audit($request, 'invitation.created', $invitation);

        return (new InvitationResource($invitation))->response()->setStatusCode(201);
    }

    public function resend(Request $request, string $invitation): InvitationResource
    {
        $model = $this->pending()->findOrFail($invitation);
        MemberAccess::assertCanTouchOwner($this->tenant->membership(), $model->role);
        $this->send($model);
        $this->audit($request, 'invitation.resent', $model);

        return new InvitationResource($model);
    }

    public function destroy(Request $request, string $invitation): Response
    {
        $model = $this->pending()->findOrFail($invitation);
        MemberAccess::assertCanTouchOwner($this->tenant->membership(), $model->role);
        $model->delete();
        $this->audit($request, 'invitation.revoked', $model);

        return response()->noContent();
    }

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:100']]);
        $invitation = $this->byToken($data['token']);

        return new JsonResponse(['data' => [
            'organization_name' => $invitation->organization->name,
            'email' => $invitation->email,
            'role_label' => $invitation->role->label(),
            'account_exists' => User::where('email', $invitation->email)->exists(),
        ]]);
    }

    public function accept(Request $request, AcceptInvitation $accept): MeResource
    {
        $token = $request->validate(['token' => ['required', 'string', 'max:100']])['token'];
        $current = Auth::guard('web')->user();

        $user = DB::transaction(function () use ($request, $accept, $token, $current) {
            $invitation = $this->byToken($token, lock: true);

            if ($current) {
                if (Str::lower($current->email) !== $invitation->email) {
                    throw new ApiException('invitation_email_mismatch', 'Este convite é para outro e-mail.', 403);
                }
                $user = $current;
            } else {
                if (User::where('email', $invitation->email)->exists()) {
                    throw new ApiException('login_required', 'Entre na sua conta para aceitar o convite.', 409);
                }
                $user = $this->createUser($request, $invitation->email);
            }

            $accept->handle($invitation, $user);

            return $user;
        });

        if (! $current) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return new MeResource($user->fresh()); // fresh: conta nova não pode virar 201
    }

    private function createUser(Request $request, string $email): User
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::defaults()],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all_with_bc'],
            'terms_accepted' => ['required', 'accepted'],
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $email,
            'password' => $data['password'],
            'timezone' => $data['timezone'] ?? config('socialhub.default_timezone'),
            'locale' => config('socialhub.default_locale'),
        ]);
        $user->forceFill(['terms_accepted_at' => now(), 'terms_version' => config('socialhub.terms_version'), 'email_verified_at' => now(), 'last_login_at' => now()])->save();
        Audit::record('user.registered', $user->id, subject: $user);

        return $user;
    }

    private function byToken(string $token, bool $lock = false): Invitation
    {
        return Invitation::pending()
            ->where('token_hash', Invitation::hashToken($token))
            ->where('expires_at', '>', now())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first()
            ?? throw new ApiException('invitation_invalid', 'Este convite é inválido ou expirou.', 404);
    }

    private function pending()
    {
        return Invitation::pending()->where('organization_id', $this->tenant->organization()->id);
    }

    /** Gera um token novo, o que invalida o link anterior. */
    private function send(Invitation $invitation): void
    {
        $token = Str::random(64);
        $invitation->fill([
            'token_hash' => Invitation::hashToken($token),
            'expires_at' => now()->addDays(Invitation::DAYS),
        ])->save();

        Notification::route('mail', $invitation->email)
            ->notify(new InvitationNotification($token, $this->tenant->organization()->name));
    }

    private function audit(Request $request, string $action, Invitation $invitation): void
    {
        Audit::record($action, $request->user()->id, $invitation->organization_id, $invitation, [
            'role' => $invitation->role->value,
        ]);
    }
}
