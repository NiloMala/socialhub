@php
    $mcp = rtrim((string) config('app.url'), '/').'/mcp';
    $print = function (string $nome, string $legenda) {
        [$w, $h] = @getimagesize(public_path("ajuda-img/{$nome}.jpg")) ?: [1024, 700];
        // A versão no endereço evita que o navegador mostre a imagem antiga depois de uma troca.
        $src = "/ajuda-img/{$nome}.jpg?v=".@filemtime(public_path("ajuda-img/{$nome}.jpg"));

        return new \Illuminate\Support\HtmlString('<figure><a href="'.$src.'" target="_blank" rel="noopener"><img src="'.$src.'" width="'.$w.'" height="'.$h.'" loading="lazy" alt="'.e($legenda).'"></a><figcaption>'.e($legenda).' <span>(clique para ampliar)</span></figcaption></figure>');
    };
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Central de Ajuda — SocialHub AI</title>
<meta name="description" content="Passo a passo para usar o SocialHub AI: contas, marcas, publicações, calendário, equipe e assistentes de IA.">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
:root{color-scheme:light dark;--bg:#f7f8fc;--card:#fff;--text:#17213a;--muted:#5b6780;--line:#e3e7f1;--link:#6d28d9;--soft:#f1ecff}
@media (prefers-color-scheme:dark){:root{--bg:#0b101f;--card:#121a2e;--text:#e8ebf5;--muted:#a5adc3;--line:#263052;--link:#b79cff;--soft:#211b40}}
*{box-sizing:border-box}html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--text);font:16px/1.65 system-ui,-apple-system,"Segoe UI",sans-serif}
header{background:#111827;color:#fff;padding:18px 20px}header .in{max-width:1180px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
header a{color:#fff;text-decoration:none;font-weight:650}header a.botao{padding:8px 14px;border:1px solid #ffffff40;border-radius:9px;font-size:14px}
.layout{max-width:1180px;margin:0 auto;padding:28px 20px 80px;display:grid;grid-template-columns:250px minmax(0,1fr);gap:32px;align-items:start}
nav{position:sticky;top:16px;max-height:calc(100vh - 32px);overflow:auto;font-size:14px}
nav strong{display:block;margin:14px 0 4px;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
nav a{display:block;padding:5px 10px;border-radius:7px;color:var(--text);text-decoration:none}nav a:hover{background:var(--soft);color:var(--link)}
h1{font-size:32px;line-height:1.2;margin:0 0 8px}h2{font-size:23px;line-height:1.3;margin:0 0 12px}h3{font-size:17px;margin:26px 0 6px}
section{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:26px;margin-top:20px;scroll-margin-top:16px}
a{color:var(--link)}.muted{color:var(--muted)}li{margin:6px 0}
figure{margin:18px 0}img{display:block;max-width:100%;height:auto;border:1px solid var(--line);border-radius:10px}
figure.estreita img{max-width:420px}
figcaption{font-size:13px;color:var(--muted);margin-top:6px}
.dica{background:var(--soft);border-radius:10px;padding:12px 16px;margin:16px 0}
code{background:var(--soft);padding:2px 6px;border-radius:5px;font-size:14px;overflow-wrap:anywhere}
pre{background:#111827;color:#f8fafc;padding:14px 16px;border-radius:10px;white-space:pre-wrap;font-size:14px}
.tabela{overflow-x:auto}table{border-collapse:collapse;width:100%;font-size:14px}th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line);vertical-align:top}
details{border-top:1px solid var(--line);padding:12px 0}summary{cursor:pointer;font-weight:650}
@media(max-width:860px){.layout{grid-template-columns:minmax(0,1fr)}nav{position:static;max-height:none;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:10px 14px;columns:2;column-gap:12px}nav strong{break-after:avoid}nav a{padding:4px 2px;break-inside:avoid}section{padding:18px}h1{font-size:26px}}
</style>
</head>
<body>
<header><div class="in"><a href="/">SocialHub AI · Central de Ajuda</a><a class="botao" href="/painel">Ir para o sistema &rarr;</a></div></header>
<div class="layout">
<nav aria-label="Assuntos">
    <strong>Começar</strong>
    <a href="#primeiros-passos">Primeiros passos</a>
    <a href="#conta">Criar a sua conta</a>
    <a href="#painel">Conhecer o painel</a>
    <a href="#workspaces">Workspaces</a>
    <strong>Preparar</strong>
    <a href="#marcas">Marcas e kit da marca</a>
    <a href="#contas">Conectar redes sociais</a>
    <a href="#link-cliente">Conectar as contas do cliente por link</a>
    <a href="#midia">Biblioteca de mídia</a>
    <strong>Publicar</strong>
    <a href="#publicar">Criar uma publicação</a>
    <a href="#agendar">Aprovar, publicar e agendar</a>
    <a href="#calendario">Calendário</a>
    <a href="#resultados">Resultados</a>
    <strong>Inteligência artificial</strong>
    <a href="#ia">Como funciona</a>
    <a href="#chatgpt">Conectar o ChatGPT</a>
    <a href="#claude">Conectar o Claude</a>
    <a href="#gemini">Conectar o Gemini</a>
    <a href="#muse">Muse e outros agentes</a>
    <a href="#avisos">Receber avisos no WhatsApp</a>
    <a href="#mural">Mural das IAs</a>
    <a href="#chave-ia">Estúdio IA com a sua chave</a>
    <strong>Conta</strong>
    <a href="#equipe">Equipe e permissões</a>
    <a href="#assinatura">Planos e assinatura</a>
    <a href="#duvidas">Problemas comuns</a>
</nav>
<main>
<h1>Como usar o SocialHub</h1>
<p class="muted">Guia passo a passo. As telas abaixo são de uma conta de demonstração, com dados fictícios.</p>

<section id="primeiros-passos">
<h2>Primeiros passos</h2>
<p>Faça nesta ordem. Em cada passo há uma explicação mais abaixo.</p>
<ol>
    <li><a href="#conta">Crie a sua conta</a> e a sua organização (a sua empresa ou agência).</li>
    <li><a href="#marcas">Cadastre uma marca</a> e preencha o kit dela.</li>
    <li><a href="#contas">Conecte uma rede social</a> e ligue a conta à marca.</li>
    <li><a href="#publicar">Crie a primeira publicação</a>.</li>
    <li><a href="#agendar">Publique ou agende</a>.</li>
    <li>Se quiser, <a href="#ia">conecte o seu assistente de IA</a>.</li>
</ol>
</section>

<section id="conta">
<h2>Criar a sua conta</h2>
<ol>
    <li>Abra <a href="/cadastro">a tela de cadastro</a>.</li>
    <li>Preencha o seu nome, o nome da organização, o e-mail e a senha. O botão do olho mostra a senha.</li>
    <li>Aceite os termos e clique em <b>Criar conta</b>. Também é possível usar <b>Continuar com Google</b>.</li>
    <li>Se chegar um e-mail de confirmação, clique no link (olhe também o spam).</li>
</ol>
{{ $print('cadastro', 'Tela de cadastro') }}
<p><b>Esqueceu a senha?</b> Na tela de entrada, clique em “Esqueci minha senha” e siga o link enviado por e-mail.</p>
</section>

<section id="painel">
<h2>Conhecer o painel</h2>
<p>A <b>Visão geral</b> mostra as contas conectadas e as publicações realizadas, agendadas, aguardando aprovação, com falha e em rascunho. Use os filtros de período, marca e rede.</p>
<p>O menu da esquerda é dividido em grupos. Clique em um grupo, como <b>Conteúdo</b> ou <b>Operação</b>, para abri-lo.</p>
{{ $print('painel', 'Visão geral e menu lateral') }}
</section>

<section id="workspaces">
<h2>Workspaces</h2>
<p>Um <b>workspace</b> é um espaço separado dentro da sua organização, por exemplo um para cada cliente da agência. Marcas, contas, mídia, publicações, calendário e mural de um não aparecem no outro.</p>
<ul>
    <li>Você começa com o workspace <b>Principal</b>. Para criar outro, abra <b>Configurações → Workspaces</b>. A quantidade depende do plano.</li>
    <li>Troque de workspace pelo seletor no topo da tela. Antes de criar ou conectar algo, confira em qual você está.</li>
    <li>Cada assistente de IA só acessa os workspaces que você liberar. Veja <a href="#acesso-agente">como liberar</a>.</li>
</ul>
</section>

<section id="marcas">
<h2>Marcas e kit da marca</h2>
<p>Cada empresa ou produto que você divulga é uma <b>marca</b>.</p>
<ol>
    <li>No menu, abra <b>Operação → Marcas</b>.</li>
    <li>Clique em <b>Criar marca</b> e informe nome, descrição e site.</li>
</ol>
{{ $print('marcas', 'Lista de marcas') }}
<h3>Preencher o kit da marca</h3>
<p>Abra a marca e role até <b>Brand Kit</b>. É o “manual” que protege os seus posts e orienta o assistente de IA: descrição, público, tom de voz, logotipo, diferenciais, palavras recomendadas e palavras a evitar.</p>
{{ $print('kit-da-marca', 'Kit da marca') }}
<div class="dica"><b>Proteção contra erros:</b> palavras cadastradas como “a evitar” impedem a publicação. Nos planos com kit completo, um telefone que não está no kit também é barrado, e o sistema avisa sobre site ou preço diferente. Por isso, coloque no kit o telefone, o site e os preços corretos.</div>
<h3 id="precos-e-links">Tabela de preços e links</h3>
<p>No kit, informe o preço de cada produto. Se o texto citar o produto com outro valor, a publicação mostra um aviso. Na tela do post, os links que começam com https também são testados: se não abrirem, aparece um aviso. Os avisos não impedem publicar, então revise antes.</p>
</section>

<section id="contas">
<h2>Conectar redes sociais</h2>
<ol>
    <li>Abra <b>Operação → Contas sociais</b> e clique em <b>Conectar conta</b>.</li>
    <li>Escolha a rede.</li>
    <li>Escolha a marca, marque a autorização e continue. Você autoriza no site da própria rede; o SocialHub não recebe a sua senha da rede.</li>
</ol>
{{ $print('conectar', 'Escolha da rede') }}
<div class="tabela"><table>
    <tr><th>Rede</th><th>O que você precisa saber</th></tr>
    <tr><td>YouTube</td><td>Só vídeo. A primeira linha do texto vira o título, e o vídeo é público. Enquanto o Google analisa o nosso app, pode aparecer um aviso de “app não verificado”.</td></tr>
    <tr><td>TikTok</td><td>O vídeo chega como rascunho no aplicativo do TikTok. O texto não vai junto: na publicação, clique em <b>Copiar legenda</b> e cole no aplicativo antes de publicar.</td></tr>
    <tr><td>LinkedIn</td><td>Perfil pessoal. A autorização vale 60 dias; depois, conecte de novo.</td></tr>
    <tr><td>Bluesky</td><td>Use o seu usuário e uma <b>senha de app</b>, criada nas configurações do Bluesky. Não use a senha principal.</td></tr>
    <tr><td>Telegram</td><td>No Telegram, fale com @BotFather, envie <code>/newbot</code> e copie o token. Depois adicione o bot como administrador do canal, com permissão para publicar.</td></tr>
    <tr><td>Instagram, Facebook e Threads</td><td>Em aprovação pela Meta: a conexão pode não estar disponível para todos ainda. O Instagram precisa ser profissional e estar ligado a uma Página.</td></tr>
    <tr><td>Pinterest</td><td>Em breve.</td></tr>
</table></div>
<p>Depois de conectar, a conta aparece na lista. Clique nela para trocar a marca, ver o que ela aceita, reconectar ou desconectar.</p>
{{ $print('contas', 'Contas conectadas') }}
</section>

<section id="link-cliente">
<h2>Conectar as contas do seu cliente por link</h2>
<p>O seu cliente conecta as próprias redes pelo celular, sem criar conta no SocialHub e sem passar senha para você.</p>
<ol>
    <li>Abra o workspace do cliente e vá em <strong>Contas sociais</strong>.</li>
    <li>Toque em <strong>Gerar link de conexão do cliente</strong> e escolha a marca, as redes e a validade.</li>
    <li>Copie o link ou toque em <strong>Abrir no WhatsApp</strong>. O link só aparece nessa hora: se perder, gere outro.</li>
    <li>O cliente abre o link e autoriza cada rede no site dela. Você recebe um aviso a cada conta conectada.</li>
</ol>
<p>Quem tiver o link consegue conectar contas no seu workspace, e mais nada: não vê publicações, mídias, marcas nem a equipe. Mande só para o cliente e use <strong>Revogar</strong> quando terminar.</p>
<p>Algumas redes ainda aparecem como <strong>Em aprovação</strong> ou <strong>Em breve</strong> e não podem ser conectadas por link. Hoje é o caso de Instagram, Facebook e Threads (em aprovação pela Meta) e do Pinterest (em breve).</p>
</section>

<section id="midia">
<h2>Biblioteca de mídia</h2>
<p>Abra <b>Conteúdo → Biblioteca de mídia</b> e clique em <b>Enviar arquivos</b>, ou arraste os arquivos para a área indicada.</p>
<ul>
    <li>Imagens JPEG, PNG, WebP ou GIF até 10 MB.</li>
    <li>Vídeos MP4 ou MOV até 100 MB.</li>
    <li>Você pode organizar em pastas, marcar favoritos e filtrar por marca.</li>
</ul>
<p>Cada rede tem limites próprios. O sistema confere antes de publicar.</p>
{{ $print('midia', 'Biblioteca de mídia') }}
</section>

<section id="publicar">
<h2>Criar uma publicação</h2>
<ol>
    <li>Abra <b>Conteúdo → Publicações</b> e clique em <b>Nova publicação</b>.</li>
    <li>Dê um <b>título interno</b> (só a equipe vê) e escolha a marca.</li>
    <li>Escreva o <b>texto principal</b>.</li>
    <li>Marque as <b>contas de destino</b>. Se quiser um texto diferente para uma conta, use <b>Variação para esta conta</b>.</li>
    <li>Em <b>Mídia</b>, clique em <b>Escolher da biblioteca</b> para anexar imagem ou vídeo.</li>
    <li>No fim do formulário, em <b>Ações da publicação</b>, agende, publique, envie para aprovação ou salve como rascunho.</li>
</ol>
<p>À direita aparece a <b>pré-visualização</b>, com a contagem de caracteres.</p>
{{ $print('novo-post', 'Preenchendo uma publicação') }}
{{ $print('escolher-imagem', 'Escolhendo a imagem: clique nela e depois em “Usar seleção”') }}
<p>Também há <b>Importar CSV</b>, para subir várias publicações de uma vez, e <b>Templates</b>, para reaproveitar textos.</p>
<h3 id="adaptar">Um conteúdo, um texto para cada rede</h3>
<p>Salve o rascunho com duas ou mais contas e clique em <b>Adaptar para cada rede com a IA</b>. O pedido é copiado: cole no assistente conectado (ChatGPT, Claude, Gemini ou Muse). Quando ele terminar, recarregue a página e revise o texto de cada conta. O Pinterest aceita só uma imagem.</p>
<p>Para aprovar várias de uma vez, use <b>Aprovar em lote</b> na lista de publicações.</p>
</section>

<section id="agendar">
<h2>Aprovar, publicar e agendar</h2>
<p>As opções ficam no quadro <b>Ações da publicação</b>, logo abaixo do formulário. Não é preciso salvar antes: cada botão salva e executa.</p>
<ul>
    <li><b>Agendar:</b> escolha a data e a hora e clique em <b>Agendar</b>. O sistema publica sozinho.</li>
    <li><b>Publicar agora:</b> pede confirmação e envia imediatamente.</li>
    <li><b>Enviar para aprovação:</b> quem tem permissão abre o post e aprova ou rejeita com um comentário.</li>
    <li><b>Salvar rascunho:</b> guarda para continuar depois.</li>
</ul>
<p>Dá para salvar um <b>rascunho sem contas de destino</b>, por exemplo antes de conectar uma rede. Ele aparece com o selo <b>sem destino</b>. Para enviar à aprovação, agendar ou publicar, escolha pelo menos uma conta.</p>
<p>Quando um botão está apagado, o motivo aparece junto dele. <b>Duplicar</b> e <b>Excluir</b> aparecem depois que a publicação existe.</p>
{{ $print('publicar-agendar', 'Data, hora e ações da publicação') }}
<p>Se uma rede falhar, abra a publicação para ver o motivo na conta correspondente e tente de novo. O histórico fica no fim da página.</p>
<p>Quando uma publicação falha, quem pode publicar é avisado no sistema e, se tiver o e-mail confirmado, também <b>por e-mail</b>, com o motivo e o link.</p>
<h3 id="aprovacao-cliente">Pedir aprovação ao cliente pelo WhatsApp</h3>
<p>O seu cliente aprova pelo celular, sem criar conta.</p>
<ol>
<li>Abra a publicação salva e clique em <b>Pedir aprovação pelo WhatsApp</b>.</li>
<li>Se quiser, escolha a data: ao ser aprovada, a publicação fica agendada sozinha. Não vale para o YouTube.</li>
<li>Clique em <b>Gerar link</b> e depois em <b>Abrir o WhatsApp</b>, ou copie o link.</li>
<li>O cliente vê a imagem e o texto e toca em <b>Aprovar</b> ou <b>Pedir ajuste</b>.</li>
</ol>
<p>A resposta aparece nas notificações e no histórico da publicação. O link vale por 7 dias e deixa de funcionar se a publicação for editada ou se você gerar outro. Envie só para o cliente: quem tiver o link consegue responder.</p>
</section>

<section id="calendario">
<h2>Calendário</h2>
<p>Abra <b>Conteúdo → Calendário</b>. Há visões de mês, semana, dia, lista e quadro (Kanban), com filtro por marca e conta.</p>
{{ $print('calendario', 'Calendário do mês') }}
<p>Clique em uma publicação para ver a <b>prévia</b> sem sair da tela. Em <b>Abrir publicação</b> você vai para a tela completa.</p>
{{ $print('previa-calendario', 'Prévia da publicação') }}
</section>

<section id="resultados">
<h2>Resultados</h2>
<p>Em <b>Analytics</b> você acompanha as publicações e as métricas, e pode exportar em CSV. As métricas são coletadas a cada 6 horas. Telegram e LinkedIn não informam métricas, e nesses casos aparece “Indisponível”.</p>
{{ $print('analytics', 'Tela de Analytics') }}
</section>

<section id="ia">
<h2>Assistentes de IA: como funciona</h2>
<p>Você conecta ao SocialHub o assistente que já usa e pede em português, por exemplo:</p>
<pre>No SocialHub, crie um rascunho para a marca Padaria Exemplo, só para a conta @padaria no Bluesky,
usando o kit da marca. Não publique nem agende. Depois valide e me mostre o resultado.</pre>
<ul>
    <li>A assinatura do assistente é sua, contratada à parte.</li>
    <li>Por padrão, ele só <b>lê e cria rascunhos</b>. Você revisa e publica.</li>
    <li>No YouTube, publicar e agendar são sempre feitos por uma pessoa.</li>
    <li>O assistente ainda não envia arquivos. Suba a imagem na biblioteca e peça para anexá-la, ou anexe você mesmo.</li>
</ul>
<p>O endereço de conexão, usado nos passos abaixo, é:</p>
<pre>{{ $mcp }}</pre>
<p>Para saber das pendências, pergunte: <b>“o que precisa de mim no SocialHub?”</b>. O assistente lista o que falhou, o que aguarda aprovação, os rascunhos, o que sai nas próximas 72 horas, os recados do mural e as contas expiradas.</p>
<h3>A tela de autorização</h3>
<p>No ChatGPT, no Claude e no Gemini, o SocialHub abre uma tela de autorização. Entre com a sua conta, marque os <b>workspaces</b> que o assistente vai acessar (confira qual já vem marcado) e o que ele pode fazer neles. <b>Deixe “Publicar e agendar” desmarcado</b>, a menos que você queira que ele publique sem revisão.</p>
<div class="estreita">{{ $print('autorizar', 'Tela em que você escolhe os workspaces e as permissões') }}</div>
<p>Cada conexão vale para workspaces de uma só organização. Para cortar o acesso depois: <b>Desenvolvedores → API REST</b> e exclua a conexão com “(login)” no nome. Cada conexão conta no limite de chaves do plano.</p>
<h3 id="acesso-agente">Quais workspaces cada assistente acessa</h3>
<p>Em <b>Desenvolvedores → Integrações</b> (ou <b>API REST</b>), cada conexão mostra a linha <b>Acessa</b>. Para mudar, clique em <b>Editar acesso</b>, marque ou desmarque os workspaces e salve. A chave continua a mesma, não precisa colar de novo no agente.</p>
{{ $print('editar-acesso', 'Liberando mais um workspace para um assistente') }}
<ul>
    <li>O nível (rascunho, agendar ou publicar) é um só e vale em <b>todos</b> os workspaces marcados.</li>
    <li>Para cortar todo o acesso, desconecte ou exclua a chave.</li>
    <li>Conexões marcadas como <b>chave antiga</b> ainda veem todos os workspaces. Edite o acesso para restringir.</li>
    <li>Um assistente com vários workspaces precisa olhar um de cada vez. No pedido, diga em qual trabalhar.</li>
</ul>

<h3 id="niveis">O quanto o assistente pode fazer</h3>
<ul>
<li><b>Só rascunhos:</b> ele cria e envia para aprovação. Uma pessoa publica.</li>
<li><b>Agendar:</b> ele agenda com pelo menos 1 hora de antecedência, para você poder ver e cancelar. Não publica na hora.</li>
<li><b>Publicar:</b> ele publica e agenda sozinho. A publicação é pública na hora.</li>
</ul>
<p>Agendar e publicar dependem do plano, e no YouTube só uma pessoa faz isso. Para mudar o nível, desconecte e conecte de novo. O quanto cada assistente preparou e foi aproveitado no mês aparece em <b>Analytics</b>.</p>
</section>

<section id="chatgpt">
<h2>Conectar o ChatGPT</h2>
<ol>
    <li>No ChatGPT, abra <b>Plugins</b>, clique em <b>+</b> e escolha <b>Add custom MCP server</b>.</li>
    <li>Nome: <code>SocialHub</code>. URL: <code>{{ $mcp }}</code>.</li>
    <li>Autenticação: <b>OAuth</b>. Não preencha ID nem segredo de cliente.</li>
    <li>Na tela do SocialHub, entre e clique em <b>Autorizar</b>.</li>
    <li>Teste no chat: “liste minhas marcas no SocialHub”.</li>
</ol>
<p class="muted">Os nomes dos menus do ChatGPT podem mudar, e a opção depende do seu plano.</p>
</section>

<section id="claude">
<h2>Conectar o Claude</h2>
<ol>
    <li>No Claude, abra <b>Customize → Connectors</b> (em algumas versões, <b>Settings → Connectors</b>).</li>
    <li>Clique em <b>+ Add</b> e em <b>Add custom connector</b>.</li>
    <li>Cole o endereço <code>{{ $mcp }}</code> e continue.</li>
    <li>Método de entrada: <b>OAuth</b>. Conclua com <b>Add</b>.</li>
    <li>Na tela do SocialHub, entre e clique em <b>Autorizar</b>.</li>
</ol>
<p class="muted">Em planos de equipe, o administrador precisa adicionar o conector primeiro. Veja a <a href="https://support.claude.com/en/articles/11175166-get-started-with-custom-connectors-using-remote-mcp" rel="noopener" target="_blank">ajuda oficial do Claude</a>.</p>
</section>

<section id="gemini">
<h2>Conectar o Gemini</h2>
<ol>
    <li>No computador, abra <a href="https://gemini.google.com" rel="noopener" target="_blank">gemini.google.com</a>. A conexão é feita pelo site, não pelo aplicativo.</li>
    <li>Deixe o histórico de atividade ligado.</li>
    <li>Abra <b>Configurações → Apps conectados</b> e, em apps personalizados, escolha adicionar um app.</li>
    <li>Cole o endereço <code>{{ $mcp }}</code>.</li>
    <li>Na tela do SocialHub, entre e clique em <b>Autorizar</b>.</li>
</ol>
<p class="muted">A opção pode não aparecer em todas as contas. Veja a <a href="https://support.google.com/gemini/answer/17209137" rel="noopener" target="_blank">ajuda oficial do Gemini</a>.</p>
</section>

<section id="muse">
<h2>Muse e outros agentes (com chave)</h2>
<p>Use este caminho para o Muse, n8n, Claude Code e outras ferramentas que pedem um token.</p>
<ol>
    <li>Abra <b>Desenvolvedores → API REST</b> e clique em <b>Criar chave</b>.</li>
    <li>Dê um nome, como “Muse”, marque os <b>workspaces</b> que ele vai acessar e só as permissões necessárias. Para preparar posts: as opções de “Ver” e a de criar publicações. <b>Não marque a de publicar</b> se quiser revisar antes.</li>
    <li>Copie a chave na hora e guarde. Ela começa com <code>shk_</code>.</li>
    <li>Entregue a chave pelo cofre ou campo seguro da ferramenta, <b>nunca no meio da conversa</b>.</li>
    <li>Informe o endereço <code>{{ $mcp }}</code>. Se a ferramenta pedir cabeçalho: <code>Authorization: Bearer SUA_CHAVE</code>.</li>
</ol>
{{ $print('criar-chave', 'Criando uma chave e escolhendo as permissões') }}
<p>Se uma chave vazar, exclua-a na mesma tela e crie outra.</p>

<h3 id="avisos">Deixar o Muse vigiar e avisar você</h3>
<p>Um agente que consegue agir sozinho de tempos em tempos, como o Muse, pode consultar o SocialHub e avisar você no WhatsApp quando algo precisar de atenção: publicação que falhou, post aguardando aprovação ou conta expirada.</p>
<ol>
    <li>Na chave do agente, marque <b>Ver workspaces</b>, <b>Ver publicações</b> e <b>Ver contas sociais</b>.</li>
    <li>Envie a ele o pedido abaixo.</li>
</ol>
<pre>Ative o monitoramento do SocialHub. Use a ferramenta get_pending_actions, ou
GET {{ rtrim((string) config('app.url'), '/') }}/api/v1/attention com o cabeçalho X-Workspace-Id.
Verifique a cada 30 minutos e me avise só quando houver algo novo: publicação que falhou,
post aguardando aprovação ou conta expirada. Apenas avise: não publique, não agende e não
tente de novo sem eu confirmar.</pre>
<p>O aviso não é instantâneo: chega na próxima verificação. Quem envia a mensagem é o seu agente, pelo canal dele; o SocialHub ainda não manda WhatsApp.</p>
<p class="muted">Se o seu agente não faz tarefas periódicas, pergunte quando quiser: “o que precisa de mim no SocialHub?”.</p>
</section>

<section id="mural">
<h2>Mural das IAs: recados para os assistentes</h2>
<p>Em <b>Mural das IAs</b> você deixa um recado para um assistente conectado, como “revise as legendas de segunda”. Um assistente também pode deixar recado para outro. A resposta aparece no próprio recado. Cada workspace tem o seu mural, e só aparecem nele os assistentes com acesso àquele workspace.</p>
<ul>
    <li>O assistente <b>não é avisado na hora</b>. Ele lê quando você pedir na conversa (“veja os meus recados no SocialHub”) ou numa tarefa agendada, se o aplicativo tiver essa função.</li>
    <li>Um recado não dá permissão nova: quem só cria rascunho continua sem publicar nem agendar.</li>
    <li>Só uma pessoa cancela um recado. Se você responder a um recado concluído, ele volta a ficar em aberto.</li>
</ul>

</section>

<section id="chave-ia">
<h2>Estúdio IA com a sua chave</h2>
<p>O <b>Estúdio IA</b> gera textos e imagens dentro do SocialHub usando a chave de IA da sua empresa. Em <b>Conteúdo → Estúdio IA</b>, escolha a IA na lista (Claude, GPT, Muse ou Gemini) e cole a chave dela. Todas geram textos; imagens, só o Muse.</p>
<ul>
    <li>O uso é cobrado <b>direto pelo fornecedor da chave</b>. A assinatura do aplicativo do Claude, do ChatGPT ou do Gemini não vale como chave.</li>
    <li>Só quem administra as integrações cadastra ou remove a chave. Depois de salva, ela não é mostrada de novo.</li>
    <li>Não quer pagar por uso? <a href="#ia">Conecte o seu assistente</a> e peça os textos na conversa.</li>
</ul>
</section>

<section id="equipe">
<h2>Equipe e permissões</h2>
<ol>
    <li>Abra <b>Configurações → Equipe</b> e clique em <b>Convidar pessoa</b>.</li>
    <li>Informe o e-mail e escolha a função. A pessoa recebe o convite por e-mail.</li>
</ol>
<p>Há funções como Proprietário, Administrador, Gestor de marketing, Social media, Editor, Analista, Aprovador e Cliente. Em <b>Configurações → Permissões</b> você vê o que cada uma pode fazer.</p>
{{ $print('equipe', 'Equipe da organização') }}
</section>

<section id="assinatura">
<h2>Planos e assinatura</h2>
<ul>
    <li>Em <b>Configurações → Assinatura</b> você vê o plano, o consumo e os planos disponíveis.</li>
    <li>A cobrança é por marca. O teste dura 14 dias e não vira cobrança sozinho.</li>
    <li>O pagamento é feito na página do Mercado Pago: mensal no cartão ou anual em pagamento único.</li>
    <li>Você pode cancelar quando quiser; o acesso continua até o fim do período pago. Há 7 dias para desistir com devolução total.</li>
</ul>
{{ $print('assinatura', 'Plano e consumo') }}
</section>

<section id="duvidas">
<h2>Problemas comuns</h2>
<details><summary>Um botão de ação está apagado</summary><p>Leia o aviso junto dele. Normalmente falta escolher uma conta, escrever o texto ou anexar a mídia, ou escolher uma data no futuro.</p></details>
<details><summary>O vídeo não apareceu no TikTok</summary><p>Ele chega como rascunho: abra o aplicativo do TikTok, veja as notificações e publique por lá.</p></details>
<details><summary>A descrição não foi para o TikTok</summary><p>O TikTok recebe só o vídeo no rascunho. Use <b>Copiar legenda</b>, na publicação, e cole no aplicativo.</p></details>
<details><summary>A conta aparece como expirada</summary><p>Conecte a mesma rede de novo em <b>Contas sociais</b>.</p></details>
<details><summary>O sistema diz que o kit proíbe uma palavra</summary><p>Ajuste o texto, ou revise as palavras a evitar no kit da marca.</p></details>
<details><summary>O assistente de IA diz que não tem permissão</summary><p>A conexão não tem aquele acesso. Conecte de novo marcando a opção, ou crie outra chave com o escopo necessário.</p></details>
<p>Não resolveu? Escreva para <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
</section>
</main>
</div>
</body>
</html>
