<?php

namespace App\Modules\Developers\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Sem isto o Passport pula a tela quando já há token, e a pessoa não escolhe organização nem permissões. */
class AskConsentEveryTime
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('oauth/authorize') && $request->isMethod('GET') && $request->query('prompt') !== 'none') {
            $request->query->set('prompt', 'consent');
        }

        return $next($request);
    }
}
