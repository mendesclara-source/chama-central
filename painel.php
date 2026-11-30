<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF05 — Painel de acompanhamento: indicadores calculados DINAMICAMENTE a
// partir do banco, respeitando as permissões do perfil autenticado.
// Funcionário: apenas os SEUS chamados | Administrador: TODOS.
// RS02 (sessão) · RS03 (perfil) · RS05 (escape na saída)
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigeLogin(); // RS02

$perfil = (string) ($_SESSION['perfil'] ?? '');
$eAdmin = $perfil === 'administrador';

// --- Contagens por status (GROUP BY dinâmico) ---
$contagens = ['pendente' => 0, 'em_atendimento' => 0, 'resolvido' => 0];
if ($eAdmin) {
    $stmt = db()->query('SELECT `status`, COUNT(*) AS `qtd` FROM `tickets` GROUP BY `status`');
} else {
    $stmt = db()->prepare('SELECT `status`, COUNT(*) AS `qtd` FROM `tickets` WHERE `user_id` = ? GROUP BY `status`');
    $stmt->execute([(int) $_SESSION['user_id']]);
}
foreach ($stmt->fetchAll() as $linha) {
    if (array_key_exists($linha['status'], $contagens)) {
        $contagens[$linha['status']] = (int) $linha['qtd'];
    }
}

// --- Últimos chamados para a tabela do painel ---
if ($eAdmin) {
    $recentes = db()->query(
        'SELECT t.`id`, t.`titulo`, t.`prioridade`, t.`status`, u.`nome` AS `autor`
           FROM `tickets` t
           INNER JOIN `users` u ON u.`id` = t.`user_id`
          ORDER BY t.`created_at` DESC, t.`id` DESC
          LIMIT 5'
    )->fetchAll();
} else {
    $stmt = db()->prepare(
        'SELECT t.`id`, t.`titulo`, t.`prioridade`, t.`status`
           FROM `tickets` t
          WHERE t.`user_id` = ?
          ORDER BY t.`created_at` DESC, t.`id` DESC
          LIMIT 5'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $recentes = $stmt->fetchAll();
}

$titulo = 'Painel';
require __DIR__ . '/includes/cabecalho.php';
?>
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h4 mb-0">Bem-vindo(a), <?= e($_SESSION['nome'] ?? '') ?>!</h1>
    <span class="badge <?= $eAdmin ? 'bg-danger' : 'bg-primary' ?>"><?= $eAdmin ? 'Administrador' : 'Funcionário' ?></span>
  </div>

  <p class="text-muted">
    Indicadores em tempo real do banco <strong>chama_central</strong> —
    visão de <strong><?= $eAdmin ? 'todos os chamados da empresa' : 'somente os seus chamados' ?></strong>.
  </p>

  <!-- Cards com os indicadores (RF05) -->
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
      <div class="card shadow-sm border-warning">
        <div class="card-body">
          <p class="mb-0 text-muted small text-uppercase">Pendentes</p>
          <p class="fs-2 fw-bold mb-0"><span class="indicador" data-rotulo="pendentes"><?= $contagens['pendente'] ?></span></p>
          <span class="badge bg-warning text-dark">Pendente</span>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card shadow-sm border-primary">
        <div class="card-body">
          <p class="mb-0 text-muted small text-uppercase">Em atendimento</p>
          <p class="fs-2 fw-bold mb-0"><span class="indicador" data-rotulo="em_atendimento"><?= $contagens['em_atendimento'] ?></span></p>
          <span class="badge bg-primary">Em atendimento</span>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card shadow-sm border-success">
        <div class="card-body">
          <p class="mb-0 text-muted small text-uppercase">Resolvidos</p>
          <p class="fs-2 fw-bold mb-0"><span class="indicador" data-rotulo="resolvidos"><?= $contagens['resolvido'] ?></span></p>
          <span class="badge bg-success">Resolvido</span>
        </div>
      </div>
    </div>
  </div>

  <h2 class="h5 mb-3">Últimos chamados</h2>
<?php if (!$recentes): ?>
  <div class="alert alert-secondary">Nenhum chamado registrado até o momento.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-striped table-hover bg-white shadow-sm">
      <thead class="table-dark">
        <tr>
          <th>Chamado</th>
<?php if ($eAdmin): ?>
          <th>Autor</th>
<?php endif; ?>
          <th>Prioridade</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
<?php foreach ($recentes as $c): ?>
        <tr>
          <td><a href="chamado_detalhe.php?id=<?= (int) $c['id'] ?>"><?= e($c['titulo']) ?></a></td>
<?php if ($eAdmin): ?>
          <td><?= e($c['autor']) ?></td>
<?php endif; ?>
          <td><span class="badge <?= classePrioridade($c['prioridade']) ?>"><?= rotuloPrioridade($c['prioridade']) ?></span></td>
          <td><span class="badge <?= classeStatus($c['status']) ?>"><?= rotuloStatus($c['status']) ?></span></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if (!$eAdmin): ?>
  <a class="btn btn-success" href="chamado_novo.php">Abrir novo chamado</a>
<?php else: ?>
  <a class="btn btn-outline-primary" href="chamados.php">Ver todos os chamados</a>
<?php endif; ?>

<?php require __DIR__ . '/includes/rodape.php';
