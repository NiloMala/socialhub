# SocialHub AI — Plataforma de Gestão, Automação e Inteligência para Redes Sociais

## 1. Contexto do projeto

Desenvolva uma plataforma SaaS multi-tenant para gerenciamento centralizado de redes sociais, produção de conteúdo, automação, inteligência artificial, campanhas comerciais e operações de creators.

Utilize como referência conceitual:

- WoopSocial MCP
- Buffer
- Hootsuite
- Metricool
- mLabs
- Later
- Sprout Social
- n8n
- Plataformas de creator management

Não desenvolver apenas um agendador de publicações. O objetivo é construir um sistema operacional de marketing digital, permitindo que empresas, agências, creators e agentes de IA gerenciem toda a operação em uma única plataforma.

O produto deverá atender tanto clientes que utilizam a interface visual quanto desenvolvedores e agentes que consomem API REST e MCP Server.

## 2. Diretrizes de desenvolvimento

Antes de implementar:

- Analise toda a estrutura existente do repositório.
- Identifique a stack, dependências e padrões adotados.
- Preserve funcionalidades existentes.
- Reutilize componentes sempre que possível.
- Não substitua tecnologias existentes sem justificativa.
- Crie um plano de implementação dividido em fases.
- Documente decisões arquiteturais.
- Priorize funcionalidades reais e operacionais.
- Não utilize dados simulados como se fossem integrações reais.
- Não invente endpoints de APIs externas.
- Consulte a documentação oficial dos provedores antes de implementar integrações.
- Utilize mocks somente em ambiente de demonstração ou testes, devidamente identificados.

A arquitetura deverá ser modular, segura, escalável e preparada para comercialização.

Evite overengineering. Comece com um monólito modular e processamento assíncrono.

## 3. Objetivos principais

A plataforma deverá permitir:

1. Conectar múltiplas contas de redes sociais.
2. Gerenciar múltiplas empresas e marcas.
3. Criar e publicar conteúdos em diferentes redes.
4. Agendar publicações individuais ou em massa.
5. Produzir conteúdos utilizando IA.
6. Gerenciar calendários editoriais.
7. Monitorar métricas e resultados.
8. Criar automações inteligentes.
9. Gerenciar equipes, agências e creators.
10. Criar campanhas comerciais.
11. Acompanhar conversões e monetização.
12. Disponibilizar API REST.
13. Disponibilizar MCP Server próprio.
14. Permitir operação por agentes externos de IA.
15. Comercializar acesso por planos e assinaturas.

## 4. Redes sociais

Preparar a arquitetura para integração com:

- Instagram
- Facebook
- TikTok
- YouTube
- LinkedIn
- X / Twitter
- Threads
- Pinterest
- Bluesky
- Google Business Profile
- Telegram

WhatsApp deverá ser tratado como canal complementar de comunicação, notificações e automações, respeitando suas APIs e políticas.

Cada integração deverá possuir uma matriz de capacidades, indicando quais funcionalidades são efetivamente suportadas:

- Publicação de texto.
- Publicação de imagens.
- Publicação de vídeos.
- Carrosséis.
- Stories.
- Reels.
- Shorts.
- Agendamento.
- Métricas.
- Comentários.
- Mensagens privadas.
- Webhooks.
- Limites de utilização.

Não assumir que todas as redes disponibilizam as mesmas funcionalidades.

## 5. Social Provider Gateway

Criar uma camada de abstração responsável pela comunicação com provedores externos.

Implementar contratos padronizados para:

- Autenticação OAuth.
- Conexão de contas.
- Renovação de tokens.
- Validação de conteúdo.
- Publicação.
- Consulta de status.
- Consulta de métricas.
- Processamento de webhooks.
- Desconexão de contas.

Estrutura conceitual:

```text
SocialProviderGateway
├── ProviderRegistry
├── CapabilityRegistry
├── AuthenticationService
├── PublishingService
├── AnalyticsService
├── WebhookService
└── Providers
    ├── WoopSocialProvider
    ├── MetaProvider
    ├── TikTokProvider
    ├── YouTubeProvider
    ├── LinkedInProvider
    ├── XProvider
    ├── PinterestProvider
    ├── ThreadsProvider
    └── BlueskyProvider
```

A arquitetura deverá permitir:

- Utilizar APIs oficiais diretamente.
- Utilizar WoopSocial como provedor opcional.
- Adicionar outros provedores.
- Selecionar provedores por rede ou organização.
- Substituir provedores sem alterar regras centrais.
- Monitorar custos e consumo de cada integração.

A utilização de intermediários em produção dependerá da validação dos respectivos termos comerciais e permissões de revenda.

## 6. Multi-tenancy

Implementar isolamento entre organizações.

Hierarquia:

```text
Plataforma
└── Organização
    ├── Workspaces
    │   ├── Marcas
    │   ├── Contas sociais
    │   ├── Publicações
    │   ├── Campanhas
    │   ├── Creators
    │   └── Automações
    ├── Equipe
    ├── Assinatura
    └── Configurações
```

Perfis de acesso:

- Superadministrador.
- Proprietário da organização.
- Administrador.
- Gestor de marketing.
- Social media.
- Designer.
- Editor.
- Analista.
- Aprovador.
- Creator.
- Cliente.
- Agente de IA.

Implementar RBAC com permissões granulares.

Nenhum usuário ou agente poderá acessar dados de outra organização sem autorização explícita.

## 7. Dashboard principal

Criar dashboard profissional contendo:

- Total de contas conectadas.
- Publicações realizadas.
- Publicações agendadas.
- Publicações pendentes.
- Publicações com falha.
- Alcance.
- Impressões.
- Engajamento.
- Crescimento de seguidores.
- Cliques.
- Conversões.
- Receita atribuída.
- Consumo de créditos de IA.
- Desempenho por rede social.
- Desempenho por marca.
- Desempenho por creator.
- Próximas publicações.
- Alertas de integrações.
- Atividade recente.
- Recomendações da IA.

Filtros globais por organização, workspace, marca, rede social e período.

Exibir métricas indisponíveis como indisponíveis, nunca como zero artificial.

## 8. Central de contas sociais

Desenvolver uma interface para:

- Conectar novas contas.
- Visualizar contas existentes.
- Organizar contas por marca.
- Identificar status da conexão.
- Exibir permissões concedidas.
- Verificar validade da autenticação.
- Reconectar contas expiradas.
- Consultar capacidades disponíveis.
- Visualizar histórico de publicações.
- Configurar responsáveis.
- Desconectar contas.

Armazenar tokens de forma criptografada.

Nunca expor credenciais ou tokens ao frontend.

## 9. Central de publicações

Criar um compositor universal de conteúdo.

Permitir:

- Criar uma publicação.
- Selecionar múltiplas redes.
- Selecionar múltiplos perfis.
- Escrever texto principal.
- Personalizar conteúdo por rede.
- Adicionar imagens.
- Adicionar vídeos.
- Criar carrosséis.
- Adicionar hashtags.
- Adicionar links.
- Configurar parâmetros UTM.
- Definir data e horário.
- Salvar rascunhos.
- Duplicar publicações.
- Criar modelos reutilizáveis.
- Enviar para aprovação.
- Publicar imediatamente.
- Agendar.
- Cancelar agendamentos.
- Reagendar.
- Importar publicações em massa.

Criar pré-visualização aproximada de cada rede social.

Implementar validação automática de:

- Tamanho de texto.
- Formatos de mídia.
- Resolução.
- Proporção.
- Duração de vídeos.
- Quantidade de arquivos.
- Permissões.
- Limites da API.
- Capacidades da conta conectada.

Uma publicação deverá poder gerar múltiplos destinos independentes.

Exemplo:

```text
Publicação principal
├── Instagram: publicado
├── Facebook: publicado
├── TikTok: processando
└── LinkedIn: falha
```

Falhas em uma rede não deverão impedir a publicação nas demais.

## 10. Motor de publicação

Implementar processamento assíncrono por filas.

Estados:

```text
draft
pending_approval
approved
scheduled
queued
processing
published
partially_published
failed
cancelled
```

Implementar:

- Idempotência.
- Controle de concorrência.
- Rate limiting.
- Retry com exponential backoff.
- Dead letter queue ou mecanismo equivalente.
- Logs de execução.
- Identificadores externos.
- Reconciliação de status.
- Monitoramento de filas.
- Notificações de falha.
- Cancelamento seguro.
- Controle de fuso horário.
- Armazenamento de datas em UTC.

Evitar publicações duplicadas em caso de timeout ou falha de comunicação.

## 11. Calendário editorial

Criar visualizações:

- Mensal.
- Semanal.
- Diária.
- Lista.
- Kanban.

Funcionalidades:

- Drag and drop.
- Reagendamento.
- Filtros por marca e rede.
- Identificação por cores.
- Status de aprovação.
- Campanhas associadas.
- Visualização de conflitos.
- Horários recomendados.
- Duplicação de conteúdo.
- Datas comemorativas.
- Planejamento recorrente.
- Visualização de lacunas no calendário.

Permitir que a IA sugira calendários completos para períodos determinados.

## 12. AI Content Studio

Desenvolver um estúdio central de produção de conteúdo utilizando inteligência artificial.

### Geração de textos

- Legendas.
- Títulos.
- Descrições.
- Hashtags.
- Chamadas para ação.
- Roteiros de vídeos.
- Textos comerciais.
- Conteúdo educativo.
- Conteúdo institucional.
- Variações para testes A/B.
- Adaptação por rede social.
- Traduções.
- Revisão ortográfica.
- Alteração de tom de voz.

### Geração de imagens

- Criativos comerciais.
- Banners.
- Posts.
- Capas.
- Thumbnails.
- Carrosséis.
- Imagens de produtos.
- Variações de criativos.
- Remoção de fundo.
- Redimensionamento.

### Geração de vídeos

Preparar integração com provedores de vídeo e processamento local ou remoto.

Funcionalidades:

- Texto para vídeo.
- Imagem para vídeo.
- Narração.
- Legendas automáticas.
- Vídeos verticais.
- Vídeos promocionais.
- Avatares.
- Cortes de vídeos.
- Conversão de proporções.
- Templates de vídeo.

Implementar processamento assíncrono para tarefas demoradas.

### Brand Kit

Cada marca deverá possuir:

- Logotipo.
- Paleta de cores.
- Tipografia.
- Tom de voz.
- Público-alvo.
- Produtos e serviços.
- Descrição institucional.
- Diferenciais.
- Palavras recomendadas.
- Palavras proibidas.
- Referências visuais.
- Exemplos de conteúdos aprovados.

A IA deverá utilizar essas informações como contexto para produzir conteúdo consistente.

## 13. Biblioteca de mídia

Criar uma biblioteca central de arquivos.

Recursos:

- Upload de imagens.
- Upload de vídeos.
- Pastas.
- Tags.
- Pesquisa.
- Favoritos.
- Histórico de utilização.
- Associação com campanhas.
- Associação com marcas.
- Metadados.
- Thumbnails.
- Controle de armazenamento.
- Identificação de arquivos duplicados.
- URLs temporárias e assinadas.

Preparar armazenamento compatível com S3.

Utilizar FFmpeg ou serviço equivalente para processamento de mídia quando necessário.

Validar formatos, tamanho e segurança dos arquivos enviados.

## 14. Agentes de inteligência artificial

Criar um módulo de agentes configuráveis.

Agentes iniciais:

### Agente estrategista

Analisa objetivos comerciais, público-alvo, resultados anteriores e cria estratégias de conteúdo.

### Agente de tendências

Identifica tendências utilizando fontes autorizadas, dados disponíveis e pesquisas externas.

Deve informar fontes, datas e nível de confiança.

### Agente de conteúdo

Produz legendas, textos, roteiros e ideias.

### Agente criativo

Coordena a geração de imagens e vídeos.

### Agente de publicação

Valida conteúdos, seleciona destinos e prepara agendamentos.

### Agente analista

Analisa métricas e identifica oportunidades de melhoria.

### Agente comercial

Cria campanhas, chamadas para ação e estratégias de conversão.

### Agente supervisor

Coordena os demais agentes, acompanha tarefas e solicita aprovações.

Cada agente deverá possuir:

- Nome.
- Objetivo.
- Instruções.
- Modelo de IA.
- Ferramentas permitidas.
- Contexto da marca.
- Limite de consumo.
- Frequência de execução.
- Permissões.
- Histórico.
- Status.
- Política de aprovação.

Implementar níveis de autonomia:

1. Somente recomendar.
2. Criar rascunhos.
3. Preparar agendamentos.
4. Executar após aprovação.
5. Executar automaticamente dentro de regras autorizadas.

Por padrão, novos agentes não deverão publicar conteúdo automaticamente.

## 15. Automação de redes sociais

Criar um motor de automações baseado em gatilhos, condições e ações.

### Gatilhos

- Horário programado.
- Nova campanha.
- Novo produto.
- Publicação aprovada.
- Publicação realizada.
- Falha de publicação.
- Meta de desempenho atingida.
- Novo evento recebido por webhook.
- Solicitação via API.
- Solicitação via MCP.

### Condições

- Rede social.
- Marca.
- Tipo de conteúdo.
- Horário.
- Métricas.
- Status.
- Limite de orçamento.
- Disponibilidade de créditos.

### Ações

- Gerar conteúdo.
- Gerar imagem.
- Gerar vídeo.
- Criar rascunho.
- Solicitar aprovação.
- Agendar publicação.
- Publicar.
- Enviar notificação.
- Executar webhook.
- Gerar relatório.
- Criar tarefa.

Exemplo de automação:

```text
Toda segunda-feira às 08:00
    ↓
Analisar resultados da semana anterior
    ↓
Identificar conteúdos com melhor desempenho
    ↓
Gerar 7 novas ideias
    ↓
Criar legendas e criativos
    ↓
Montar calendário editorial
    ↓
Enviar para aprovação
    ↓
Agendar conteúdos aprovados
```

Inicialmente, implementar automações por templates e integração com n8n.

Não desenvolver um clone completo do n8n no MVP.

## 16. Central de tendências e inteligência

Criar módulo de pesquisa de oportunidades de conteúdo.

Recursos:

- Assuntos em alta.
- Tendências por segmento.
- Hashtags.
- Notícias relevantes.
- Datas comemorativas.
- Pesquisa de palavras-chave.
- Referências de conteúdo.
- Monitoramento de concorrentes quando permitido.
- Sugestões de campanhas.
- Oportunidades identificadas pela IA.

Permitir configuração de:

- Nichos.
- Países.
- Idiomas.
- Palavras-chave.
- Fontes.
- Frequência de atualização.

Não utilizar scraping que viole políticas das plataformas.

## 17. Analytics

Criar módulo de análise consolidada.

Métricas, quando disponibilizadas pelas APIs:

- Seguidores.
- Crescimento.
- Alcance.
- Impressões.
- Curtidas.
- Comentários.
- Compartilhamentos.
- Salvamentos.
- Visualizações.
- Tempo de visualização.
- Cliques.
- Taxa de engajamento.
- Conversões.
- Receita atribuída.

Funcionalidades:

- Comparação entre períodos.
- Comparação entre redes.
- Comparação entre marcas.
- Ranking de conteúdos.
- Ranking de creators.
- Identificação de melhores horários.
- Análise de formatos.
- Análise de campanhas.
- Exportação de relatórios.
- Relatórios recorrentes.
- Recomendações geradas por IA.

Armazenar snapshots históricos das métricas.

Preservar métricas originais de cada rede e documentar critérios de normalização.

Não somar métricas incompatíveis como se fossem equivalentes.

## 18. Central de creators

Criar módulo para gerenciamento de operações com dezenas ou centenas de creators.

Cadastro contendo:

- Nome.
- Contatos.
- Redes sociais.
- Nichos.
- Audiência.
- Localização.
- Status.
- Responsável.
- Campanhas.
- Contratos.
- Histórico.
- Modelo de remuneração.
- Links individuais.
- Cupons.
- Comissões.

Funcionalidades:

- Organizar creators em grupos.
- Criar campanhas.
- Distribuir briefings.
- Distribuir materiais.
- Solicitar conteúdos.
- Acompanhar entregas.
- Aprovar conteúdos.
- Acompanhar publicações.
- Acompanhar desempenho.
- Acompanhar conversões.
- Calcular comissões.
- Gerar ranking.
- Gerar relatórios individuais.

Criar portal exclusivo do creator contendo:

- Campanhas disponíveis.
- Campanhas atribuídas.
- Briefings.
- Materiais.
- Tarefas.
- Prazos.
- Links de divulgação.
- Cupons.
- Resultados.
- Comissões.

Toda conexão de conta social deverá ser autorizada pelo respectivo titular.

## 19. Campanhas comerciais

Permitir criação de campanhas para:

- Produtos físicos.
- Produtos digitais.
- Serviços.
- Lançamentos.
- Afiliados.
- E-commerce.
- Eventos.
- Geração de leads.
- Branding.

Cada campanha deverá possuir:

- Objetivo.
- Produto.
- Público-alvo.
- Orçamento.
- Período.
- Canais.
- Creators participantes.
- Materiais.
- Metas.
- Publicações.
- Links rastreáveis.
- Cupons.
- Conversões.
- Custos.
- Receita.
- Resultados.

Criar acompanhamento visual do progresso.

## 20. Monetização e social commerce

Preparar integrações futuras com:

- Shopify.
- WooCommerce.
- Hotmart.
- Kiwify.
- Amazon Afiliados.
- Mercado Livre.
- TikTok Shop.
- Outros programas de afiliados.

Utilizar APIs, webhooks e mecanismos de atribuição autorizados.

Funcionalidades:

- Cadastro de produtos.
- Catálogo de ofertas.
- Links rastreáveis.
- Links individuais por creator.
- Cupons.
- Rastreamento de cliques.
- Importação de conversões.
- Controle de comissões.
- Controle de custos.
- Receita por campanha.
- Receita por creator.
- Receita por canal.
- ROI.
- ROAS, quando houver dados de investimento publicitário.

Não considerar cliques como vendas.

Implementar deduplicação de conversões e regras de atribuição documentadas.

## 21. Social Inbox

Preparar uma caixa de entrada unificada, respeitando capacidades e permissões das APIs.

Funcionalidades:

- Comentários.
- Mensagens privadas.
- Menções.
- Classificação por assunto.
- Distribuição de atendimentos.
- Respostas rápidas.
- Sugestões de respostas por IA.
- Histórico.
- Tags.
- Priorização.
- Encaminhamento para atendentes.

Não implementar respostas automáticas irrestritas.

Aplicar políticas de aprovação, privacidade e limites por canal.

Este módulo poderá ser implementado após a consolidação do motor de publicação.

## 22. API REST

Disponibilizar API versionada.

Exemplo:

```text
/api/v1/accounts
/api/v1/workspaces
/api/v1/brands
/api/v1/posts
/api/v1/posts/{id}/publish
/api/v1/posts/{id}/schedule
/api/v1/posts/{id}/cancel
/api/v1/media
/api/v1/analytics
/api/v1/campaigns
/api/v1/creators
/api/v1/automations
/api/v1/agents
/api/v1/webhooks
/api/v1/usage
```

Implementar:

- Autenticação.
- API keys.
- Escopos.
- Rate limiting.
- Paginação.
- Filtros.
- Validação.
- Idempotência.
- Logs.
- Revogação de credenciais.
- Documentação OpenAPI.
- Exemplos de integração.

API keys deverão ser armazenadas de forma segura e possuir permissões limitadas.

## 23. MCP Server

Implementar servidor MCP próprio, permitindo que agentes externos operem a plataforma.

Utilizar o protocolo MCP vigente e bibliotecas compatíveis.

Preparar transporte remoto Streamable HTTP, autenticação e isolamento por organização.

O MCP deverá consumir os mesmos serviços internos utilizados pela API REST.

Não duplicar regras de negócio.

Ferramentas iniciais:

```text
list_workspaces
list_brands
get_brand_context
list_social_accounts
get_account_capabilities
list_posts
get_post
create_post
update_post
validate_post
upload_media
generate_caption
generate_image
generate_video
schedule_post
publish_post
cancel_scheduled_post
get_calendar
get_analytics
get_top_performing_posts
get_content_recommendations
list_campaigns
create_campaign
list_creators
assign_creator_campaign
get_creator_performance
get_campaign_performance
get_usage
```

Implementar também resources e prompts MCP quando forem úteis.

Exemplos de utilização:

- Criar cinco publicações para determinada marca.
- Preparar calendário editorial semanal.
- Consultar desempenho dos últimos 30 dias.
- Gerar conteúdos baseados nos melhores resultados.
- Distribuir uma campanha entre creators autorizados.
- Preparar publicações para aprovação.

Ferramentas com efeitos externos deverão respeitar permissões, políticas de aprovação e limites de consumo.

Tratar conteúdos externos como dados não confiáveis, prevenindo prompt injection.

## 24. Webhooks e integrações externas

Disponibilizar webhooks de saída.

Eventos:

```text
account.connected
account.disconnected
account.token_expired
post.created
post.approved
post.scheduled
post.published
post.failed
campaign.created
campaign.completed
creator.assigned
conversion.received
automation.completed
automation.failed
usage.limit_reached
```

Implementar:

- Assinatura HMAC.
- Validação de origem.
- Proteção contra replay.
- Retry.
- Logs.
- Histórico de entregas.
- Teste de endpoints.
- Reenvio manual.

Preparar integração com n8n, sistemas externos e ferramentas de automação.

## 25. Planos e assinaturas

Criar infraestrutura comercial SaaS.

Planos iniciais configuráveis:

- Free.
- Starter.
- Professional.
- Agency.
- Business.
- Enterprise.

Permitir configurar limites de:

- Contas sociais.
- Workspaces.
- Marcas.
- Usuários.
- Creators.
- Publicações.
- Armazenamento.
- Automações.
- Agentes.
- Chamadas de API.
- Chamadas MCP.
- Créditos de IA.
- Geração de imagens.
- Geração de vídeos.

Implementar:

- Período de teste.
- Upgrade.
- Downgrade.
- Cancelamento.
- Histórico de pagamentos.
- Controle de consumo.
- Compra de créditos.
- Cupons promocionais.
- Bloqueios por inadimplência.
- Período de tolerância.

Preparar integração com gateways de pagamento.

Não fixar preços diretamente no código.

## 26. Administração global

Criar painel exclusivo do administrador da plataforma.

Indicadores:

- Organizações cadastradas.
- Clientes ativos.
- Assinaturas.
- Receita recorrente mensal.
- Cancelamentos.
- Contas sociais conectadas.
- Publicações processadas.
- Taxa de sucesso.
- Consumo de IA.
- Custos por provedor.
- Margem por organização.
- Armazenamento utilizado.
- Filas.
- Falhas de integração.

Funcionalidades:

- Gerenciar organizações.
- Gerenciar usuários.
- Gerenciar planos.
- Gerenciar créditos.
- Configurar provedores.
- Configurar modelos de IA.
- Configurar feature flags.
- Consultar auditoria.
- Monitorar infraestrutura.
- Gerenciar avisos.
- Configurar templates.

## 27. Estrutura de banco de dados

Modelar inicialmente as seguintes entidades, adaptando aos padrões existentes no projeto:

```text
users
organizations
organization_members
workspaces
brands
brand_kits
roles
permissions
social_accounts
social_providers
social_account_credentials
social_account_capabilities
posts
post_targets
post_media
post_approvals
publication_jobs
publication_attempts
publication_logs
media_assets
media_folders
content_templates
content_ideas
content_calendars
campaigns
campaign_creators
campaign_assets
creators
creator_accounts
creator_deliverables
products
tracking_links
tracking_clicks
conversions
commissions
analytics_snapshots
analytics_metrics
ai_providers
ai_models
ai_agents
ai_agent_runs
ai_generations
ai_usage
automations
automation_triggers
automation_actions
automation_runs
notifications
webhook_endpoints
webhook_deliveries
api_keys
mcp_clients
plans
subscriptions
payments
credit_transactions
usage_records
audit_logs
system_settings
feature_flags
```

Criar migrations, índices, relacionamentos, constraints e estratégias de retenção.

Não criar todas as tabelas antecipadamente se os módulos correspondentes ainda não estiverem sendo implementados.

## 28. Interface e experiência visual

Desenvolver interface SaaS premium, moderna, profissional e responsiva.

Referências estéticas:

- Linear.
- Vercel.
- Notion.
- Metricool.
- Buffer.
- Stripe Dashboard.

Características:

- Tema claro e escuro.
- Sidebar recolhível.
- Header com seleção de workspace.
- Pesquisa global.
- Central de notificações.
- Command palette.
- Cards de indicadores.
- Gráficos interativos.
- Tabelas com filtros.
- Estados de carregamento.
- Estados vazios.
- Feedback de operações.
- Responsividade.
- Acessibilidade.
- Componentes reutilizáveis.

Menu principal:

```text
Visão geral

CONTEÚDO
  Publicações
  Calendário
  Estúdio IA
  Biblioteca de mídia
  Templates

INTELIGÊNCIA
  Tendências
  Analytics
  Recomendações

OPERAÇÃO
  Contas sociais
  Marcas
  Campanhas
  Creators
  Social Inbox

AUTOMAÇÃO
  Agentes IA
  Automações
  Histórico de execução

DESENVOLVEDORES
  API REST
  MCP Server
  Webhooks
  Integrações
  Logs

CONFIGURAÇÕES
  Organização
  Equipe
  Permissões
  Assinatura
  Consumo
```

Priorizar português do Brasil, preparando internacionalização para inglês e espanhol.

## 29. Landing page

Criar landing page comercial orientada à conversão.

Headline sugerida:

**Todas as suas redes sociais. Uma única operação inteligente.**

Subheadline:

Crie, automatize, publique e acompanhe conteúdos em múltiplas redes sociais com inteligência artificial, agentes autônomos e integrações avançadas.

Seções:

- Hero.
- Redes sociais suportadas.
- Demonstração do dashboard.
- Benefícios.
- Estúdio IA.
- Publicação multicanal.
- Automação.
- Gestão de creators.
- API e MCP.
- Casos de uso.
- Planos.
- Perguntas frequentes.
- CTA de cadastro.

Diferenciar funcionalidades disponíveis de funcionalidades futuras.

Não inventar depoimentos, números de clientes ou resultados comerciais.

## 30. Segurança e conformidade

Implementar desde o início:

- Isolamento multi-tenant.
- RBAC.
- Criptografia de credenciais.
- Proteção contra CSRF, XSS e SQL Injection.
- Validação de entradas.
- Proteção contra SSRF.
- Rate limiting.
- Auditoria.
- Revogação de tokens.
- Controle de sessões.
- Backups.
- Recuperação de falhas.
- Gestão segura de secrets.
- Validação de webhooks.
- Proteção contra prompt injection.
- Limites de consumo de IA.
- Consentimento para conexão de contas.
- Exclusão e exportação de dados.
- Políticas de retenção.
- Adequação à LGPD.

Não implementar mecanismos de spam, criação massiva de contas falsas, engajamento artificial ou evasão de restrições das plataformas.

## 31. Observabilidade e qualidade

Implementar:

- Logs estruturados.
- Monitoramento de filas.
- Métricas de processamento.
- Alertas de falhas.
- Health checks.
- Monitoramento de provedores.
- Rastreamento de custos.
- Testes unitários.
- Testes de integração.
- Testes de autorização.
- Testes de isolamento entre organizações.
- Testes de idempotência.
- Testes de publicação.
- Testes de webhooks.

Criar ambientes separados para desenvolvimento, homologação e produção.

## 32. Roadmap de implementação

### Fase 1 — Fundação

- Análise do repositório.
- Arquitetura modular.
- Autenticação.
- Multi-tenancy.
- Workspaces.
- Marcas.
- RBAC.
- Layout principal.
- Dashboard inicial.
- Configurações.

### Fase 2 — Core social

- Social Provider Gateway.
- Primeira integração real.
- Conexão de contas.
- Biblioteca de mídia.
- Compositor de publicações.
- Filas.
- Agendamento.
- Calendário.
- Histórico.
- Logs de publicação.

### Fase 3 — Inteligência artificial

- Gateway de provedores de IA.
- Brand Kit.
- Geração de textos.
- Geração de imagens.
- Templates.
- Controle de consumo.
- Sugestões de conteúdo.

### Fase 4 — API e MCP

- API REST.
- API keys.
- Documentação.
- MCP Server.
- Webhooks.
- Integração com n8n.
- Testes de segurança.

### Fase 5 — Comercialização

- Landing page.
- Planos.
- Assinaturas.
- Pagamentos.
- Limites.
- Créditos.
- Administração global.
- Onboarding.

### Fase 6 — Operações avançadas

- Analytics.
- Agentes IA.
- Automações.
- Campanhas.
- Gestão de creators.
- Portal do creator.
- Relatórios.

### Fase 7 — Expansão

- Social commerce.
- Conversões.
- Comissões.
- Social Inbox.
- Tendências.
- Geração avançada de vídeos.
- White label.
- Novos provedores.

## 33. Critérios de aceite do MVP

O MVP somente será considerado funcional quando permitir:

1. Criar uma organização.
2. Criar uma marca.
3. Conectar pelo menos uma conta social real.
4. Enviar uma imagem.
5. Gerar uma legenda utilizando IA.
6. Criar uma publicação.
7. Agendar uma publicação.
8. Processar a publicação por fila.
9. Publicar efetivamente na rede conectada.
10. Registrar o identificador externo.
11. Consultar o status da publicação.
12. Visualizar o histórico.
13. Criar uma publicação via API.
14. Criar uma publicação via MCP.
15. Garantir isolamento entre organizações.
16. Registrar consumo e custos.
17. Administrar falhas sem duplicar publicações.

## 34. Documentação obrigatória

Criar e manter:

```text
README.md
AGENTS.md
CLAUDE.md
.env.example

docs/
├── PRODUCT.md
├── ARCHITECTURE.md
├── DATABASE.md
├── ROADMAP.md
├── DEVELOPMENT_STATUS.md
├── API.md
├── MCP.md
├── SECURITY.md
├── DEPLOYMENT.md
├── SOCIAL_PROVIDERS.md
├── PROVIDER_CAPABILITIES.md
├── AI_PROVIDERS.md
├── TESTING.md
└── DECISIONS.md
```

AGENTS.md deverá conter instruções compartilhadas para agentes de desenvolvimento.

CLAUDE.md deverá referenciar as instruções compartilhadas, evitando duplicação e divergências.

DEVELOPMENT_STATUS.md deverá registrar:

- Funcionalidades concluídas.
- Funcionalidades em desenvolvimento.
- Próximas tarefas.
- Arquivos modificados.
- Dependências externas.
- Testes realizados.
- Bloqueios.
- Problemas conhecidos.

## 35. Instrução final de execução

Comece agora.

Primeiro analise o repositório e identifique o ambiente existente.

Depois:

1. Defina a arquitetura inicial.
2. Crie a documentação base.
3. Organize o roadmap.
4. Implemente a fundação do sistema.
5. Crie o layout principal.
6. Implemente autenticação e multi-tenancy.
7. Inicie o Social Provider Gateway.
8. Implemente o fluxo vertical de uma publicação real.
9. Execute os testes disponíveis.
10. Atualize a documentação.

Não entregue apenas sugestões, wireframes ou explicações. Implemente código funcional.

Trabalhe incrementalmente, validando cada etapa antes de avançar.

Não tente implementar todos os módulos simultaneamente.

Quando houver dependência de credenciais, aprovação de API ou serviços externos, implemente os contratos, documente o bloqueio e prossiga com tarefas independentes.

Não declare integrações como concluídas sem validação real.

Ao finalizar cada etapa, informe:

- O que foi implementado.
- Quais arquivos foram alterados.
- Quais testes foram executados.
- Quais problemas foram encontrados.
- Quais decisões foram tomadas.
- Qual é a próxima etapa.

O objetivo final é construir um produto comercial, seguro, escalável e capaz de operar redes sociais por interface visual, API REST, automações e agentes MCP.
