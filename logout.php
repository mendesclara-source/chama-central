<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF02 — Logout: encerra a sessão de forma definitiva (RS08)
// Exige POST + token CSRF (um GET não encerra a sessão — evita logout forçado)
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('index.html'); // sem ação em GET
}

if (!csrfValido()) {
    respostaErro(
        403,
        'Operação bloqueada',
        'Token CSRF ausente ou inválido. O logout não foi executado.'
    );
}

// RS08 — invalidação completa da sessão
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

redirecionar('index.html?ok=logout');
