<?php

namespace App\Modules\Social\Providers;

/** Base das redes da Meta. A conexão é por OAuth (MetaAuthController), não por senha. */
abstract class MetaProvider implements SocialProvider
{
    use PublishesOnce;

    public function __construct(protected readonly MetaGraph $graph) {}

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        throw ProviderException::authFailed();
    }

    /** O token de Página não vence, mas pode ser revogado: confere se ainda vale. */
    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        [$id, $token] = array_pad(explode('|', $refreshToken, 2), 2, '');
        $data = $this->graph->get($id, $token, ['fields' => 'id,name,username']);

        return $this->session($id, (string) ($data['username'] ?? $data['name'] ?? $id), $token);
    }

    public function session(string $id, string $username, #[\SensitiveParameter] string $token): ProviderSession
    {
        return new ProviderSession($id, mb_substr($username, 0, 190), $token, $id.'|'.$token, MetaGraph::BASE);
    }

    /** O perfil é gravado na conexão. */
    public function profile(ProviderSession $session): array
    {
        return [];
    }

    /** Revogar no Facebook derrubaria todas as Páginas do usuário: apenas apagamos o token. */
    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void {}
}
