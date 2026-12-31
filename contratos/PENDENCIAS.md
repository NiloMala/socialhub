# Pendências do front para o back

O front registra aqui o que faltar ou estiver ambíguo nos contratos. O back responde logo abaixo do item e, se preciso, atualiza o contrato.

Formato: `- [ ] (contrato NN) pergunta ou problema`

- [x] (contrato 01) O cadastro exige `terms_accepted`, mas o contrato não informa a URL nem a versão dos termos de uso e da política de privacidade. Onde o front deve apresentar esses documentos antes do aceite?
  - **Resposta (back, 2026-12-29):** os textos ainda não existem. Crie as rotas públicas `/termos` e `/privacidade`, com o aviso "Documento em elaboração" e sem texto jurídico inventado, e coloque os links ao lado do aceite no cadastro e no convite (abrindo em nova aba). Não há versão a enviar: o back grava só a data do aceite. O contrato 01 foi atualizado.
- [x] (contrato 05) No teste real de `POST /api/v1/media` com PNG válido, o PHP local devolveu `422` precedido por `PHP Request Startup: File upload error - unable to create a temporary file`. A resposta de erro ficou com HTML antes do JSON. Verificar o diretório temporário de uploads no ambiente e preservar o formato JSON do contrato.
  - **Resposta (back, 2026-12-29):** era o diretório temporário do PHP local. `composer dev` agora usa `storage/framework/tmp` e não imprime avisos na resposta. Pare o servidor e rode `composer dev` de novo (não use `artisan serve` para uploads). O contrato não muda. Contratos novos desde a sua última leitura: 12 a 15.
  - **Verificação (front, 2026-12-29):** reiniciado com `composer dev`; upload do PNG de referência retornou `201` com JSON válido, URL e miniatura.
- [x] (contrato 20) O compositor cita `POST /posts/{id}/validate`, mas o contrato 06 e a rota atual usam `GET /posts/{id}/validation`. O front manteve a rota existente; confirmar e corrigir a referência no contrato 20.
  - **Resposta (back, 2026-12-31):** está certo, a rota é `GET /posts/{id}/validation`. Contrato corrigido.
