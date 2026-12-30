# Contrato 18 — Landing page premium

Pré-requisitos: [00](00-convencoes.md), [16](16-landing-onboarding.md), [17](17-planos-pagamento.md).
Só front. **Não há endpoint novo.** A venda está ligada: esta página é a vitrine que cobra.

Antes de começar, leia o código atual de `landing.tsx`, `plan-card.tsx`, `style.css` e `i18n/pt-BR.ts`.
Não reverta nada. Este contrato substitui as seções 1 do contrato 16 (a ordem e o conteúdo abaixo valem).

## Objetivo

Passar percepção de produto premium e levar ao cadastro. Hoje a página é correta, mas genérica.

## Direção visual

- Topo e chamada em fundo escuro (azul quase preto) com o roxo da marca como destaque; restante claro,
  alternando fundos para separar as seções. Funcionar também no tema escuro.
- Tipografia grande e com hierarquia clara na chamada; muito respiro; grade consistente.
- **A estrela é o produto:** uma ilustração da interface feita em HTML/CSS (compositor com várias redes,
  a conferência do kit barrando um telefone errado, e o calendário), legendada como "Ilustração".
  Usar dados genéricos ("Sua Marca"), nunca clientes, números de resultado ou métricas inventadas.
- Movimento discreto (entrada das seções, destaque no hover), respeitando `prefers-reduced-motion`.
- Sem fontes, scripts, imagens ou vídeos de terceiros, e sem dependência pesada nova.
- Ícones das redes em `components/brand-icons.tsx`.

## Seções, nesta ordem

1. **Topo fixo:** marca, âncoras (Recursos, Redes, Planos, Dúvidas), "Entrar" e "Criar conta".
2. **Chamada:** título atual, frase de apoio, botão principal "Criar conta" e secundário "Ver planos",
   ao lado da ilustração do produto.
3. **O problema que resolve:** publicar telefone, preço ou conta da marca errada. Antes e depois, sem números.
4. **Kit anti-erro:** o diferencial. Barra telefone de outra marca, palavra proibida e conta trocada;
   avisa sobre endereço e preço fora do kit. Confere o **texto**, não a imagem.
5. **Como funciona:** três passos (conectar as redes; criar e revisar; aprovar e agendar).
6. **Recursos:** calendário, aprovação, várias marcas, biblioteca de mídia, analytics, agentes via API e MCP
   (o cliente conecta o próprio agente).
7. **Redes**, em três grupos (não misturar):
   - **Disponíveis:** YouTube, Bluesky, Telegram.
   - **Em aprovação pela plataforma:** Instagram, Facebook (Páginas), Threads, TikTok.
     Texto: "A integração está pronta e aguarda a aprovação da plataforma para novos clientes."
   - **Em breve:** LinkedIn, Pinterest, X.
8. **Planos:** `GET /api/v1/plans`, com o `plan-card` atual, anual e mensal. Lista vazia: não mostrar a seção
   nem o botão "Ver planos". Só quando houver planos, dizer "14 dias de teste grátis, sem cartão".
9. **Dúvidas** (acordeão acessível), com estas respostas:
   - *Preciso de cartão para testar?* Não. O teste dura 14 dias e não vira cobrança sozinho. (Só com planos.)
   - *Como pago?* Na página do Mercado Pago. Mensal no cartão, renovado a cada mês; anual em pagamento único.
   - *Posso cancelar?* Sim, quando quiser; o acesso continua até o fim do período pago. Há 7 dias para
     desistir com devolução total.
   - *O SocialHub vê minha senha das redes?* A autorização é feita na própria rede. No Bluesky e no
     Telegram usa-se senha de app ou token de bot, que ficam criptografados.
   - *Como funciona o TikTok?* O vídeo chega como rascunho e você publica pelo aplicativo do TikTok.
   - *A inteligência artificial está incluída?* Você conecta o seu próprio agente pela API ou pelo MCP.
10. **Chamada final** e **rodapé** (termos, privacidade, contato@socialhub.teatende.online).

## Não escrever

Depoimentos, número de clientes, resultados, "ilimitado", "líder", selos ou parcerias que não existem,
white-label, aprovação por link ou WhatsApp, geração de texto/imagem por IA dentro do sistema,
métricas de alcance garantidas ou preço que não venha da API.

## Critérios de aceite

- `npm run build` sem erro; nada fora de `frontend/` alterado (exceto `contratos/PENDENCIAS.md`).
- Sem rolagem lateral em 390 px; botão principal visível sem rolar no celular.
- Contraste AA, foco visível, navegação por teclado no menu e no acordeão.
- Textos no i18n. `/` com sessão continua indo para `/painel`.
- Não fazer deploy nem `git push`: o back revisa e publica.
