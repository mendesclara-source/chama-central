<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// Configuração geral do Chama Central (inclui sessão segura e acesso ao banco)
// ----------------------------------------------------------------------------

// Auditoria (F2) — nunca exibir detalhes internos (SQL, caminhos, stack trace)
// no browser: exceções vão para o log do Apache e o usuário vê página genérica.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(static function (Throwable $erro): void {
    error_log('[Chama Central] ' . $erro->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Erro interno — Chama Central</title>'
       . '<link rel="stylesheet" href="css/bootstrap.min.css"></head>'
       . '<body class="bg-light"><main class="container py-5 text-center">'
       . '<h1 class="h4 mb-3">Erro interno</h1>'
       . '<p class="text-muted mb-4">Ocorreu um problema inesperado. Tente novamente em instantes.</p>'
       . '<a class="btn btn-primary" href="index.html">Voltar ao início</a>'
       . '</main></body></html>';
    exit;
});

// RS08 — segurança da sessão: configura ANTES de session_start()
ini_set('session.use_strict_mode', '1');   // recusa IDs de sessão não gerados pelo servidor
ini_set('session.use_only_cookies', '1');  // nunca expõe o ID na URL
ini_set('session.use_trans_sid', '0');
session_set_cookie_params([
    'lifetime' => 0,        // cookie dura só enquanto a sessão existir
    'path'     => '/',
    'httponly' => true,     // JavaScript não lê o cookie (mitiga roubo via XSS)
    'samesite' => 'Lax',    // mitigação de CSRF no envio cross-site
    'secure'   => false,    // ambiente local http://localhost (em HTTPS, trocar para true)
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Auditoria (F5) — headers de segurança em toda resposta PHP
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');   // proibe MIME-sniffing
    header('X-Frame-Options: DENY');             // proibe embedding em iframe
    header('Referrer-Policy: same-origin');      // não envia referrer para fora
}

// RS04 — credenciais do ambiente local XAMPP (padrão de demonstração, sem credencial real)
const DB_DSN  = 'mysql:host=localhost;dbname=chama_central;charset=utf8mb4';
const DB_USER = 'root';
const DB_PASS = '';

// Conexão PDO sob demanda, com prepared statements REAIS (sem emulação)
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // RS04: consultas compiladas pelo servidor MySQL
        ]);
    }
    return $pdo;
}

require_once __DIR__ . '/funcoes.php';
require_once __DIR__ . '/csrf.php';
