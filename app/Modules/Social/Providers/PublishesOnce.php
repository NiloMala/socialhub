<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Para redes sem chave de idempotência (Telegram, Meta): um envio sem resposta não é
 * repetido sozinho. A trava dura mais que os 10 minutos em que o agendador devolve à fila
 * um destino travado.
 */
trait PublishesOnce
{
    protected function published(string $key): ?PublishResult
    {
        $done = Cache::get($key);

        return is_array($done) ? new PublishResult($done['id'], $done['url']) : null;
    }

    /** @param Closure(): PublishResult $send */
    protected function once(string $key, Closure $send): PublishResult
    {
        if ($done = $this->published($key)) {
            return $done;
        }

        if (! Cache::add($key, 'sending', now()->addHour())) {
            throw ProviderException::unconfirmed();
        }

        try {
            $result = $send();
        } catch (ProviderException $e) {
            if ($e->errorCode !== 'provider_unconfirmed') {
                Cache::forget($key); // recusa clara: nada foi publicado
            }

            throw $e;
        }

        Cache::put($key, ['id' => $result->externalId, 'url' => $result->url], now()->addDays(7));

        return $result;
    }
}
