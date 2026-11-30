<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RF04 — Edição de chamado: APENAS o dono e APENAS se estiver PENDENTE.
// Regra verificada NO SERVIDOR na leitura E na gravação (RS06 + RF04).
// O status e a resposta NUNCA são alterados aqui — só o administrador (RF04).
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

$categorias  = ['hardware', 'software', 'rede', 'outros'];
$prioridades = ['baixa', 'media', 'alta'];

$consulta = db()->prepare(
    'SELECT `id`, `user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`
       FROM `tickets` WHERE `id` = ? LIMIT 1'
);
$consulta->execute([$id]);
$chamado = $consulta->fetch();

if ($chamado === false) {
    redirecionar('chamados.php?aviso=erro_nao_encontrado');
}

// RS06 — só o dono pode editar (admin não edita conteúdo — ver mapa do PLANEJAMENTO)
if ((int) $chamado['user_id'] !== (int) $_SESSION['user_id']) {
    respostaErro(
        403,
        'Acesso negado',
        'Este chamado não pertence a você. A verificação de propriedade (IDOR) foi feita no servidor.'
    );
}

// RF04 — apenas chamados PENDENTES podem ser editados
if ($chamado['status'] !== 'pendente') {
    respostaErro(
        403,
        'Operação não permitida',
        'Apenas chamados com status Pendente podem ser editados. Este chamado está como "'
        . rotuloStatus($chamado['status']) . '".'
    );
}

$valores = [
    'titulo'     => (string) $chamado['titulo'],
    'descricao'  => (string) $chamado['descricao'],
    'categoria'  => (string) $chamado['categoria'],
    'prioridade' => (string) $chamado['prioridade'],
];
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    exigeCsrf(); // RS07

    $valores['titulo']     = post('titulo');
    $valores['descricao']  = trim((string) ($_POST['descricao'] ?? ''));
    $valores['categoria']  = post('categoria');
    $valores['prioridade'] = post('prioridade');

    // RS09 — validação no servidor
    if ($valores['titulo'] === '' || mb_strlen($valores['titulo']) > 150) {
        $erros[] = 'Informe um título com até 150 caracteres.';
    }
    if ($valores['descricao'] === '' || mb_strlen($valores['descricao']) > 2000) {
        $erros[] = 'Informe uma descrição com até 2000 caracteres.';
    }
    if (!in_array($valores['categoria'], $categorias, true)) {
        $erros[] = 'Categoria inválida.';
    }
    if (!in_array($valores['prioridade'], $prioridades, true)) {
        $erros[] = 'Prioridade inválida.';
    }

    if (!$erros) {
        // A cláusula WHERE repete dono + pendente: se o chamado mudar de estado
        // nesse meio-tempo, a atualização não afeta nenhuma linha (RS06/RF04)
        $atualiza = db()->prepare(
            'UPDATE `tickets`
                SET `titulo` = :titulo, `descricao` = :descricao,
                    `categoria` = :categoria, `prioridade` = :prioridade
              WHERE `id` = :id AND `user_id` = :user_id AND `status` = \'pendente\''
        );
        $atualiza->execute([
            ':titulo'     => $valores['titulo'],
            ':descricao'  => $valores['descricao'],
            ':categoria'  => $valores['categoria'],
            ':prioridade' => $valores['prioridade'],
            ':id'         => $id,
            ':user_id'    => (int) $_SESSION['user_id'],
        ]);

        if ($atualiza->rowCount() === 1) {
            redirecionar('chamados.php?aviso=ok_editado');
        }
        respostaErro(403, 'Operação não permitida', 'O chamado deixou de ser seu ou saiu do status Pendente durante a edição.');
    }
}

$titulo = 'Editar chamado #' . $id;
require __DIR__ . '/includes/cabecalho.php';
?>
  <nav class="mb-3 small">
    <a href="chamado_detalhe.php?id=<?= $id ?>">&larr; Voltar para o chamado</a>
  </nav>

  <h1 class="h4 mb-3">Editar chamado #<?= $id ?></h1>

<?php foreach ($erros as $erro): ?>
  <div class="alert alert-danger mb-2"><?= e($erro) ?></div>
<?php endforeach; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form action="chamado_editar.php?id=<?= $id ?>" method="post">
        <?= csrfCampo() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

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

        <div class="alert alert-secondary small">
          O status e a resposta do administrador não podem ser alterados aqui (RF04).
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary">Salvar alterações</button>
          <a class="btn btn-outline-secondary" href="chamados.php">Cancelar</a>
        </div>
      </form>
    </div>
  </div>

<?php require __DIR__ . '/includes/rodape.php';
