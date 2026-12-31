<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Aprovar publicação — SocialHub AI</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
:root{color-scheme:light dark;--bg:#f4f5fa;--card:#fff;--text:#17213a;--muted:#5b6780;--line:#e3e7f1}
@media (prefers-color-scheme:dark){:root{--bg:#0b101f;--card:#121a2e;--text:#e8ebf5;--muted:#a5adc3;--line:#263052}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:520px;margin:0 auto;padding:20px 14px 60px}
h1{font-size:22px;line-height:1.3;margin:4px 0}.muted{color:var(--muted);font-size:14px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;margin-top:14px}
img,video{display:block;width:100%;height:auto;border-radius:10px;margin-bottom:10px;background:#000}
.text{white-space:pre-wrap;overflow-wrap:anywhere;margin:8px 0 0}
label{display:block;font-weight:650;font-size:14px;margin:12px 0 4px}
input,textarea{width:100%;padding:11px 12px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--text);font:inherit}
button{width:100%;margin-top:12px;padding:14px;border:0;border-radius:10px;font:inherit;font-weight:700;cursor:pointer}
.ok{background:#15803d;color:#fff}.adjust{background:transparent;color:var(--text);border:1px solid var(--line)}
.error{color:#dc2626;font-size:14px;margin:8px 0 0}
</style>
</head>
<body>
<main>
@if ($state === 'ok')
    <p class="muted">{{ $company }}</p>
    <h1>Esta publicação está pronta. Posso publicar?</h1>
    @if ($when)<p class="muted">Se você aprovar, ela fica agendada para {{ $when }}.</p>@endif

    @if ($media)
        <div class="card">
            @foreach ($media as $item)
                @if ($item['kind'] === 'video')
                    <video src="{{ $item['url'] }}" controls playsinline preload="metadata"></video>
                @else
                    <img src="{{ $item['url'] }}" alt="Imagem da publicação">
                @endif
            @endforeach
        </div>
    @endif

    @foreach ($targets as $target)
        <div class="card">
            <strong>{{ $target['network'] }}</strong> <span class="muted">{{ $target['account'] }}</span>
            <p class="text">{{ $target['text'] !== '' ? $target['text'] : '(sem texto)' }}</p>
        </div>
    @endforeach

    <form class="card" method="post">
        @csrf
        <label for="name">Seu nome</label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="name">
        @error('name')<p class="error">{{ $message }}</p>@enderror
        <label for="comment">Recado (obrigatório para pedir ajuste)</label>
        <textarea id="comment" name="comment" rows="3" maxlength="500">{{ old('comment') }}</textarea>
        @error('comment')<p class="error">{{ $message }}</p>@enderror
        <button class="ok" type="submit" name="decision" value="approve">✓ Aprovar</button>
        <button class="adjust" type="submit" name="decision" value="changes">Pedir ajuste</button>
    </form>
@else
    <div class="card">
        @switch($state)
            @case('done')
                <h1>{{ $link->decision === 'approved' ? 'Publicação aprovada. Obrigado!' : 'Pedido de ajuste enviado.' }}</h1>
                <p class="muted">A equipe já foi avisada. Você pode fechar esta página.</p>
                @break
            @case('answered')
                <h1>Esta publicação já foi respondida.</h1>
                @break
            @case('expired')
                <h1>Este link venceu.</h1><p class="muted">Peça um novo a quem enviou.</p>
                @break
            @case('unknown')
                <h1>Link não encontrado.</h1><p class="muted">Confira se o endereço foi copiado inteiro.</p>
                @break
            @default
                <h1>Este link não vale mais.</h1><p class="muted">A publicação mudou ou um link mais novo foi criado. Peça o novo a quem enviou.</p>
        @endswitch
    </div>
@endif
</main>
</body>
</html>
