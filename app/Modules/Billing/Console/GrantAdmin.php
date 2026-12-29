<?php

namespace App\Modules\Billing\Console;

use App\Models\User;
use App\Support\Audit\Audit;
use Illuminate\Console\Command;

class GrantAdmin extends Command
{
    protected $signature = 'admin:grant {email} {--revoke}';

    protected $description = 'Concede ou retira o acesso de administrador da plataforma';

    public function handle(): int
    {
        $user = User::where('email', strtolower((string) $this->argument('email')))->first();

        if (! $user) {
            $this->error('Usuário não encontrado. Cadastre-se primeiro pelo site.');

            return self::FAILURE;
        }

        $grant = ! $this->option('revoke');
        $user->forceFill(['is_platform_admin' => $grant])->save();
        Audit::record($grant ? 'platform_admin.granted' : 'platform_admin.revoked', subject: $user);
        $this->info($grant ? 'Acesso concedido.' : 'Acesso retirado.');

        return self::SUCCESS;
    }
}
