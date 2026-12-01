
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirLogin();

$perfil = $_SESSION['tipo'] ?? '';

$livros = $pdo->query('SELECT COUNT(*) FROM livros')->fetchColumn();

$usuarios = 0;
$emprestimos = 0;

if ($perfil === 'admin') {

    // Administrador visualiza todos os usuários
    $usuarios = $pdo->query(
        'SELECT COUNT(*) FROM usuarios'
    )->fetchColumn();

    // Administrador visualiza todos os empréstimos ativos
    $emprestimos = $pdo->query(
        "SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'"
    )->fetchColumn();

} elseif ($perfil === 'professor') {

    // Professor visualiza somente alunos
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM usuarios WHERE tipo = 'aluno'"
    );
    $usuarios = $stmt->fetchColumn();

    // Professor visualiza empréstimos ativos
    $emprestimos = $pdo->query(
        "SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'"
    )->fetchColumn();

} elseif ($perfil === 'aluno') {

    // Aluno visualiza somente seus próprios empréstimos
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM emprestimos
         WHERE usuario_id = :usuario_id
         AND status = 'ativo'"
    );

    $stmt->execute([
        ':usuario_id' => $_SESSION['usuario_id']
    ]);

    $emprestimos = $stmt->fetchColumn();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — BiblioTech</title>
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
            <strong><?= $livros ?></strong>
        </div>

        <?php if ($perfil === 'admin' || $perfil === 'professor'): ?>

            <div class="card">
                <h2>
                    👥 <?= $perfil === 'admin' ? 'Usuários' : 'Alunos' ?>
                </h2>
                <strong><?= $usuarios ?></strong>
            </div>

        <?php endif; ?>

        <div class="card">
            <h2>
                📋 <?= $perfil === 'aluno'
                    ? 'Meus empréstimos ativos'
                    : 'Empréstimos ativos' ?>
            </h2>
            <strong><?= $emprestimos ?></strong>
        </div>

    </section>

    <div class="card">

        <h2>Próximas tarefas</h2>

        <?php if ($perfil === 'admin'): ?>

            <ul>
                <li>Gerenciar usuários.</li>
                <li>Gerenciar livros.</li>
                <li>Registrar empréstimos.</li>
                <li>Registrar devoluções.</li>
                <li>Verificar permissões dos usuários.</li>
            </ul>

        <?php elseif ($perfil === 'professor'): ?>

            <ul>
                <li>Visualizar alunos.</li>
                <li>Cadastrar e editar alunos.</li>
                <li>Gerenciar livros.</li>
                <li>Registrar empréstimos.</li>
                <li>Registrar devoluções.</li>
            </ul>

        <?php elseif ($perfil === 'aluno'): ?>

            <ul>
                <li>Consultar livros disponíveis.</li>
                <li>Consultar meus empréstimos.</li>
            </ul>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
