<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\EndSessions;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** O id público é um hash: o id real da sessão é credencial e nunca sai do servidor. */
class SessionController
{
    public function index(Request $request): JsonResponse
    {
        $current = $request->session()->getId();

        $sessions = $this->sessions($request)->orderByDesc('last_activity')->get()->map(fn ($row) => [
            'id' => hash('sha256', $row->id),
            'ip_address' => $row->ip_address,
            'user_agent' => $row->user_agent,
            'last_active_at' => Carbon::createFromTimestamp($row->last_activity, 'UTC')->toIso8601ZuluString(),
            'current' => $row->id === $current,
        ]);

        return new JsonResponse(['data' => $sessions]);
    }

    public function destroy(Request $request, string $session): Response
    {
        $row = $this->sessions($request)->pluck('id')->first(fn ($id) => hash('sha256', $id) === $session);
        abort_if($row === null, 404);

        if ($row === $request->session()->getId()) {
            throw new ApiException('current_session', 'Para encerrar a sessão atual, use "Sair".', 409);
        }

        $this->sessions($request)->where('id', $row)->delete();
        $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
        Audit::record('user.session_revoked', $request->user()->id, subject: $request->user());

        return response()->noContent();
    }

    public function destroyOthers(Request $request, EndSessions $endSessions): Response
    {
        $endSessions->handle($request->user(), $request->session()->getId());
        Audit::record('user.sessions_revoked', $request->user()->id, subject: $request->user());

        return response()->noContent();
    }

    private function sessions(Request $request): Builder
    {
        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id);
    }
}
