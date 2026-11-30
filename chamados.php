<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF03 — Listagem de chamados conforme o perfil (RS03 verificado no servidor):
// Funcionário → apenas os SEUS | Administrador → TODOS, com autor identificado.
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigeLogin(); // RS02

$eAdmin = (($_SESSION['perfil'] ?? '') === 'administrador');

if ($eAdmin) {
    $lista = db()->query(
        'SELECT t.`id`, t.`titulo`, t.`categoria`, t.`prioridade`, t.`status`, t.`created_at`, u.`nome` AS `autor`
           FROM `tickets` t
           INNER JOIN `users` u ON u.`id` = t.`user_id`
          ORDER BY t.`created_at` DESC, t.`id` DESC'
    )->fetchAll();
} else {
    // RS06 — o filtro de dono usa SEMPRE o id da sessão, nunca valor enviado
    $stmt = db()->prepare(
        'SELECT t.`id`, t.`titulo`, t.`categoria`, t.`prioridade`, t.`status`, t.`created_at`
           FROM `tickets` t
          WHERE t.`user_id` = ?
          ORDER BY t.`created_at` DESC, t.`id` DESC'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $lista = $stmt->fetchAll();
}

$titulo = 'Chamados';
require __DIR__ . '/includes/cabecalho.php';
?>
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h4 mb-0"><?= $eAdmin ? 'Todos os chamados' : 'Meus chamados' ?></h1>
<?php if (!$eAdmin): ?>
    <a class="btn btn-success btn-sm" href="chamado_novo.php">Novo chamado</a>
<?php endif; ?>
  </div>

<?php if (!$lista): ?>
  <div class="alert alert-secondary">Nenhum chamado encontrado.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-striped table-hover bg-white shadow-sm align-middle">
      <thead class="table-dark">
        <tr>
          <th>Chamado</th>
<?php if ($eAdmin): ?>
          <th>Autor</th>
<?php endif; ?>
          <th>Categoria</th>
          <th>Prioridade</th>
          <th>Status</th>
          <th>Aberto em</th>
          <th class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
<?php foreach ($lista as $c): ?>
<?php
    $pendente = $c['status'] === 'pendente';
    $podeEditar = !$eAdmin && $pendente; // regra de interface — o servidor revalida
?>
        <tr>
          <td><a href="chamado_detalhe.php?id=<?= (int) $c['id'] ?>"><?= e($c['titulo']) ?></a></td>
<?php if ($eAdmin): ?>
          <td><?= e($c['autor']) ?></td>
<?php endif; ?>
          <td><?= rotuloCategoria($c['categoria']) ?></td>
          <td><span class="badge <?= classePrioridade($c['prioridade']) ?>"><?= rotuloPrioridade($c['prioridade']) ?></span></td>
          <td><span class="badge <?= classeStatus($c['status']) ?>"><?= rotuloStatus($c['status']) ?></span></td>
          <td class="small"><?= formatarData($c['created_at']) ?></td>
          <td class="text-end">
            <a class="btn btn-outline-primary btn-sm" href="chamado_detalhe.php?id=<?= (int) $c['id'] ?>">Ver</a>
<?php if ($podeEditar): ?>
            <a class="btn btn-outline-secondary btn-sm" href="chamado_editar.php?id=<?= (int) $c['id'] ?>">Editar</a>
<?php endif; ?>
            <form action="chamado_excluir.php" method="post" class="d-inline">
              <?= csrfCampo() ?>
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm"
                      onclick="return confirm('Excluir o chamado &quot;<?= e(addslashes($c['titulo'])) ?>&quot;?')">Excluir</button>
            </form>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/rodape.php';
