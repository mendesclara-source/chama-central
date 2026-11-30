<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF02 — Autenticação: valida credenciais, estabelece sessão e redireciona
// RS01 password_verify · RS04 prepared statement · RS08 regenera ID da sessão
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('index.html'); // login só por POST
}

// Proteção complementar do formulário estático (ver justificativa em funcoes.php)
if (!origemPermitida()) {
    respostaErro(403, 'Origem inválida', 'Requisição bloqueada por segurança.');
}

// RS07 — exige token CSRF no login (buscado pelo JS do index.html em csrf_token.php)
if (!csrfValido()) {
    redirecionar('index.html?erro=csrf');
}

$email = post('email');
$senha = (string) ($_POST['senha'] ?? '');

// RS09 — validação obrigatória no servidor
if ($email === '' || $senha === '') {
    redirecionar('index.html?erro=campos');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirecionar('index.html?erro=credenciais');
}

// RS04 — prepared statement (a consulta nunca é montada com concatenação)
$consulta = db()->prepare(
    'SELECT `id`, `nome`, `password_hash`, `perfil` FROM `users` WHERE `email` = ? LIMIT 1'
);
$consulta->execute([$email]);
$usuario = $consulta->fetch();

// Hash fantasma: quando o e-mail não existe, ainda assim executamos um
// password_verify() — o tempo de resposta fica igual, evitando descobrir
// quais e-mails estão cadastrados (enumeração de usuários).
$hashFantasma = '$2y$10$K7DrOs30ZJHN1YyBg/LzdOUIXpesEcHGj78VEgA1CG2VaJB/.yHgq';
$hashVerificado = is_array($usuario) ? $usuario['password_hash'] : $hashFantasma;
$senhaConfere = password_verify($senha, $hashVerificado);

if (!is_array($usuario) || !$senhaConfere) {
    // Mesma mensagem nos dois casos: não revela se o e-mail existe
    redirecionar('index.html?erro=credenciais');
}

// RS08 — regenera o ID da sessão logo após autenticar (previne fixação de sessão)
session_regenerate_id(true);

$_SESSION['user_id'] = (int) $usuario['id'];
$_SESSION['nome']    = $usuario['nome'];
$_SESSION['perfil']  = $usuario['perfil'];

// RF02 — redireciona para a área do usuário; o painel trata cada perfil
// (o administrador enxerga todos os chamados; o funcionário, apenas os seus)
redirecionar('painel.php');
