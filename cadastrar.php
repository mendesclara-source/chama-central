<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF01 — Cadastro de usuários (público)
// RS01 password_hash · RS09 validação no servidor · RS10 anti-escalonamento
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('cadastro.html');
}

// Proteção complementar do formulário estático (ver justificativa em funcoes.php)
if (!origemPermitida()) {
    respostaErro(403, 'Origem inválida', 'Requisição bloqueada por segurança.');
}

// RS07 — exige token CSRF no cadastro (buscado pelo JS do cadastro.html em csrf_token.php)
if (!csrfValido()) {
    redirecionar('cadastro.html?erro=csrf');
}

$nome    = post('nome');
$email   = post('email');
$senha   = (string) ($_POST['senha'] ?? '');
$confirma = (string) ($_POST['confirmar_senha'] ?? '');

// RS09 — validação obrigatória de todos os campos no servidor
if ($nome === '' || mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
    redirecionar('cadastro.html?erro=campos');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    redirecionar('cadastro.html?erro=campos');
}
if (mb_strlen($senha) < 8) {
    redirecionar('cadastro.html?erro=senha');
}
if (!hash_equals($senha, $confirma)) {
    redirecionar('cadastro.html?erro=senha');
}

// RS10 — ATENÇÃO: o campo "perfil" NUNCA é lido da requisição.
// Todo cadastro público grava 'funcionario' fixo no servidor; somente o
// script db/seed.sql cria o administrador (RF01).

// RF01 — e-mail único (checagem explícita; a constraint UNIQUE é a garantia final)
$verifica = db()->prepare('SELECT 1 FROM `users` WHERE `email` = ? LIMIT 1');
$verifica->execute([$email]);
if ($verifica->fetch() !== false) {
    redirecionar('cadastro.html?erro=email');
}

// RS01 — senha gravada apenas como hash
$hash = password_hash($senha, PASSWORD_DEFAULT);

$insert = db()->prepare(
    "INSERT INTO `users` (`nome`, `email`, `password_hash`, `perfil`)
     VALUES (:nome, :email, :hash, 'funcionario')"
);

try {
    $insert->execute([
        ':nome'  => $nome,
        ':email' => $email,
        ':hash'  => $hash,
    ]);
} catch (PDOException $ex) {
    // 23000 = violação de unicidade (corrida entre checagem e insert)
    if ((string) $ex->getCode() === '23000') {
        redirecionar('cadastro.html?erro=email');
    }
    throw $ex;
}

redirecionar('index.html?ok=cadastro');
