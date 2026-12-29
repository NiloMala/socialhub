# O que só você pode fazer

Deixe para o fim. Nada aqui trava o desenvolvimento.

## Testar de verdade
- [ ] Bluesky: criar conta de teste, gerar senha de app e rodar `php artisan social:check-bluesky` (digite a senha no terminal, não no chat).
- [ ] IA: criar chave da API da Anthropic e colocar `ANTHROPIC_API_KEY` no `.env`. O modelo usado exige retenção de dados de 30 dias na conta.
- [ ] MCP: criar uma chave no painel e conectar um cliente MCP.

## Decidir
- [ ] Preço e limites de cada plano (painel de administração).
- [ ] Gateway de pagamento.
- [ ] Próxima rede social. Se for Instagram/Facebook, criar o aplicativo na Meta cedo, porque a análise demora.

## Providenciar
- [ ] Muse dos clientes: cada um conecta o próprio em **Integrações** (token). Não é preciso chave do Muse no servidor.
- [ ] Login com Google: criar o cliente OAuth no Google Cloud (retorno `https://socialhub.teatende.online/auth/google/callback`) e pôr `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` no `.env` da VPS; depois `php artisan optimize`.
- [ ] Redes: criar o aplicativo na Meta (Facebook e Instagram).
- [ ] Termos de uso e política de privacidade (texto jurídico). Ao publicar, definir `TERMS_VERSION` no `.env`. **O cadastro já está aberto.**
- [ ] Armazenamento S3 (hoje usa o disco da VPS).

## Produção: https://socialhub.teatende.online (publicado em 2026-12-29)
- [x] Banco, `.env`, fila, cron, SSL, DNS do e-mail.
- [ ] Cadastrar-se no site e pedir o `admin:grant` para o seu e-mail.
- [ ] Guardar no backup o `.env` da VPS (tem a `APP_KEY`) e `/root/socialhub-credenciais.txt`.
- [ ] Ativar o backup do banco `socialhub` e de `storage/app`.
- [ ] Repositório `NiloMala/socialhub` está público: tornar privado, se não for intencional.

## Política de privacidade (publicada em /privacidade)

- [ ] Ler e, se possível, pedir revisão jurídica.
- [ ] Preencher `LEGAL_NAME` (razão social) e `LEGAL_DOCUMENT` (CNPJ) no `.env` da VPS e rodar `php artisan optimize`.
- [ ] Acompanhar a caixa contato@socialhub.teatende.online (pedidos de titulares, prazo de 15 dias).
- [ ] Termos de uso publicados em /termos: confirmar idade mínima (18), limite de responsabilidade (valor pago em 12 meses) e foro.
- [ ] Configurar backup; ao configurar, incluir na política o prazo de retenção dos backups.
