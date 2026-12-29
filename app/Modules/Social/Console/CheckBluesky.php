<?php

namespace App\Modules\Social\Console;

use App\Modules\Social\Providers\BlueskyProvider;
use App\Support\Http\ApiException;
use Illuminate\Console\Command;

/** Testa a integração real sem gravar nada. A senha é digitada no terminal. */
class CheckBluesky extends Command
{
    protected $signature = 'social:check-bluesky';

    protected $description = 'Abre, renova e encerra uma sessão real na Bluesky';

    public function handle(BlueskyProvider $bluesky): int
    {
        $identifier = ltrim((string) $this->ask('Handle ou e-mail'), '@');
        $password = (string) $this->secret('Senha de app');

        try {
            $session = $bluesky->connect($identifier, $password);
            $this->info("Conectado: {$session->username} ({$session->externalId}) em {$session->serviceUrl}");
            $profile = $bluesky->profile($session);
            $this->line('Nome: '.($profile['display_name'] ?? 'indisponível'));
            $renewed = $bluesky->refresh($session->refreshToken, $session->serviceUrl);
            $this->info('Sessão renovada.');
            $bluesky->revoke($renewed->refreshToken, $renewed->serviceUrl);
            $this->info('Sessão encerrada. Integração funcionando.');
        } catch (ApiException $e) {
            $this->error("{$e->errorCode}: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
