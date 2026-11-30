<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// Funções utilitárias — escape anti-XSS, redirecionamento e validação de origem
// ----------------------------------------------------------------------------

// RS05 — escape de conteúdo na saída HTML: usar SEMPRE ao imprimir dados
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Redireciona e interrompe a execução
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Lê um campo do POST já aparado (trim)
function post(string $chave): string
{
    return trim((string) ($_POST[$chave] ?? ''));
}

// ----------------------------------------------------------------------------
// RS07 (complementar) — validação de origem em formulários SERVIDOS ESTATICAMENTE.
// O index.html/cadastro.html são arquivos estáticos (decisão do aluno) e não
// conseguem emitir token por sessão; por isso essas duas operações públicas são
// protegidas verificando Origin/Referer (navegador sempre envia Origin em POST
// cross-site). Requisições sem Origin/Referer não vêm de navegador — e não há
// risco de CSRF nelas. TODA operação autenticada usa token CSRF (csrf.php).
// ----------------------------------------------------------------------------
function origemPermitida(): bool
{
    $origem = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origem === '') {
        $origem = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    }
    if ($origem === '') {
        return true; // requisição sem navegador (curl/CLI) — CSRF não se aplica
    }
    $partes = parse_url($origem);
    if ($partes === false || empty($partes['host'])) {
        return false;
    }
    $esquema = $partes['scheme'] ?? 'http';
    $porta = $partes['port'] ?? ($esquema === 'https' ? 443 : 80);
    $origemNormalizada = strtolower($partes['host']) . ':' . $porta;

    $atual = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (!preg_match('/:\d+$/', $atual)) {
        $atual .= ':80';
    }
    return $origemNormalizada === $atual;
}

// Página de erro padrão (conteúdo fixo — nada vindo da requisição é impresso)
function respostaErro(int $codigo, string $titulo, string $mensagem): void
{
    http_response_code($codigo);
    $tituloE = e($titulo);
    $mensagemE = e($mensagem);
    echo <<<HTML
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$tituloE} — Chama Central</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:640px">
  <div class="card shadow-sm border-danger">
    <div class="card-body p-4 text-center">
      <h1 class="h4 text-danger">{$tituloE}</h1>
      <p class="mb-4">{$mensagemE}</p>
      <a class="btn btn-outline-secondary btn-sm" href="index.html">Voltar ao início</a>
    </div>
  </div>
</main>
</body>
</html>
HTML;
    exit;
}
