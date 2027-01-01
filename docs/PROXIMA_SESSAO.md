# Comece por aqui

Atualizado em 2026-12-30. Resumo para retomar o trabalho sem reler a conversa.

## Em uma frase

SocialHub AI está no ar em https://socialhub.teatende.online, **com cobrança real ligada** desde 2026-12-30.

## Quem faz o quê

- **Back, deploy e revisão:** Claude, na raiz do repositório.
- **Front:** GPT, só em `frontend/` e `contratos/PENDENCIAS.md`, sem deploy nem push. Enquanto ele trabalha,
  não commitar nem reverter `frontend/`.
- A interface entre os dois é `contratos/`.

## Próximas tarefas, em ordem

1. Contrato 18 (landing premium): publicado em 2026-12-30. Ao aprovarem Meta e TikTok, mover as redes para "Disponíveis".
2. **Primeira venda real:** conferir se o aviso do Mercado Pago (produção) foi aceito e o plano ativou;
   testar o estorno.
3. **TikTok:** aprovado em 2026-12-30; servidor usa as chaves de produção.
4. **Operador nas páginas legais:** `LEGAL_NAME` e `LEGAL_DOCUMENT` no `.env` do servidor (desde 2026-12-30).
- **Pinterest:** publicado e validado no sandbox. Acesso **Standard** pedido em 2026-12-31 (app 1665422), pendente. Aprovado: trocar PINTEREST_API_URL do servidor para https://api.pinterest.com/v5, reconectar a conta, publicar um Pin real e mover o Pinterest para "Disponíveis" na landing.
- **Google/YouTube:** e-mail de requisitos recebido em 2026-12-31. Agentes e chaves não publicam nem agendam no YouTube (`human_approval_required`); não reabrir. Respondido em 2026-12-31 com uma conta de teste dedicada (organização "Google Review", sem prazo; senha fora do repositório). Não excluir a conta nem trocar a senha até o fim da análise; aguardar o retorno do Google.
- **Google Perfil da Empresa:** acesso à API pedido em 2026-12-31 (projeto do login do Google, perfil da AuroraTech). Prazo informado: 7 a 10 dias úteis. Não abrir outro caso. Liberado = cota de 300 QPM no console (0 = não). O provedor `google_business` ainda não foi escrito.
- **Mural das IAs (contrato 25) e chave de IA do cliente (contrato 26):** **publicados** em 2027-01-01. Falta o teste real: recado lido por um assistente e geração com chave de IA de verdade. Testado que uma tarefa agendada do Claude cria rascunho sozinha; ChatGPT não testado; Gemini não tem rotina. Nenhuma geração com chave real de IA foi feita.
5. **Meta:** verificação da empresa enviada em 2026-12-30 (textos da análise em `docs/meta/app-review.md`). verificação da empresa e App Review (sem isso, cliente de fora não conecta
   Instagram, Facebook nem Threads).
5. **Google:** responder os e-mails da verificação do YouTube (enviada em 2026-12-30).
6. Back ainda não feito: lote de posts, aprovação por link, pró-rata ao aumentar marcas, métricas do TikTok,
   backup fora do servidor, ajuste visual dos avisos na tela de assinatura cancelada.

## Publicar uma mudança

1. `composer test` (ou `php vendor/bin/phpunit`) e `php vendor/bin/pint`.
2. Se mudou o front: `npm run build` em `frontend/` (a saída `public/spa` não vai para o Git).
3. `git push origin main`.
4. Na VPS (acesso no documento da infraestrutura, fora do Git), na pasta do site: `git pull --ff-only`,
   dono dos arquivos = usuário do site, `.env` com permissão 640, `artisan migrate --force` se houver
   migration, `artisan optimize` e `supervisorctl restart 'socialhub-queue:*'`.
6. Se mudou o front, enviar `public/spa` junto (tar por SSH).
6. Conferir `/up` e a tela alterada.

## Cuidados

- O repositório é **público**: nada de IP, chaves, senhas ou dados de clientes em arquivos versionados.
- Cobrança: não trocar chaves nem ligar/desligar sem o usuário confirmar. Testes de pagamento usam as
  chaves de teste e uma conta compradora de teste, nunca em cima da venda ligada sem combinar.
- Não declarar integração pronta sem teste com conta real.
- Produção usa MariaDB; os testes rodam em SQLite.

**Vídeo da landing:** `frontend/src/assets/demo.mp4` é uma gravação da tela real com marcas fictícias (versionada). O CSS recorta a área 786×1008 a partir de x=567, y=36 de um quadro 1920×1080; um vídeo novo precisa seguir esse formato. Nunca gravar com contas ou dados reais.

## MCP com login (2026-12-31)

- Publicado OAuth 2.1 no `/mcp` (Laravel Passport) para ChatGPT e Claude; chaves `shk_` seguem iguais. Detalhes em `docs/MCP.md`.
- Testado em PHPUnit e num servidor local de ponta a ponta. **Conexão real pelo ChatGPT validada pelo dono em 2026-12-31** (26 ferramentas, leitura de workspaces, marcas e contas). Rascunho criado pelo ChatGPT com o kit da marca (conferido no banco: `draft`, sem publicar). Gemini validado pelo dono em 2026-12-31 (login OAuth, leitura das marcas). Claude usa chave; conector do claude.ai por login ainda não testado.

## Central de Ajuda

`/ajuda` (`resources/views/help/index.blade.php`, prints em `public/ajuda-img/`, só dados fictícios). Mudou uma tela ou uma regra, atualize o texto e o print. A conexão do claude.ai por login foi testada pelo dono em 2026-12-31.
