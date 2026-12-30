# Contrato 19 — Vídeo real no topo da landing page

Só front. Nenhuma mudança na API. Complementa o contrato 18.

## Objetivo

Trocar a ilustração do topo (e a legenda "Ilustração") pela gravação real do sistema, sem as bordas borradas do arquivo.

## Arquivo

`frontend/20636a9f-6775-4f79-a75f-0f669937618f.mp4` (MP4, 1920×1080, 19,8 s, 2,4 MB).

Mova para `frontend/src/assets/demo.mp4` e importe no componente, para o Vite gerar o endereço.

**Não faça commit do vídeo.** A gravação mostra dados reais e o repositório é público; o dono ainda vai confirmar se ela pode ser publicada.

## Recorte (tirar as bordas)

A tela útil ocupa só o centro do quadro: começa em x=567, y=36 e mede 786×1008. Recorte com CSS, sem alterar o arquivo:

```css
.hero-video { position: relative; aspect-ratio: 786 / 1008; overflow: hidden; }
.hero-video video { position: absolute; width: 244.3%; max-width: none; height: auto; left: -72.14%; top: -3.57%; }
```

Confira em vários momentos do vídeo que não sobra faixa borrada. Se sobrar, aumente o recorte em 1 ou 2 pixels.

## Comportamento

- `autoplay muted loop playsInline`, sem controles e sem áudio.
- Com `prefers-reduced-motion: reduce`, não toque sozinho: mostre o primeiro quadro e os controles.
- O vídeo não pode atrasar o título e o botão: use `preload="metadata"`.
- Descrição para leitor de tela: "Demonstração do SocialHub AI: painel, calendário, publicações, marcas, contas e biblioteca de mídia."

## Visual

- Sem moldura grossa nem faixa em volta: cantos arredondados (16px) e sombra suave sobre o fundo escuro.
- Computador: ao lado do texto, com altura máxima de cerca de 620px.
- Celular: abaixo do botão principal, na largura da tela, sem rolagem lateral.

## Aceite

- [ ] Nenhuma borda borrada visível, no computador e no celular.
- [ ] Toca sozinho, em repetição, sem som.
- [ ] `npm run build` passa.

## Correção junto: termos e privacidade

Os textos válidos são as páginas do servidor em `/termos` e `/privacidade`. Dentro do app, a rota do React ainda mostra "Documento em elaboração".

- Troque os `<Link to="/termos">` e `<Link to="/privacidade">` (landing, `auth.tsx`, `team.tsx`) por `<a href>`, para o navegador carregar a página do servidor. Mantenha `target="_blank"` nos formulários de cadastro e convite, para não perder o que foi digitado; no rodapé da landing, abra na mesma guia.
- Remova o componente `LegalPage`, as duas rotas em `app.tsx` e os textos `t.legal` que ficarem sem uso.
- Aceite: clicar no rodapé da landing mostra o documento completo.
