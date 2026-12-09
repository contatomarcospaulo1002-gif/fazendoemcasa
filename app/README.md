# App 28 Dias em Casa — V1

Web app (PWA) do programa 28 Dias em Casa, em `app/` — rota ao vivo
`https://fazendoemcasa.com/app/`. Substitui o 404 do link cadastrado no
Order Bump "Acesso ao App 28 Dias em Casa" (R$ 14,90) da Cakto.

## O que tem

- **Acesso só com o e-mail da compra** (`login.php`, sem senha). O e-mail tem
  de estar em `app_users` com `active=1` — liberado pelo webhook da Cakto
  ou pelo seed da migração. Não há registo público.
- **Painel** (`index.php`): progresso 0/20, seletor de nível (Iniciante /
  Intermediário / Avançado) e Semanas 1–4 com os 20 treinos do guia.
- **Treino** (`treino.php`): exercícios com demonstração visual e passo a
  passo, cronômetro regressivo (ativo + descanso, com bip sonoro) e botão
  para marcar o treino como concluído.
- **Biblioteca** (`biblioteca.php`): os 4 exercícios base, aquecimento,
  volta à calma e escala de esforço 0–10 — tudo igual ao guia.
- **PWA**: `manifest.json`, ícones 192/512 e service worker simples (só
  ficheiros estáticos em cache; páginas PHP e API passam sempre pela rede).
- **Webhook** (`webhook-cakto.php`): liberta o e-mail só com compra aprovada
  + Order Bump do app. Ver "Webhook da Cakto" abaixo.

## Colocar no ar (depois do merge)

1. **Correr a migração no servidor** (cria `app_users`, `app_progress` e
   `app_webhook_log`, e ativa o e-mail de teste do dono):
   ```
   php admin/cms/bin/migrate.php
   ```
   Confere com `php admin/cms/bin/migrate.php --status`.
2. **Segredo do webhook**: copia `app/config.example.php` para
   `app/config.local.php` (não vai para o Git) e cola o `secret` do webhook
   da Cakto. Sem ele, o webhook valida só os campos do payload e NÃO
   verifica a assinatura — configure antes de cadastrar o webhook.
3. **Cadastrar o webhook na Cakto**: Integrações > Webhooks > Criar Webhook,
   URL `https://fazendoemcasa.com/app/webhook-cakto.php`, evento
   "Compra aprovada" (`purchase_approved`). Opcional: marcar também
   `refund` e `chargeback` (o webhook desativa o e-mail nesses casos).
4. **Imagens**: as 4 ilustrações dos exercícios (`app/img/*.webp`) e os
   ícones (`app/icons/*.png`) são binários e vão por upload no GitHub, na
   mesma branch, antes do merge — ver o PR.
5. **Testar**: entrar com o e-mail de teste, abrir um treino, usar o
   cronômetro e marcar um treino como concluído. O fluxo do comprador
   (e-mail → área de membros da Cakto) é o mesmo dos PDFs.

## Webhook da Cakto

- Assinatura HMAC-SHA256 (`X-Cakto-Signature: v1=...`) sobre o corpo
  byte a byte, com o `secret` do webhook; aceita também o campo `secret`
  do corpo. Janela anti-replay de 5 minutos no `X-Cakto-Timestamp`.
- Só ativa com `event=purchase_approved`, `data.status=paid` e o pedido
  sendo o Order Bump do app (nome do produto "Acesso ao App 28 Dias em
  Casa", ou ID configurado, ou oferta de bump R$ 14,90 BRL).
- Idempotente por `data.id` (id do pedido). Cada chamada fica em
  `app_webhook_log` (evento, pedido, e-mail, produto, resultado) — nunca
  o payload completo nem segredos.
- Respostas: 200 processado/ignorado, 400 corpo inválido, 401 assinatura
  inválida, 500 base indisponível (reenviar o evento no painel da Cakto).

## Limitações conhecidas (V1)

- **Autenticação só por e-mail, sem senha**: quem souber o e-mail de um
  comprador entra. Uma V2 pode trocar por link/código de uso único.
- O nível fica só na sessão do navegador (não é guardado na base).
- O service worker guarda só ficheiros estáticos; sem rede, as páginas
  PHP não abrem (o app precisa de ligação para verificar o acesso).
- A duração "±X min" de cada treino é uma estimativa (repetição ≈ 4 s);
  o guia promete 20–30 min por sessão e o valor real depende do ritmo.
