<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF03/RF04 — Abertura de chamado (somente funcionário — ver mapa em
// PLANEJAMENTO.md; o admin não abre chamados).
// O chamado NASCE sempre 'pendente' (valor fixado no servidor).
// RS04 prepared · RS07 CSRF · RS09 validação · RS06 user_id vem da sessão
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigePerfil('funcionario'); // RS03 — quem abre chamado é o funcionário (admin → 403)

$categorias  = ['hardware', 'software', 'rede', 'outros'];
$prioridades = ['baixa', 'media', 'alta'];

$valores = [
    'titulo'     => '',
    'descricao'  => '',
    'categoria'  => 'hardware',
    'prioridade' => 'media',
];
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    exigeCsrf(); // RS07 — 403 sem token válido

    $valores['titulo']     = post('titulo');
    $valores['descricao']  = trim((string) ($_POST['descricao'] ?? ''));
    $valores['categoria']  = post('categoria');
    $valores['prioridade'] = post('prioridade');

    // RS09 — validação obrigatória no servidor (allow-lists para enums)
    if ($valores['titulo'] === '' || mb_strlen($valores['titulo']) > 150) {
        $erros[] = 'Informe um título com até 150 caracteres.';
    }
    if ($valores['descricao'] === '' || mb_strlen($valores['descricao']) > 2000) {
        $erros[] = 'Informe uma descrição do problema com até 2000 caracteres.';
    }
    if (!in_array($valores['categoria'], $categorias, true)) {
        $erros[] = 'Categoria inválida.';
    }
    if (!in_array($valores['prioridade'], $prioridades, true)) {
        $erros[] = 'Prioridade inválida.';
    }

    if (!$erros) {
        // RS06 — o autor é SEMPRE o usuário da sessão (nunca vem do formulário)
        // RF04 — status fixo 'pendente' no SQL, definido no servidor
        $insert = db()->prepare(
            "INSERT INTO `tickets` (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`)
             VALUES (?, ?, ?, ?, ?, 'pendente')"
        );
        $insert->execute([
            (int) $_SESSION['user_id'],
            $valores['titulo'],
            $valores['descricao'],
            $valores['categoria'],
            $valores['prioridade'],
        ]);
        redirecionar('chamados.php?aviso=ok_novo');
    }
}

$titulo = 'Novo chamado';
require __DIR__ . '/includes/cabecalho.php';
?>
  <h1 class="h4 mb-3">Abrir novo chamado</h1>

<?php foreach ($erros as $erro): ?>
  <div class="alert alert-danger mb-2"><?= e($erro) ?></div>
<?php endforeach; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form action="chamado_novo.php" method="post">
        <?= csrfCampo() ?>

        <div class="mb-3">
          <label for="titulo" class="form-label">Título</label>
          <input type="text" class="form-control" id="titulo" name="titulo"
                 maxlength="150" required value="<?= e($valores['titulo']) ?>">
        </div>

        <div class="mb-3">
          <label for="descricao" class="form-label">Descrição do problema</label>
          <textarea class="form-control" id="descricao" name="descricao" rows="5"
                    maxlength="2000" required><?= e($valores['descricao']) ?></textarea>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="categoria" class="form-label">Categoria</label>
            <select class="form-select" id="categoria" name="categoria" required>
<?php foreach ($categorias as $op): ?>
              <option value="<?= $op ?>" <?= $valores['categoria'] === $op ? 'selected' : '' ?>><?= rotuloCategoria($op) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label for="prioridade" class="form-label">Prioridade</label>
            <select class="form-select" id="prioridade" name="prioridade" required>
<?php foreach ($prioridades as $op): ?>
              <option value="<?= $op ?>" <?= $valores['prioridade'] === $op ? 'selected' : '' ?>><?= rotuloPrioridade($op) ?></option>
<?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-success">Abrir chamado</button>
          <a class="btn btn-outline-secondary" href="chamados.php">Cancelar</a>
        </div>
      </form>
    </div>
  </div>

  <p class="text-muted small mt-3">Novos chamados nascem com status <strong>Pendente</strong> e só o administrador altera o status (RF04).</p>

<?php require __DIR__ . '/includes/rodape.php';
