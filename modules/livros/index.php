
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor', 'aluno']);

// Buscar livros cadastrados
$stmt = $pdo->prepare(
    'SELECT * FROM livros ORDER BY titulo ASC'
);

$stmt->execute();

$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

$perfil = $_SESSION['tipo'] ?? '';
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lista de livros</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Livros cadastrados</h1>

        <?php if ($perfil === 'admin' || $perfil === 'professor'): ?>
            <p>
                <a href="form.php">Cadastrar novo livro</a>
            </p>
        <?php endif; ?>

        <?php if (count($livros) > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Ano de publicação</th>
                        <th>Quantidade total</th>
                        <th>Quantidade disponível</th>

                        <?php if ($perfil === 'admin' || $perfil === 'professor'): ?>
                            <th>Ações</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($livros as $livro): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($livro['autor'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string)($livro['ano_publicacao'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string)$livro['quantidade_total'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string)$livro['quantidade_disponivel'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <?php if ($perfil === 'admin' || $perfil === 'professor'): ?>
                                <td>
                                    <a href="form.php?id=<?= (int)$livro['id'] ?>">
                                        Editar
                                    </a>
                                </td>
                            <?php endif; ?>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <p>Nenhum livro cadastrado.</p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
