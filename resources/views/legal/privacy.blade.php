@extends('legal.layout')
@section('title', 'Política de Privacidade')
@section('content')
<h1>Política de Privacidade</h1>
<small>Atualizada em 31 de dezembro de 2026.</small>

<p>Esta política explica como o SocialHub AI, disponível em socialhub.teatende.online, trata dados pessoais, conforme a Lei Geral de Proteção de Dados (Lei nº 13.709/2018).</p>

<h2>1. Quem é o responsável</h2>
<p>{{ $name }}@if($document), inscrita no CNPJ sob o nº {{ $document }},@endif opera o SocialHub AI. Contato para assuntos de privacidade: <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
<p>Somos controladores dos dados da sua conta. Sobre o conteúdo que uma organização cadastra (marcas, publicações, arquivos, creators, campanhas e conversões), a organização é a controladora e nós tratamos os dados em nome dela.</p>

<h2>2. Dados que tratamos</h2>
<ul>
<li><strong>Cadastro:</strong> nome, e-mail, senha (guardada apenas de forma irreversível), idioma, fuso horário e o aceite dos termos.</li>
<li><strong>Entrar com Google:</strong> recebemos do Google seu nome, seu e-mail e um identificador da conta, usados somente para criar e acessar sua conta. Não acessamos seus e-mails, contatos ou arquivos.</li>
<li><strong>Redes sociais conectadas:</strong> identificador, nome de usuário, nome de exibição, foto de perfil e as credenciais de acesso (senha de app, token de bot ou token de autorização), guardadas criptografadas.</li>
<li><strong>Conteúdo:</strong> publicações, imagens, vídeos, identidade de marca, modelos, agendamentos e o resultado de cada publicação (endereço e identificador na rede).</li>
<li><strong>Métricas:</strong> números que a rede social disponibiliza, como seguidores e interações, quando disponíveis.</li>
<li><strong>Campanhas:</strong> dados de creators e conversões que a organização informar. Nos links rastreáveis contamos apenas o número de cliques, sem guardar quem clicou.</li>
<li><strong>Aprovação por link:</strong> quando um cliente responde a um link de aprovação, sem ter conta, guardamos o nome que informar, o recado, a decisão e a data. A organização que enviou o link vê esses dados. Eles ficam no histórico da publicação até ela ou a organização ser excluída, e nos registros de auditoria pelo prazo indicado abaixo.</li>
<li><strong>Segurança e funcionamento:</strong> endereço IP, navegador, data e ações realizadas, em sessões, registros de auditoria e registros do servidor.</li>
</ul>

<h2>3. Para que usamos</h2>
<ul>
<li>Prestar o serviço: autenticar, publicar e agendar o que você pedir e mostrar resultados (execução de contrato).</li>
<li>Proteger contas e investigar abusos (legítimo interesse e exercício de direitos).</li>
<li>Enviar e-mails de confirmação, recuperação de senha, convites e avisos do serviço.</li>
<li>Cumprir obrigações legais.</li>
</ul>
<p>Não vendemos dados pessoais, não os usamos para publicidade e não usamos seu conteúdo para treinar modelos de inteligência artificial.</p>

<h2>4. Com quem os dados são compartilhados</h2>
<ul>
<li><strong>Redes sociais que você conectar</strong> (Bluesky, Telegram, Facebook, Instagram, Threads, LinkedIn, YouTube, TikTok e Pinterest, conforme estiverem disponíveis para a sua conta): recebem o conteúdo que você manda publicar. O que for publicado passa a seguir a política de cada rede.</li>
<li><strong>Google:</strong> no login com Google e no carregamento das fontes da interface.</li>
<li><strong>Cloudflare:</strong> entrega e proteção do site.</li>
<li><strong>Provedor de hospedagem:</strong> onde ficam o banco de dados e os arquivos.</li>
<li><strong>Provedores de inteligência artificial</strong> (Anthropic, Meta, OpenAI ou Google): somente quando você usa a geração de conteúdo, recebendo o seu pedido e os dados da marca necessários. Se a sua organização cadastrar a própria chave de IA, ela é guardada criptografada, não é mostrada de novo e pode ser removida a qualquer momento.</li>
<li><strong>Integrações que você autorizar:</strong> agentes que você conectar por chave ou autorizando o acesso com o seu login (como Muse, ChatGPT ou Claude), webhooks e aplicativos que usem a API recebem os dados permitidos pelo token.</li>
<li><strong>Autoridades</strong>, quando a lei ou uma ordem válida exigir.</li>
</ul>
<p>Alguns desses fornecedores podem tratar dados fora do Brasil.</p>

<h2>5. Dados de plataformas da Meta</h2>
<p>Quando a conexão com Facebook, Instagram ou Threads estiver disponível e você a autorizar, usaremos os dados recebidos (identificação das páginas e perfis, tokens de acesso, publicações e métricas) apenas para as funções que você pedir dentro do SocialHub AI. Você pode remover o acesso a qualquer momento, aqui ou nas configurações da própria Meta.</p>

<h3>Pinterest</h3>
<p>Ao conectar o Pinterest, recebemos a identificação, o nome de usuário e a foto da conta, os nomes das suas pastas e os tokens de acesso. Usamos apenas para publicar, na pasta escolhida, os Pins que você pedir. Você pode retirar o acesso desconectando a conta aqui ou nas configurações do Pinterest.</p>

<h3>TikTok</h3>
<p>Ao conectar o TikTok, recebemos a identificação, o nome e a foto da conta e os tokens de acesso. Usamos apenas para enviar, como rascunho, os vídeos que você pedir; a publicação é concluída por você no aplicativo do TikTok. Você pode retirar o acesso desconectando a conta aqui ou nas configurações do TikTok.</p>

<h3>Dados das APIs do Google</h3>
<p>Vale para o login com Google e para os canais do YouTube.</p>
<ul>
<li>Compartilhamento: não vendemos esses dados, não os usamos em publicidade, não os enviamos a provedores de inteligência artificial e não os usamos para treinar modelos. Eles ficam nos servidores do provedor de hospedagem e passam pela Cloudflare. Se a organização criar um token para um agente ou integração, ele pode ler o nome do canal e os números que o token permitir, mas não pode publicar nem agendar no YouTube.</li>
<li>Proteção: conexão criptografada (HTTPS), tokens de acesso guardados criptografados, separação entre organizações e controle de permissões.</li>
<li>Guarda e exclusão: ao desconectar o canal, apagamos os tokens e pedimos ao Google a revogação do acesso. O nome e a foto do canal, o histórico de publicações e os números já coletados ficam até a exclusão da organização, ou até você pedir a exclusão pelo contato desta política (atendida em até 15 dias).</li>
</ul>

<h3>YouTube</h3>
<p>Ao conectar um canal, usamos os Serviços de API do YouTube para enviar os vídeos que você pedir e ler o nome, a foto e os números do canal e dos vídeos enviados. Esses dados seguem também a <a href="https://policies.google.com/privacy">Política de Privacidade do Google</a>. Você pode retirar o acesso a qualquer momento desconectando a conta aqui ou em <a href="https://myaccount.google.com/permissions">myaccount.google.com/permissions</a>.</p>
<p>O uso e a transferência, para qualquer outro aplicativo, das informações que o SocialHub AI recebe das APIs do Google seguem a <a href="https://developers.google.com/terms/api-services-user-data-policy">Política de Dados do Usuário dos Serviços de API do Google</a>, incluindo os requisitos de Uso Limitado (<em>Limited Use</em>).</p>
<p lang="en">SocialHub AI's use and transfer to any other app of information received from Google APIs will adhere to the <a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a>, including the Limited Use requirements.</p>

<h2>6. Por quanto tempo guardamos</h2>
<ul>
<li>Conta e conteúdo: enquanto a conta e a organização existirem. Alguns itens removidos na tela, como marcas, ficam marcados como excluídos até a exclusão da organização.</li>
<li>Credenciais de redes sociais: apagadas quando você desconecta a conta.</li>
<li>Registros de auditoria: {{ $auditMonths }} meses.</li>
<li>Notificações: {{ $notificationDays }} dias.</li>
<li>Cópias de segurança: feitas todos os dias e guardadas por 7 dias. Dados excluídos saem das cópias quando elas vencem.</li>
</ul>

<h2 id="exclusao">7. Como excluir seus dados</h2>
<ol>
<li><strong>Desconectar uma rede:</strong> Contas sociais → escolha a conta → Desconectar.</li>
<li><strong>Excluir sua conta:</strong> Configurações → Perfil → Meus dados → Excluir minha conta.</li>
<li><strong>Excluir a organização:</strong> Configurações → Organização → Excluir organização. Apaga publicações, arquivos, contas conectadas e chaves. Só o proprietário pode fazer isso, e quem é o único proprietário precisa fazê-lo antes de excluir a própria conta.</li>
<li>Se não conseguir acessar, escreva para <a href="mailto:{{ $email }}">{{ $email }}</a> com o assunto "Exclusão de dados", a partir do e-mail cadastrado. Respondemos em até 15 dias.</li>
</ol>
<p>A exclusão não remove o que já foi publicado nas redes sociais; apague essas publicações na própria rede.</p>

<h2>8. Seus direitos</h2>
<p>Você pode pedir confirmação do tratamento, acesso, correção, anonimização, portabilidade, exclusão, informação sobre compartilhamento e revogar consentimentos. Para baixar seus dados, use Configurações → Perfil → Meus dados. Para os demais pedidos, escreva para o contato acima. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>

<h2>9. Segurança</h2>
<p>Usamos conexão criptografada (HTTPS), criptografia das credenciais das redes, separação dos dados entre organizações, controle de permissões e registro de ações sensíveis. Nenhum sistema é totalmente imune; se houver incidente com risco relevante, avisaremos os afetados e a ANPD conforme a lei.</p>

<h2>10. Cookies e armazenamento no navegador</h2>
<p>Usamos apenas cookies necessários para manter você conectado e proteger os formulários, e guardamos no navegador a organização e o workspace escolhidos. Não usamos cookies de publicidade nem ferramentas de rastreamento de audiência.</p>

<h2>11. Menores de idade</h2>
<p>O serviço é destinado a maiores de 18 anos.</p>

<h2>12. Alterações</h2>
<p>Mudanças nesta política serão publicadas nesta página, com a nova data. Mudanças relevantes serão avisadas por e-mail ou dentro do sistema.</p>
@endsection
