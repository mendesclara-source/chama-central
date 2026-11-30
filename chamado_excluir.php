<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF04 — Exclusão de chamado (somente POST + CSRF):
// Funcionário → apenas o PRÓPRIO chamado e apenas se PENDENTE.
// Administrador → qualquer chamado.
// Tudo verificado NO SERVIDOR (RS06, RS03, RS07).
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// GET não executa nada (evita exclusão por link/CSRF via URL)
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('chamados.php');
}

exigeLogin(); // RS02 — sem sessão: volta para o login
exigeCsrf();  // RS07 — sem token: 403

$id = 0;
if (isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $id = (int) $_POST['id'];
}
if ($id <= 0) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

$consulta = db()->prepare('SELECT `id`, `user_id`, `status`, `titulo` FROM `tickets` WHERE `id` = ? LIMIT 1');
$consulta->execute([$id]);
$chamado = $consulta->fetch();

if ($chamado === false) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

$eAdmin = (($_SESSION['perfil'] ?? '') === 'administrador');

if (!$eAdmin) {
    // RS06 — só exclui o que é seu
    if ((int) $chamado['user_id'] !== (int) $_SESSION['user_id']) {
        respostaErro(
            403,
            'Acesso negado',
            'Este chamado não pertence a você. A verificação de propriedade (IDOR) foi feita no servidor.'
        );
    }
    // RF04 — funcionário exclui apenas chamados PENDENTES
    if ($chamado['status'] !== 'pendente') {
        respostaErro(
            403,
            'Operação não permitida',
            'Apenas chamados com status Pendente podem ser excluídos. Este está como "'
            . rotuloStatus($chamado['status']) . '".'
        );
    }
}

// Admin exclui qualquer um; funcionário apenas o próprio (cláusula extra de segurança)
if ($eAdmin) {
    $exclui = db()->prepare('DELETE FROM `tickets` WHERE `id` = ?');
    $exclui->execute([$id]);
} else {
    $exclui = db()->prepare('DELETE FROM `tickets` WHERE `id` = ? AND `user_id` = ? AND `status` = \'pendente\'');
    $exclui->execute([$id, (int) $_SESSION['user_id']]);
}

if ($exclui->rowCount() !== 1) {
    respostaErro(403, 'Operação não permitida', 'A exclusão não foi concluída — o chamado não atende mais aos critérios permitidos.');
}

redirecionar('chamados.php?aviso=ok_excluido');
