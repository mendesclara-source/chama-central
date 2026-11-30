<?php
declare(strict_types=1);

// ----------------------------------------------------------------------------
// RS02 e RS03 — Proteção das páginas privadas e autorização por perfil
// Toda verificação acontece no BACK-END. Ocultar botões na interface NÃO é
// segurança (aviso expresso do enunciado, seção 4).
// ----------------------------------------------------------------------------

// RS02 — exige sessão autenticada; sem sessão, volta para o login
function exigeLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        redirecionar('index.html?erro=acesso');
    }
}

// RS03 — autorização baseada no perfil; perfil errado = 403 no servidor
function exigePerfil(string $perfilDesejado): void
{
    exigeLogin();
    if (($_SESSION['perfil'] ?? '') !== $perfilDesejado) {
        respostaErro(
            403,
            'Acesso negado',
            'Seu perfil não permite acessar este recurso. A permissão foi verificada no servidor.'
        );
    }
}
