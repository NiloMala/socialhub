# 24 — Agendar e publicar na própria tela de criação

Status: **Liberado**

## Problema

Em `/publicacoes/nova`, só existe "Salvar rascunho". "Agendar" e "Publicar agora" aparecem apenas depois de salvar, e o cliente não encontra onde agendar. O botão desabilitado também não diz o que falta.

## O que fazer (só front, `pages/composer.tsx`)

1. Mostrar na criação, e também na edição, um quadro de ações junto do formulário:
   - **Agendar** e **Publicar agora** (com `posts.publish`);
   - **Enviar para aprovação**;
   - **Salvar rascunho**.
2. Data e hora do agendamento visíveis na tela (campo ou a janela já existente), com o fuso do usuário.
3. Cada ação **salva antes** (`POST /posts` se for novo, `PATCH` se houver alteração) e depois chama `/schedule`, `/publish` ou `/submit`. Nenhum endpoint novo.
4. "Publicar agora" continua pedindo confirmação, **antes** de salvar e publicar.
5. Quando um botão estiver desabilitado, dizer o motivo ao lado: falta escolher uma conta, falta texto ou mídia, falta data.
6. No celular, o quadro fica logo abaixo do formulário, sem rolagem lateral.

## Cuidados

- **Não duplicar posts:** se salvar der certo e a ação seguinte falhar (`post_invalid`, limite do plano, `human_approval_required`), ir para `/publicacoes/{id}`, mostrar o erro ali e reaproveitar esse rascunho na próxima tentativa.
- Bloquear os botões enquanto uma ação estiver em andamento (evita clique duplo).
- Data no passado: avisar no campo, sem salvar.
- Sem `posts.publish`, a ação principal é "Enviar para aprovação" (regra do contrato 06).

## Aceite

- Criar e agendar um post novo sem sair da tela, em um único clique final.
- Erro de validação não cria um segundo rascunho ao tentar de novo.
- `npm run build` passa. Conferir no computador e no celular.

Depois de publicado, o back atualiza o texto e os prints de `/ajuda`.
