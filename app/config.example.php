<?php
/**
 * Copia para config.local.php e preenche. config.local.php não vai para o Git.
 *
 * Segredo do webhook da Cakto: Integrações > Webhooks > o webhook do app
 * (URL https://fazendoemcasa.com/app/webhook-cakto.php). A Cakto gera o
 * segredo automaticamente ao criar o webhook. Também pode vir da variável
 * de ambiente CAKTO_WEBHOOK_SECRET (tem prioridade sobre este arquivo).
 *
 * Sem o segredo, o webhook valida só os campos do payload (evento,
 * pagamento aprovado, bump presente, e-mail válido) e NÃO verifica a
 * assinatura — configure o segredo antes de cadastrar o webhook na Cakto.
 */
return [
    // Segredo do webhook da Cakto (HMAC + campo `secret` do corpo).
    'cakto_webhook_secret' => '',

    // ID do produto "Acesso ao App 28 Dias em Casa" na Cakto (opcional).
    // Se preenchido, o webhook aceita o bump também por este ID.
    // O ID está no painel da Cakto, no produto do Order Bump (R$ 14,90).
    'cakto_app_product_id' => '',
];
