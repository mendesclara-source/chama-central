<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF03 — Detalhe do chamado.
// RS06 (IDOR) — funcionário só enxerga os PRÓPRIOS chamados; a checagem usa o
// user_id da sessão e acontece NO SERVIDOR (trocar o id na URL não adianta).
// RS03 — somente o administrador vê o formulário de status/resposta.
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigeLogin(); // RS02

$id = 0;
if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $id = (int) $_GET['id'];
}
if ($id <= 0) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

$eAdmin = (($_SESSION['perfil'] ?? '') === 'administrador');

$consulta = db()->prepare(
    'SELECT t.`id`, t.`user_id`, t.`titulo`, t.`descricao`, t.`categoria`, t.`prioridade`,
            t.`status`, t.`resposta`, t.`created_at`, t.`updated_at`, u.`nome` AS `autor`
       FROM `tickets` t
       INNER JOIN `users` u ON u.`id` = t.`user_id`
      WHERE t.`id` = ?
      LIMIT 1'
);
$consulta->execute([$id]);
$chamado = $consulta->fetch();

if ($chamado === false) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

// RS06 — checagem de propriedade: funcionário não acessa chamado alheio
if (!$eAdmin && (int) $chamado['user_id'] !== (int) $_SESSION['user_id']) {
    respostaErro(
        403,
        'Acesso negado',
        'Este chamado pertence a outro usuário. A verificação de propriedade (IDOR) foi feita no servidor — alterar o ID na URL não contorna a regra.'
    );
}

$eDono = (int) $chamado['user_id'] === (int) $_SESSION['user_id'];
$pendente = $chamado['status'] === 'pendente';
$proxima = proximaEtapa($chamado['status']);

$titulo = 'Chamado #' . $chamado['id'];
require __DIR__ . '/includes/cabecalho.php';
?>
  <nav class="mb-3 small">
    <a href="chamados.php">&larr; Voltar para a lista</a>
  </nav>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
        <h1 class="h4 mb-0"><?= e($chamado['titulo']) ?></h1>
        <div class="d-flex gap-2 flex-wrap">
          <span class="badge <?= classePrioridade($chamado['prioridade']) ?>"><?= rotuloPrioridade($chamado['prioridade']) ?></span>
          <span class="badge <?= classeStatus($chamado['status']) ?>"><?= rotuloStatus($chamado['status']) ?></span>
        </div>
      </div>

      <p class="text-muted small mb-3">
        Chamado #<?= (int) $chamado['id'] ?>
        · Categoria: <strong><?= rotuloCategoria($chamado['categoria']) ?></strong>
        · Autor: <strong><?= e($chamado['autor']) ?></strong>
        · Aberto em <?= formatarData($chamado['created_at']) ?>
        · Última atualização: <?= formatarData($chamado['updated_at']) ?>
      </p>

      <h2 class="h6 text-uppercase text-muted">Descrição do problema</h2>
      <div class="mb-0"><?= nl2br(e($chamado['descricao'])) ?></div>
    </div>
  </div>

<?php if (trim((string) $chamado['resposta']) !== ''): ?>
  <div class="card shadow-sm border-info mb-4">
    <div class="card-body">
      <h2 class="h6 text-uppercase text-muted">Resposta do administrador</h2>
      <div class="mb-0"><?= nl2br(e($chamado['resposta'])) ?></div>
    </div>
  </div>
<?php endif; ?>

<?php if ($eAdmin): ?>
  <!-- RS03 — somente o administrador recebe este formulário (e o servidor revalida) -->
  <div class="card shadow-sm border-primary mb-4">
    <div class="card-body">
      <h2 class="h5">Ações do administrador</h2>
      <form action="chamado_acoes.php" method="post" class="mb-0">
        <?= csrfCampo() ?>
        <input type="hidden" name="id" value="<?= (int) $chamado['id'] ?>">

        <div class="mb-3">
          <label for="novo_status" class="form-label">Status (fluxo: Pendente → Em atendimento → Resolvido)</label>
          <select class="form-select" id="novo_status" name="novo_status">
            <option value="">Manter status atual (<?= rotuloStatus($chamado['status']) ?>)</option>
<?php if ($proxima !== null): ?>
            <option value="<?= $proxima ?>">Avançar para: <?= rotuloStatus($proxima) ?></option>
<?php endif; ?>
          </select>
          <div class="form-text">O servidor só aceita a próxima etapa do fluxo (RF04).</div>
        </div>

        <div class="mb-3">
          <label for="resposta" class="form-label">Resposta do administrador</label>
          <textarea class="form-control" id="resposta" name="resposta" rows="3"
                    maxlength="2000"><?= e((string) $chamado['resposta']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Salvar alterações</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="d-flex gap-2 flex-wrap mb-4">
<?php if ($eDono && $pendente): ?>
    <a class="btn btn-outline-secondary" href="chamado_editar.php?id=<?= (int) $chamado['id'] ?>">Editar chamado</a>
    <form action="chamado_excluir.php" method="post" class="d-inline">
      <?= csrfCampo() ?>
      <input type="hidden" name="id" value="<?= (int) $chamado['id'] ?>">
      <button type="submit" class="btn btn-outline-danger"
              onclick="return confirm('Excluir este chamado?')">Excluir chamado</button>
    </form>
<?php elseif ($eDono): ?>
    <span class="badge bg-secondary align-self-center">Somente consulta — status: <?= rotuloStatus($chamado['status']) ?> (RF04)</span>
<?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/rodape.php';
