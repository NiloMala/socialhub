# Comece por aqui

Atualizado em 2026-12-31 (noite). Resumo para retomar o trabalho sem reler a conversa.

## Em uma frase

SocialHub AI está no ar em https://socialhub.teatende.online, **com cobrança real ligada** desde 2026-12-30.
Tudo o que foi feito está commitado, enviado ao GitHub e publicado.

## Publicado em 2027-01-01

- E-mail quando um post falha. Testado só com envio simulado.
- Acesso por agente (contrato 27): cada chave ou conexão por login tem uma lista de workspaces, editável na
  tela; rascunho sem destino. Chaves antigas seguem vendo tudo até serem editadas ou revogadas. A coluna
  `api_keys.workspace_id` ficou só para desfazer a migração; pode ser removida numa versão futura.
- GPT e Gemini no Estúdio IA (contrato 26). **Sem teste com chave real**; Muse também não foi retestado.
- Link para o WhatsApp (contrato 28): número no kit da marca, opção "Levar para o WhatsApp" na publicação,
  um link por destino e cliques na publicação e no Analytics. Instagram, TikTok e stories não recebem o link.
  Testado em 2027-01-01 na Página da NetShark: post público e link abrindo o WhatsApp certo. A Meta abre o
  link se passando por celular; visitas da rede dela não contam (`RedirectController`). Em cada rede nova,
  conferir o contador contra o log. Fases seguintes, ainda não aprovadas: contar conversas pelo Hub TeAtende
  e depois vendas.
- Filtro de datas do Analytics e do painel: o dia final agora entra inteiro (`app/Support/Http/Period.php`).

## Link de conexão do cliente (contrato 29, publicado em 2027-01-01)

- A agência gera em Contas sociais; o cliente abre `/conectar/{token}` sem login.
- Redes em análise saem de `CONNECTION_LINK_PENDING` no `.env` quando a plataforma aprovar
  (padrão: `instagram,facebook,threads`; em breve: `CONNECTION_LINK_SOON=pinterest`).
- **Falta o teste real:** conectar por link uma conta em um workspace de teste.

## Quem faz o quê

- **Back, deploy e revisão:** Claude, na raiz do repositório. Também ajusta o front quando o dono pede.
- **Front:** GPT, só em `frontend/` e `contratos/PENDENCIAS.md`, sem deploy nem push. Antes de editar,
  commitar ou publicar, olhar `git status`: o GPT pode estar trabalhando em paralelo.
- A interface entre os dois é `contratos/`.
- Publicar só depois do "sim" do dono para aquela mudança.

## Esperando o dono

- [ ] Deixar um recado para o Claude no Mural das IAs e ver se ele lê e responde (reconectar o conector se a
      ferramenta não aparecer).
- [ ] Gerar um texto no Estúdio IA com uma chave de IA real (digitar a chave só na tela, nunca na conversa).
- [ ] Preencher os preços dos produtos nos kits da AuroraTech e da NetShark.
- [ ] Apagar os rascunhos "[TESTE Muse]" e "[TESTE rotina]".
- [ ] Concluir a verificação de conta pedida no aviso do Google.
- [ ] Primeira venda real: conferir o aviso de produção do Mercado Pago, a ativação do plano e o estorno.

## Esperando as plataformas

- **Meta:** verificação da empresa enviada em 2026-12-30; depois, App Review (textos em
  `docs/meta/app-review.md`). Sem isso, cliente de fora não conecta Instagram, Facebook nem Threads.
- **Google/YouTube:** requisitos respondidos em 2026-12-31 com uma conta de teste dedicada (organização
  "Google Review", senha fora do repositório). Até o fim da análise: não excluir a conta, não trocar a senha
  e não mexer na tela de consentimento. Agentes e chaves não publicam nem agendam no YouTube
  (`human_approval_required`); não reabrir.
- **Google Perfil da Empresa:** acesso à API pedido em 2026-12-31; prazo informado de 7 a 10 dias úteis. Não
  abrir outro caso. Liberado = cota de 300 QPM no console (0 = não). Depois, escrever o provedor
  `google_business`, que ainda não existe.
- **Pinterest:** validado no sandbox; acesso **Standard** pedido em 2026-12-31. Aprovado: trocar
  `PINTEREST_API_URL` do servidor para `https://api.pinterest.com/v5`, reconectar a conta, publicar um Pin
  real e mover o Pinterest para "Disponíveis" na landing.

## Oferecido e ainda sem resposta

- Animar no mural só os personagens com recado em aberto.
- Usar Claude Sonnet 5.6 (mais barato) no Estúdio IA, no lugar do Opus 5.6.
- "Escritório" automático rodando no servidor, sobre a base do mural (custa IA por uso).
- Backup fora do servidor: **feito** em 2027-01-01 (e-mail diário criptografado, `deploy/backup-socialhub-email.sh`).
  Leva banco e configuração; os arquivos enviados passaram do limite do e-mail (10 MB no servidor) e seguem
  só na VPS. A senha está com o dono.
- Alertas por Telegram e e-mail.

Também por fazer: lote de posts, pró-rata ao aumentar marcas, métricas do TikTok, ajuste visual dos avisos na
tela de assinatura cancelada, caixa de mensagens.

## Mural das IAs (contrato 25)

- `/mural`, back em `app/Modules/Board/`, ferramentas MCP `list_tasks`, `get_task`, `list_agents`,
  `create_task`, `reply_task`, `complete_task`.
- O SocialHub não consegue chamar um assistente: ele lê o recado quando a pessoa pede ou na rotina dele.
  Tarefa agendada do Claude testada (cria rascunho sozinha); Muse consulta periodicamente; ChatGPT não
  testado; Gemini não tem rotina.
- Personagens ilustrados em `frontend/src/assets/assistants/*.webp`. Usam as marcas dos assistentes (OpenAI e
  Meta). O dono foi avisado do risco e decidiu publicar assim.

## Chave de IA do cliente (contrato 26)

A organização cadastra a própria chave (Claude ou Muse) no Estúdio IA; fica criptografada e o uso não conta na
cota do plano. As chaves de IA da plataforma estão vazias no servidor.

## Publicar uma mudança

1. `composer test` e `php vendor/bin/pint` (no Windows, ver o caminho do PHP em `AGENTS.md`).
2. Se mudou o front: `npm run build` em `frontend/` (a saída `public/spa` não vai para o Git).
3. `git push origin main`.
4. Se houver migration, rodar antes o backup do banco no servidor (`/opt/backups/backup-socialhub.sh`).
5. Na VPS (acesso no documento da infraestrutura, fora do Git), na pasta do site: `git pull --ff-only`, dono
   dos arquivos = usuário do site, `.env` com permissão 640, `artisan migrate --force` se houver migration,
   `artisan optimize` e `supervisorctl restart 'socialhub-queue:*'`.
6. Se mudou o front, enviar `public/spa` junto (tar por SSH).
7. Conferir `/up`, o nome do `index-*.js` e a tela alterada.

## Cuidados

- O repositório é **público**: nada de IP, chaves, senhas ou dados de clientes em arquivos versionados.
- Cobrança: não trocar chaves nem ligar/desligar sem o dono confirmar. Testes de pagamento usam as chaves de
  teste e uma conta compradora de teste, nunca em cima da venda ligada sem combinar.
- Não declarar integração pronta sem teste com conta real.
- Produção usa MariaDB; os testes rodam em SQLite (138 passando em 2026-12-31).

## Outras referências

- **MCP com login:** OAuth 2.1 no `/mcp` para ChatGPT, Claude e Gemini; chaves `shk_` seguem valendo. Conexões
  validadas pelo dono em 2026-12-31. Detalhes em `docs/MCP.md`.
- **Central de Ajuda:** `/ajuda` (`resources/views/help/index.blade.php`, prints em `public/ajuda-img/`, só
  dados fictícios). Mudou uma tela ou uma regra, atualize o texto e o print.
- **Vídeos e prints da landing:** sempre com marcas fictícias, nunca com contas ou dados reais.
- **Situação detalhada:** `docs/DEVELOPMENT_STATUS.md`.
