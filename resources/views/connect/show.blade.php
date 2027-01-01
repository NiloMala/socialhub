<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Conectar suas redes — SocialHub AI</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
:root{color-scheme:light dark;--bg:#f4f5fa;--card:#fff;--text:#17213a;--muted:#5b6780;--line:#e3e7f1;--brand:#6d28d9}
@media (prefers-color-scheme:dark){:root{--bg:#0b101f;--card:#121a2e;--text:#e8ebf5;--muted:#a5adc3;--line:#263052}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:520px;margin:0 auto;padding:20px 14px 60px}
h1{font-size:22px;line-height:1.3;margin:4px 0 8px}h2{font-size:17px;margin:0}.muted{color:var(--muted);font-size:14px;margin:6px 0 0}
.logo{display:block;max-width:160px;max-height:72px;margin-bottom:10px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;margin-top:14px;overflow-wrap:anywhere}
.row{display:flex;align-items:center;justify-content:space-between;gap:10px}
.tag{font-size:12px;font-weight:700;border-radius:99px;padding:4px 10px;border:1px solid var(--line);white-space:nowrap}
.tag.on{background:#15803d;border-color:#15803d;color:#fff}
label{display:block;font-weight:650;font-size:14px;margin:12px 0 4px}
input{width:100%;padding:11px 12px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--text);font:inherit}
button,.button{display:block;width:100%;margin-top:12px;padding:13px;border:0;border-radius:10px;background:var(--brand);color:#fff;font:inherit;font-weight:700;text-align:center;text-decoration:none;cursor:pointer}
.button.soft{background:transparent;color:var(--text);border:1px solid var(--line)}
summary{cursor:pointer;font-weight:650;margin-top:12px}
.notice,.problem{border-radius:10px;padding:12px 14px;margin-top:14px;font-size:15px}
.notice{background:#15803d;color:#fff}.problem{background:#b91c1c;color:#fff}
a{color:inherit}
</style>
</head>
<body>
<main>
@php
    $notes = [
        'instagram' => 'A conta precisa ser profissional e estar ligada a uma Página do Facebook.',
        'facebook' => 'Marque a sua Página na tela do Facebook.',
        'tiktok' => 'O vídeo chega como rascunho no app do TikTok, e você toca em publicar.',
        'linkedin' => 'Conecta o seu perfil pessoal. A autorização vale 60 dias.',
        'youtube' => 'O Google ainda analisa o aplicativo e pode mostrar um aviso de app não verificado.',
        'bluesky' => 'Use uma senha de app, criada em Configurações › Privacidade › Senhas de app. Nunca a senha principal.',
        'telegram' => 'Crie um bot no @BotFather e coloque-o como administrador do canal.',
    ];
@endphp
@if ($state === 'ok')
    @if ($logo)<img class="logo" src="{{ $logo }}" alt="Logo de {{ $company }}">@endif
    <p class="muted">{{ $company }}</p>

    @if (session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
    @if (session('problem'))<p class="problem" role="alert">{{ session('problem') }}</p>@endif

    @if ($done)
        <h1>Tudo certo!</h1>
        <div class="card">
            @forelse ($accounts as $network => $names)
                <p><strong>{{ \App\Modules\Social\Services\ConnectionLinks::NETWORKS[$network] ?? $network }}:</strong> {{ implode(', ', $names) }}</p>
            @empty
                <p>Nenhuma conta foi conectada.</p>
            @endforelse
        </div>
        <p class="muted">A equipe já consegue preparar os seus posts. Você pode fechar esta página.</p>
    @else
        <h1>Conecte as suas redes sociais</h1>
        <p class="muted">Você autoriza cada rede no site dela. A sua senha não é pedida nem vista por {{ $company }}, e você pode desconectar quando quiser.</p>
        <p class="muted">Ao tocar em Conectar, você autoriza {{ $company }} a preparar e publicar conteúdo na conta escolhida. <a href="/privacidade" target="_blank" rel="noopener">Como os dados são tratados</a>.</p>

        @foreach ($networks as $network)
            @php($connected = $accounts[$network['key']] ?? [])
            <section class="card">
                <div class="row">
                    <h2>{{ $network['name'] }}</h2>
                    @if ($connected)<span class="tag on">Conectada</span>
                    @elseif ($network['status'] === 'pending')<span class="tag">Em aprovação pela plataforma</span>
                    @elseif ($network['status'] === 'soon')<span class="tag">Em breve</span>@endif
                </div>
                @if ($connected)<p class="muted">{{ implode(', ', $connected) }}</p>@endif

                @if ($network['status'] === 'available' && ! $connected)
                    @isset($notes[$network['key']])<p class="muted">{{ $notes[$network['key']] }}</p>@endisset

                    @if (in_array($network['key'], ['bluesky', 'telegram'], true))
                        <details>
                            <summary>Conectar</summary>
                            <form method="post" action="/conectar/{{ $token }}/{{ $network['key'] }}/dados" autocomplete="off">
                                @csrf
                                @if ($network['key'] === 'bluesky')
                                    <label for="bluesky-id">Seu usuário</label>
                                    <input id="bluesky-id" name="identifier" placeholder="nome.bsky.social" maxlength="253" required>
                                    <label for="bluesky-secret">Senha de app</label>
                                    <input id="bluesky-secret" name="app_password" type="password" placeholder="xxxx-xxxx-xxxx-xxxx" required>
                                @else
                                    <label for="telegram-id">Canal ou grupo</label>
                                    <input id="telegram-id" name="identifier" placeholder="@meucanal" maxlength="253" required>
                                    <label for="telegram-secret">Token do bot</label>
                                    <input id="telegram-secret" name="bot_token" type="password" required>
                                @endif
                                <button type="submit">Conectar {{ $network['name'] }}</button>
                            </form>
                        </details>
                    @else
                        <form method="post" action="/conectar/{{ $token }}/{{ $network['key'] }}">
                            @csrf
                            <button type="submit">Conectar</button>
                        </form>
                    @endif
                @endif
            </section>
        @endforeach

        <a class="button soft" href="/conectar/{{ $token }}?fim=1">Terminei</a>
    @endif
@else
    <div class="card">
        @switch($state)
            @case('used')
                <h1>Este link já foi usado.</h1>
                @break
            @case('expired')
                <h1>Este link venceu.</h1>
                @break
            @case('lost')
                <h1>Não foi possível concluir.</h1>
                <p class="muted">Abra o link de novo no mesmo navegador e tente outra vez.</p>
                @break
            @case('unknown')
                <h1>Link não encontrado.</h1>
                <p class="muted">Confira se o endereço foi copiado inteiro.</p>
                @break
            @default
                <h1>Este link não vale mais.</h1>
        @endswitch
        @if ($state !== 'lost')<p class="muted">Peça um link novo a quem enviou.</p>@endif
    </div>
@endif
</main>
</body>
</html>
