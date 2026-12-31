<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') — SocialHub AI</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#111827;color:#111827;font:15px/1.55 system-ui,-apple-system,'Segoe UI',sans-serif}
main{width:min(440px,100%);background:#fff;border-radius:16px;padding:32px}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:18px;margin-bottom:20px}
h1{font-size:21px;line-height:1.3;margin:0 0 8px}p{margin:0 0 16px;color:#4b5563}
label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
input[type=email],input[type=password],select{width:100%;height:44px;border:1px solid #d9dfeb;border-radius:9px;padding:0 12px;font:inherit;margin-bottom:14px;background:#fff}
.option{display:flex;gap:10px;align-items:flex-start;font-weight:400;font-size:14px;margin-bottom:10px}.option input{margin-top:4px;accent-color:#7c3aed}
button,.button{display:block;width:100%;height:46px;border:0;border-radius:9px;background:#7c3aed;color:#fff;font:600 15px system-ui,sans-serif;cursor:pointer;text-align:center;text-decoration:none;line-height:46px}
.secondary{background:#fff;color:#374151;border:1px solid #d9dfeb;margin-top:10px;line-height:44px}
.error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:9px;padding:10px 12px;margin-bottom:14px;font-size:13px}
small{display:block;color:#6b7280;margin-top:14px}a{color:#6d28d9}
</style>
</head>
<body>
<main>
<div class="brand"><img src="/favicon.svg" width="28" height="28" alt=""> SocialHub AI</div>
@if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
</body>
</html>
