@extends('oauth.layout')
@section('title', 'Autorizar agente')
@section('content')
<h1>{{ $client->name }} quer acessar sua conta</h1>
<p>A autorização será enviada para <strong>{{ $hosts }}</strong>. Só continue se foi você que pediu essa conexão.</p>
@if ($organizations->isEmpty())
    <div class="error">Seu usuário não tem permissão para conectar agentes. Peça ao proprietário ou a um administrador.</div>
@else
<form method="post" action="/oauth/consentir">
    @csrf
    <input type="hidden" name="auth_token" value="{{ $authToken }}">
    <p><strong>Workspaces que o agente vai acessar</strong></p>
    @foreach ($organizations as $member)
        @if ($organizations->count() > 1)<p>{{ $member->organization->name }}</p>@endif
        @foreach ($workspaces->where('organization_id', $member->organization_id) as $workspace)
            <label class="option"><input type="checkbox" name="workspace_ids[]" value="{{ $workspace->id }}" @checked($workspace->id === $workspaces->first()->id)> {{ $workspace->name }}</label>
        @endforeach
    @endforeach
    <p><strong>O que ele pode fazer neles</strong></p>
    <label class="option"><input type="checkbox" checked disabled> Ler marcas, contas, mídia, publicações, campanhas e relatórios</label>
    <label class="option"><input type="checkbox" name="allow[]" value="draft" checked> Criar e editar rascunhos e enviar para aprovação</label>
    <label class="option"><input type="checkbox" name="allow[]" value="campaigns"> Criar e gerenciar campanhas</label>
    <label class="option"><input type="checkbox" name="allow[]" value="schedule"> Agendar com pelo menos 1 hora de antecedência (no YouTube, só uma pessoa)</label>
    <label class="option"><input type="checkbox" name="allow[]" value="publish"> Publicar e agendar sem revisão (no YouTube, sempre só uma pessoa)</label>
    <button type="submit">Autorizar</button>
</form>
@endif
<form method="post" action="/oauth/authorize">
    @csrf
    @method('DELETE')
    <input type="hidden" name="state" value="{{ $state }}">
    <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
    <input type="hidden" name="auth_token" value="{{ $authToken }}">
    <button type="submit" class="secondary">Recusar</button>
</form>
<small>Conectado como {{ $user->email }}. Você pode cancelar o acesso quando quiser em Desenvolvedores → API REST.</small>
@endsection
