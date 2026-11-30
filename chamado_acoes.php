<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF04 — Ações do administrador: alterar status e registrar resposta.
// RS03 — SOMENTE administrador (perfil verificado no servidor).
// RS07 — token CSRF obrigatório.
// RF04 — o fluxo Pendente → Em atendimento → Resolvido é imposto no servidor:
//        só a PRÓXIMA etapa é aceita (não pula nem volta).
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// GET não executa nada
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('chamados.php');
}

exigeLogin();               // RS02
exigeCsrf();                // RS07 — 403 sem token
exigePerfil('administrador'); // RS03 — funcionário recebe 403 AQUI

$id = 0;
if (isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $id = (int) $_POST['id'];
}
if ($id <= 0) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

$consulta = db()->prepare('SELECT `id`, `status` FROM `tickets` WHERE `id` = ? LIMIT 1');
$consulta->execute([$id]);
$chamado = $consulta->fetch();

if ($chamado === false) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

$novoStatus = (string) ($_POST['novo_status'] ?? '');
$respostaEnviada = array_key_exists('resposta', $_POST);
$resposta = trim((string) ($_POST['resposta'] ?? ''));

// RS09 — limites no servidor
if (mb_strlen($resposta) > 2000) {
    respostaErro(400, 'Dados inválidos', 'A resposta pode ter no máximo 2000 caracteres.');
}

// RF04 — validação do fluxo de status
if ($novoStatus !== '') {
    $permitido = proximaEtapa($chamado['status']);
    if ($permitido === null || $novoStatus !== $permitido) {
        respostaErro(
            403,
            'Fluxo de status inválido',
            'O fluxo obrigatório é Pendente → Em atendimento → Resolvido. Status atual: "'
            . rotuloStatus($chamado['status']) . '"; próxima etapa permitida: "'
            . ($permitido !== null ? rotuloStatus($permitido) : 'nenhuma (já resolvido)')
            . '". A operação não foi executada.'
        );
    }
}

// Precisa mudar o status OU enviar conteúdo de resposta
if ($novoStatus === '' && $resposta === '') {
    respostaErro(400, 'Nada a alterar', 'Envie uma resposta e/ou escolha a próxima etapa do status.');
}

// Monta o UPDATE dinamicamente (prepared statement em qualquer caso — RS04)
$campos = [];
$params = [':id' => $id];
if ($novoStatus !== '') {
    $campos[] = '`status` = :status';
    $params[':status'] = $novoStatus;
}
if ($respostaEnviada) {
    $campos[] = '`resposta` = :resposta';
    $params[':resposta'] = $resposta;
}

$sql = 'UPDATE `tickets` SET ' . implode(', ', $campos) . ' WHERE `id` = :id';
$atualiza = db()->prepare($sql);
$atualiza->execute($params);

redirecionar('chamado_detalhe.php?id=' . $id . '&aviso=ok_acao');
