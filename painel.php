<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// Painel de acompanhamento (RF05) — página privada
// RS02 validação de sessão · RS03 perfil · RS05 escape na saída
// Na Etapa 4 este painel recebe os indicadores dinâmicos do banco.
// ----------------------------------------------------------------------------

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

exigeLogin(); // RS02 — sem sessão autenticada não há acesso

$nome = $_SESSION['nome'] ?? '';
$perfil = $_SESSION['perfil'] ?? '';
$eAdmin = $perfil === 'administrador';
$rotuloPerfil = $eAdmin ? 'Administrador' : 'Funcionário';
$classeBadge = $eAdmin ? 'bg-danger' : 'bg-primary';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Painel — Chama Central</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/estilo.css">
</head>
<body class="bg-light">

<header class="navbar navbar-expand navbar-dark bg-dark px-3">
  <span class="navbar-brand mb-0 h1 fs-5 brand">Chama Central <small class="fw-normal text-white-50">| MarTech</small></span>
  <form action="logout.php" method="post" class="d-flex align-items-center gap-2">
    <?= csrfCampo() ?>
    <span class="text-white-50 small d-none d-sm-inline"><?= e($nome) ?></span>
    <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
  </form>
</header>

<main class="container py-4">
  <h1 class="h4 mb-3">Bem-vindo(a), <?= e($nome) ?>!</h1>
  <p class="mb-4">
    Perfil: <span class="badge <?= $classeBadge ?>"><?= $rotuloPerfil ?></span>
    <span class="text-muted small ms-2">Sessão iniciada com ID regenerado (RS08)</span>
  </p>

  <div class="alert alert-info">
    Os indicadores do painel (pendentes, em atendimento, resolvidos) serão
    carregados do banco na próxima etapa — <strong>Funcionalidade e CRUD</strong>.
  </div>
</main>

<footer class="text-center text-muted small py-4 rodape">
  MarTech · Atividade Final — Desenvolvimento Full Stack 2026-2
</footer>

</body>
</html>
