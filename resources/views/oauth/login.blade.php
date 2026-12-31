@extends('oauth.layout')
@section('title', 'Entrar para conectar')
@section('content')
<h1>Entre para conectar o seu agente</h1>
<p>Depois de entrar, você escolhe o que ele pode fazer.</p>
<form method="post" action="/oauth/entrar">
    @csrf
    <label for="email">E-mail</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
    <label for="password">Senha</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required>
    <button type="submit">Entrar</button>
</form>
@if ($google)<a class="button secondary" href="/auth/google/redirect">Continuar com Google</a>@endif
@endsection
