# 21 — Vídeo em formato de celular na landing

Status: **Liberado**

## Pedido

Na landing, trocar o vídeo atual do topo (formato largo, com recorte em CSS) por uma **tela de celular** exibindo o sistema. O vídeo já vem gravado em formato de celular.

## Material (já no repositório)

- `frontend/src/assets/demo-celular.mp4` — 780×1688 (tela de 390×844 em 2x), cerca de 22 s, 1,6 MB. Roteiro: painel, calendário, nova publicação, o kit da marca barrando um telefone errado, correção, agendamento e contas.
- `frontend/src/assets/telas/painel.jpg` — usar como `poster`, para não aparecer retângulo preto antes de o vídeo carregar.
- `frontend/src/assets/telas/{calendario,publicacoes,contas}.jpg` — prints de celular, opcionais para outras seções.

Todos os dados são fictícios.

## Como deve ficar

- Moldura de celular feita em CSS (cantos arredondados, borda escura, sombra). Sem imagem de aparelho de terceiros e sem marca de fabricante.
- A tela mostra o vídeo inteiro, na proporção 390:844. **Sem recorte** e sem escalar de forma que o texto borre.
- Manter o comportamento atual: `muted`, `loop`, `playsInline`, `autoPlay`; com redução de movimento, sem reprodução automática e com controles.
- Manter um texto alternativo (`aria-label`) que descreva o que o vídeo mostra.
- Desktop: celular ao lado do título, inteiro dentro da primeira tela em 1366×768 e 1440×900.
- Celular (390 px): o aparelho abaixo do título e do botão, sem rolagem lateral.
- Remover o vídeo antigo `demo.mp4` e o CSS de recorte que ficar sem uso.

## Também: centralizar a seção de ferramentas

Na seção "Ferramentas para uma operação completa", hoje alinhada à esquerda: centralizar o título, o subtítulo e o conteúdo dos seis cartões (ícone, nome e descrição). Manter a grade e o efeito ao passar o mouse. Conferir no computador e no celular.

## Fora do escopo

Textos, preços e listas de redes da landing. Não mexer no menu lateral.

## Entrega

`npm run build` sem erros. Sem deploy, commit ou push. Avisar quando terminar, para o back conferir no navegador e publicar.
