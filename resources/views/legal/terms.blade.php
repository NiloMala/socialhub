@extends('legal.layout')
@section('title', 'Termos de Uso')
@section('content')
<h1>Termos de Uso</h1>
<small>Versão de 29 de dezembro de 2026.</small>

<p>Estes termos regem o uso do SocialHub AI, disponível em socialhub.teatende.online e operado por {{ $name }}@if($document), CNPJ {{ $document }}@endif. Ao criar uma conta ou usar o serviço, você concorda com eles e declara ter lido a <a href="/privacidade">Política de Privacidade</a>.</p>

<h2>1. O serviço</h2>
<p>O SocialHub AI permite organizar marcas, criar, agendar e publicar conteúdo em redes sociais, acompanhar resultados, automatizar tarefas e conectar agentes e sistemas por API. Recursos marcados como "em breve" não fazem parte do serviço, e a disponibilidade de cada função depende do que cada rede social permite.</p>

<h2>2. Sua conta</h2>
<ul>
<li>Você precisa ter 18 anos ou mais e informar dados verdadeiros.</li>
<li>Se usar o serviço por uma empresa, declara ter poderes para representá-la.</li>
<li>Guarde sua senha, chaves de API e tokens. O que for feito com eles é de sua responsabilidade. Se suspeitar de acesso indevido, revogue-os e nos avise.</li>
<li>Quem administra a organização responde pelos membros que convidar e pelas permissões que conceder.</li>
</ul>

<h2>3. Redes sociais conectadas</h2>
<p>Conecte apenas contas que sejam suas ou que você tenha autorização para administrar. Você também precisa cumprir os termos de cada rede. Elas podem mudar regras, limitar, suspender ou encerrar o acesso, o que pode afetar o serviço sem que tenhamos controle sobre isso.</p>

<p>Ao conectar um canal do YouTube, você também concorda com os <a href="https://www.youtube.com/t/terms">Termos de Serviço do YouTube</a>.</p>

<h2>4. Seu conteúdo</h2>
<p>O conteúdo continua sendo seu. Você nos autoriza a armazená-lo, processá-lo e enviá-lo às redes apenas para prestar o serviço. Você declara ter os direitos sobre textos, imagens, vídeos, marcas e músicas que usar, além das autorizações das pessoas que aparecem neles.</p>

<h2>5. Publicação automática, agentes e inteligência artificial</h2>
<ul>
<li>Publicações agendadas, automações e agentes conectados por token, como o Muse, podem agir sem uma nova confirmação. <strong>Se você permitir que um agente publique sozinho, o conteúdo pode ir ao ar sem revisão humana.</strong> Essa permissão é escolhida na criação do token, que pode ser revogado a qualquer momento.</li>
<li>Conteúdo gerado por inteligência artificial pode conter erros, informações falsas ou semelhanças com obras de terceiros. Revise antes de publicar.</li>
<li>Você é responsável pelo que for publicado em suas contas, inclusive por automações e agentes que autorizar.</li>
<li>Serviços de terceiros que você conectar têm termos e cobranças próprios.</li>
</ul>

<h2>6. Uso proibido</h2>
<p>Não é permitido usar o serviço para:</p>
<ul>
<li>enviar spam, publicar em massa de forma abusiva, criar contas falsas ou gerar engajamento artificial;</li>
<li>publicar conteúdo ilegal, discriminatório, de ódio, violento, sexual envolvendo menores, difamatório ou que viole direitos de terceiros;</li>
<li>enganar pessoas, se passar por outra pessoa ou empresa, aplicar golpes ou espalhar desinformação;</li>
<li>fazer propaganda sem identificação quando a lei ou a rede exigir;</li>
<li>contornar limites do serviço ou das redes, acessar dados de outras organizações, distribuir código malicioso ou testar a segurança sem autorização por escrito.</li>
</ul>

<h2>7. Planos e pagamento</h2>
<p>Os planos podem ter limites de uso. Hoje o sistema não faz cobranças. Antes de qualquer cobrança, informaremos preço, forma de pagamento e condições, e só cobraremos com a sua concordância. Nas contratações pela internet, o consumidor pode desistir em 7 dias, conforme o Código de Defesa do Consumidor.</p>

<h2>8. Disponibilidade</h2>
<p>Trabalhamos para manter o serviço funcionando, mas ele pode passar por manutenções, falhas ou indisponibilidade de fornecedores, e uma publicação pode atrasar ou não ser concluída. Acompanhe o status das publicações importantes e mantenha cópia dos seus arquivos originais.</p>

<h2>9. Responsabilidade</h2>
<p>Na medida permitida pela lei, não respondemos por decisões das redes sociais, por falhas de serviços de terceiros, pelo conteúdo que você ou seus agentes publicarem, nem por lucros cessantes ou danos indiretos. Nossa responsabilidade total fica limitada ao valor que você tiver pago pelo serviço nos 12 meses anteriores ao fato. Nada nestes termos exclui direitos que a lei garante ao consumidor ou responsabilidades que não podem ser afastadas.</p>

<h2>10. Suspensão e encerramento</h2>
<p>Você pode parar de usar e excluir a conta ou a organização a qualquer momento, como explicado na <a href="/privacidade#exclusao">Política de Privacidade</a>. Podemos suspender ou encerrar contas que violem estes termos ou a lei, ou que coloquem o serviço ou outras pessoas em risco, avisando sempre que possível. O que já foi publicado nas redes continua lá.</p>

<h2>11. Propriedade do serviço</h2>
<p>O software, a interface e a marca SocialHub AI pertencem ao operador. Você recebe o direito de usar o serviço, sem exclusividade e sem poder revendê-lo ou copiá-lo sem autorização. As marcas das redes sociais pertencem aos respectivos donos.</p>

<h2>12. Alterações</h2>
<p>Podemos atualizar estes termos. A nova versão aparece nesta página com a data, e mudanças relevantes serão avisadas antes de valer. Se não concordar, você pode encerrar sua conta.</p>

<h2>13. Lei e foro</h2>
<p>Aplicam-se as leis do Brasil. Fica eleito o foro do domicílio do usuário para resolver questões sobre estes termos. Contato: <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
@endsection
