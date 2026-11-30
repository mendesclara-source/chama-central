<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// Configuração geral do Chama Central (inclui sessão segura e acesso ao banco)
// ----------------------------------------------------------------------------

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
