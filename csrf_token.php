<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RS07 — Emite o token CSRF para os formulários ESTÁTICOS (index/cadastro.html).
// Como os HTMLs não são gerados pelo PHP, o JavaScript dessas páginas busca o
// token aqui (mesma origem) e preenche o campo oculto antes de enviar o POST.
// O servidor passa a EXIGIR o token em login.php e cadastrar.php.
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';

// Camada complementar: só atende requisições da própria origem
// (respostas cross-origin não são lidas pelo navegador por não haver CORS)
if (!origemPermitida()) {
    respostaErro(403, 'Origem inválida', 'Requisição bloqueada por segurança.');
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['token' => csrfToken()], JSON_UNESCAPED_SLASHES);
