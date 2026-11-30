<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RS07 — Tokens CSRF em toda operação POST que altera dados
// ----------------------------------------------------------------------------

// Gera (uma vez por sessão) e devolve o token
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Campo oculto para os formulários renderizados pelo PHP
function csrfCampo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Compara com hash_equals() (comparação em tempo constante)
function csrfValido(): bool
{
    $enviado = (string) ($_POST['csrf_token'] ?? '');
    $esperado = (string) ($_SESSION['csrf_token'] ?? '');
    return $enviado !== '' && $esperado !== '' && hash_equals($esperado, $enviado);
}

// Protege uma ação: exige POST + token válido (403 caso contrário)
function exigeCsrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrfValido()) {
        respostaErro(
            403,
            'Operação bloqueada',
            'Requisição sem token CSRF válido. A operação não foi executada.'
        );
    }
}
