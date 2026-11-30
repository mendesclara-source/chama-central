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

// ----------------------------------------------------------------------------
// Helpers de apresentação dos valores do banco (RF03, RF04, RF05)
// ----------------------------------------------------------------------------

// Rótulo em português para os status (valores do ENUM do banco)
function rotuloStatus(string $status): string
{
    return match ($status) {
        'pendente'      => 'Pendente',
        'em_atendimento' => 'Em atendimento',
        'resolvido'     => 'Resolvido',
        default         => ucfirst(str_replace('_', ' ', $status)),
    };
}

// Classe Bootstrap do badge de status
function classeStatus(string $status): string
{
    return match ($status) {
        'pendente'      => 'bg-warning text-dark',
        'em_atendimento' => 'bg-primary',
        'resolvido'     => 'bg-success',
        default         => 'bg-secondary',
    };
}

// Rótulo em português para as prioridades
function rotuloPrioridade(string $prioridade): string
{
    return match ($prioridade) {
        'baixa'  => 'Baixa',
        'media'  => 'Média',
        'alta'   => 'Alta',
        default  => ucfirst($prioridade),
    };
}

// Classe Bootstrap do badge de prioridade
function classePrioridade(string $prioridade): string
{
    return match ($prioridade) {
        'baixa' => 'bg-success',
        'media' => 'bg-warning text-dark',
        'alta'  => 'bg-danger',
        default => 'bg-secondary',
    };
}

// Rótulo em português para as categorias
function rotuloCategoria(string $categoria): string
{
    return match ($categoria) {
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede'     => 'Rede',
        'outros'   => 'Outros',
        default    => ucfirst($categoria),
    };
}

// RF04 — fluxo obrigatório: Pendente → Em atendimento → Resolvido
// Devolve a PRÓXIMA etapa permitida (null quando já está em Resolvido)
function proximaEtapa(string $atual): ?string
{
    return match ($atual) {
        'pendente'       => 'em_atendimento',
        'em_atendimento' => 'resolvido',
        default          => null,
    };
}

// Mensagens de aviso por CÓDIGO FIXO (o valor da URL nunca é impresso — anti-XSS)
function mensagemFlash(): ?array
{
    $codigo = (string) ($_GET['aviso'] ?? '');
    $mapa = [
        'ok_novo'             => ['success', 'Chamado aberto com sucesso — ele nasceu com status Pendente.'],
        'ok_editado'          => ['success', 'Chamado atualizado com sucesso.'],
        'ok_excluido'         => ['success', 'Chamado excluído.'],
        'ok_acao'             => ['success', 'Chamado atualizado pelo administrador.'],
        'erro_nao_encontrado' => ['warning', 'Chamado não encontrado.'],
    ];
    return $mapa[$codigo] ?? null;
}

// Data do banco no padrão brasileiro
function formatarData(string $data): string
{
    $ts = strtotime($data);
    return $ts !== false ? date('d/m/Y \à\s H:i', $ts) : $data;
}
