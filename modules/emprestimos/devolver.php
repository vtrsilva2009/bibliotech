
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';
$erro = false;

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Também aceita o ID enviado pelo formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

// Verificar se o ID é válido
if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

// Processar devolução
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Iniciar transação
        $pdo->beginTransaction();

        // Localizar e bloquear o empréstimo
        $stmt = $pdo->prepare(
            'SELECT id, livro_id, status
             FROM emprestimos
             WHERE id = :id
             FOR UPDATE'
        );

        $stmt->execute([
            'id' => $id
        ]);

        $emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$emprestimo) {
            throw new Exception('Empréstimo não encontrado.');
        }

        // Verificar se ainda está ativo
        if ($emprestimo['status'] !== 'ativo') {
            throw new Exception(
                'Este empréstimo já foi devolvido ou não está ativo.'
            );
        }

        // Registrar a data real e alterar o status
        $stmt = $pdo->prepare(
            "UPDATE emprestimos
             SET data_devolucao_real = CURDATE(),
                 status = 'devolvido'
             WHERE id = :id
             AND status = 'ativo'"
        );

        $stmt->execute([
            'id' => $id
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                'Não foi possível registrar a devolução.'
            );
        }

        // Aumentar a quantidade disponível do livro
        $stmt = $pdo->prepare(
            'UPDATE livros
             SET quantidade_disponivel = quantidade_disponivel + 1
             WHERE id = :livro_id'
        );

        $stmt->execute([
            'livro_id' => $emprestimo['livro_id']
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                'Não foi possível atualizar a quantidade do livro.'
            );
        }

        // Confirmar as alterações
        $pdo->commit();

        $mensagem = 'Devolução registrada com sucesso!';

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $mensagem = 'Erro no banco de dados ao registrar a devolução.';
        $erro = true;

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $mensagem = $e->getMessage();
        $erro = true;
    }
}

// Buscar informações do empréstimo
$stmt = $pdo->prepare(
    'SELECT
        e.id,
        e.status,
        e.data_retirada,
        e.data_devolucao_prevista,
        e.data_devolucao_real,
        u.nome AS nome_aluno,
        l.titulo AS titulo_livro
     FROM emprestimos e
     INNER JOIN usuarios u ON u.id = e.usuario_id
     INNER JOIN livros l ON l.id = e.livro_id
     WHERE e.id = :id'
);

$stmt->execute([
    'id' => $id
]);

$emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emprestimo) {
    header('Location: index.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Devolver livro</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Devolução de livro</h1>

        <?php if ($mensagem !== ''): ?>

            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <p>
            <strong>Aluno:</strong>
            <?= htmlspecialchars($emprestimo['nome_aluno'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Livro:</strong>
            <?= htmlspecialchars($emprestimo['titulo_livro'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Data de retirada:</strong>
            <?= htmlspecialchars($emprestimo['data_retirada'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Data prevista:</strong>
            <?= htmlspecialchars($emprestimo['data_devolucao_prevista'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Status:</strong>
            <?= htmlspecialchars($emprestimo['status'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if ($emprestimo['status'] === 'ativo'): ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int)$emprestimo['id'] ?>"
                >

                <p>Deseja confirmar a devolução deste livro?</p>

                <button type="submit">
                    Confirmar devolução
                </button>

            </form>

        <?php else: ?>

            <p>Este empréstimo não está mais ativo.</p>

        <?php endif; ?>

        <p>
            <a href="index.php">Voltar para empréstimos</a>
        </p>

    </div>

</main>

</body>
</html>
