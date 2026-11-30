
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se o usuário está logado
function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../../login.php');
        exit;
    }
}

// Verificar se o perfil possui autorização
function exigirPerfil(array $perfis): void
{
    exigirLogin();

    if (!in_array($_SESSION['tipo'] ?? '', $perfis, true)) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}

// Somente administrador
function exigirAdmin(): void
{
    exigirPerfil(['admin']);
}

// Administrador e professor
function exigirAdminOuProfessor(): void
{
    exigirPerfil(['admin', 'professor']);
}

// Somente aluno
function exigirAluno(): void
{
    exigirPerfil(['aluno']);
}

// Verificar se pode cadastrar determinado tipo de usuário
function exigirCadastroUsuario(string $tipo): void
{
    exigirLogin();

    if ($_SESSION['tipo'] === 'admin') {
        return;
    }

    if (
        $_SESSION['tipo'] === 'professor' &&
        $tipo === 'aluno'
    ) {
        return;
    }

    header('Location: ../../acesso_negado.php');
    exit;
}

// Verificar se pode editar determinado usuário
function exigirEdicaoUsuario(string $tipoUsuario): void
{
    exigirLogin();

    if ($_SESSION['tipo'] === 'admin') {
        return;
    }

    if (
        $_SESSION['tipo'] === 'professor' &&
        $tipoUsuario === 'aluno'
    ) {
        return;
    }

    header('Location: ../../acesso_negado.php');
    exit;
}
