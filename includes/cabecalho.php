<?php
// ----------------------------------------------------------------------------
// Cabeçalho compartilhado das páginas privadas.
// Requer includes/config.php já carregado (sessão, e(), csrfCampo()).
// Uso: defina $titulo antes de incluir este arquivo.
// ----------------------------------------------------------------------------
$tituloPagina = $titulo ?? 'Painel';
$perfilAtual = (string) ($_SESSION['perfil'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina) ?> — Chama Central</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/estilo.css">
</head>
<body class="bg-light">

<header class="navbar navbar-expand navbar-dark bg-dark px-3 flex-wrap">
  <a class="navbar-brand mb-0 h1 fs-5 brand text-white text-decoration-none" href="painel.php">Chama Central <small class="fw-normal text-white-50">| MarTech</small></a>
  <nav class="d-flex align-items-center flex-wrap gap-2 ms-auto">
    <a class="btn btn-sm btn-outline-light" href="painel.php">Painel</a>
    <a class="btn btn-sm btn-outline-light" href="chamados.php">Chamados</a>
<?php if ($perfilAtual === 'funcionario'): ?>
    <!-- Ocultar este botão para o admin é apenas interface: o servidor
         (chamado_novo.php) também barra quem não é funcionário. -->
    <a class="btn btn-sm btn-success" href="chamado_novo.php">Novo chamado</a>
<?php endif; ?>
    <span class="text-white-50 small d-none d-md-inline"><?= e($_SESSION['nome'] ?? '') ?></span>
    <form action="logout.php" method="post" class="m-0">
      <?= csrfCampo() ?>
      <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
    </form>
  </nav>
</header>

<main class="container py-4">
<?php if ($flash = mensagemFlash()): ?>
  <div class="alert alert-<?= e($flash[0]) ?> alert-dismissible fade show" role="alert">
    <?= e($flash[1]) ?>
    <button type="button" class="btn-close" aria-label="Fechar" onclick="this.parentElement.remove()"></button>
  </div>
<?php endif; ?>
