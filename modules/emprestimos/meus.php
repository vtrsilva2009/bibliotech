
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['aluno']);

// Identificar o aluno conectado
$usuarioId = $_SESSION['usuario_id'];

// Buscar somente os empréstimos do aluno
$stmt = $pdo->prepare(
    'SELECT
        e.id,
        l.titulo,
        e.data_retirada,
        e.data_devolucao_prevista,
        e.data_devolucao_real,
        e.status
     FROM emprestimos e
     INNER JOIN livros l ON l.id = e.livro_id
     WHERE e.usuario_id = :usuario_id
     ORDER BY e.data_retirada DESC'
);

$stmt->execute([
    'usuario_id' => $usuarioId
]);

$emprestimos = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meus empréstimos - BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<main class="container">

    <h1>Meus empréstimos</h1>

    <div class="card">

        <?php if (count($emprestimos) > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>Livro</th>
                        <th>Data de retirada</th>
                        <th>Data prevista</th>
                        <th>Data de devolução</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($emprestimos as $emprestimo): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($emprestimo['titulo']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($emprestimo['data_retirada']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($emprestimo['data_devolucao_prevista']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $emprestimo['data_devolucao_real'] ?? 'Ainda não devolvido'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($emprestimo['status']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <p>Você ainda não possui empréstimos registrados.</p>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
