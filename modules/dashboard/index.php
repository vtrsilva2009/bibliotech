
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirLogin();

$perfil = $_SESSION['tipo'];
$usuarioId = $_SESSION['usuario_id'];

// Quantidade de livros
$stmt = $pdo->prepare('SELECT COUNT(*) FROM livros');
$stmt->execute();
$livros = $stmt->fetchColumn();

// Quantidade de usuários conforme o perfil
if ($perfil === 'admin') {

    // Administrador visualiza todos os usuários
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios');

} elseif ($perfil === 'professor') {

    // Professor visualiza somente os alunos
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM usuarios WHERE tipo = 'aluno'"
    );

} else {

    $stmt = null;
}

if ($stmt !== null) {
    $stmt->execute();
    $usuarios = $stmt->fetchColumn();
} else {
    $usuarios = null;
}

// Quantidade de empréstimos ativos
if ($perfil === 'aluno') {

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM emprestimos
         WHERE status = 'ativo'
         AND usuario_id = :usuario_id"
    );

    $stmt->execute([
        'usuario_id' => $usuarioId
    ]);

} else {

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM emprestimos
         WHERE status = 'ativo'"
    );

    $stmt->execute();
}

$emprestimos = $stmt->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>
        Olá, <?= htmlspecialchars($_SESSION['nome']) ?>!
    </h1>

    <p>
        Perfil:
        <strong><?= htmlspecialchars($perfil) ?></strong>
    </p>

    <section class="grid">

        <div class="card">
            <h2>📚 Livros</h2>
            <strong><?= (int)$livros ?></strong>
        </div>

        <?php if ($usuarios !== null): ?>

            <div class="card">
                <h2>👥 Usuários</h2>
                <strong><?= (int)$usuarios ?></strong>
            </div>

        <?php endif; ?>

        <div class="card">
            <h2>📋 Empréstimos ativos</h2>
            <strong><?= (int)$emprestimos ?></strong>
        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
