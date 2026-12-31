<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') — SocialHub AI</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
:root{color-scheme:light dark;--bg:#fff;--text:#17213a;--muted:#5b6780;--line:#e6eaf2;--link:#6d28d9}
@media (prefers-color-scheme:dark){:root{--bg:#0f1424;--text:#e8ebf5;--muted:#a5adc3;--line:#2a3352;--link:#b79cff}}
body{margin:0;background:var(--bg);color:var(--text);font:16px/1.65 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:760px;margin:0 auto;padding:40px 20px 72px}
h1{font-size:28px;line-height:1.25;margin:16px 0 4px}h2{font-size:19px;margin:36px 0 8px;border-top:1px solid var(--line);padding-top:24px}
a{color:var(--link)}small,.muted{color:var(--muted)}li{margin:4px 0}
.voltar{display:inline-block;padding:9px 16px;border:1px solid var(--line);border-radius:9px;text-decoration:none;font-weight:600;font-size:14px}.voltar:hover{border-color:var(--link)}.rodape{margin-top:40px}
</style>
</head>
<body>
<main>
<a class="voltar" href="/">&larr; Voltar ao SocialHub</a>
@yield('content')
<p class="rodape"><a class="voltar" href="/">&larr; Voltar ao SocialHub</a></p>
</main>
</body>
</html>
