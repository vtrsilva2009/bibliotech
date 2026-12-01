
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

// Dados iniciais
$mensagem = '';
$erro = false;

$alunoSelecionado = '';
$livroSelecionado = '';
$dataPrevista = '';

// Buscar somente usuários do tipo aluno
$stmt = $pdo->prepare(
    "SELECT id, nome FROM usuarios
     WHERE tipo = 'aluno'
     ORDER BY nome ASC"
);

$stmt->execute();
$alunos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar livros cadastrados
$stmt = $pdo->prepare(
    'SELECT id, titulo, quantidade_disponivel
     FROM livros
     ORDER BY titulo ASC'
);

$stmt->execute();
$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $alunoSelecionado = $_POST['usuario_id'] ?? '';
    $livroSelecionado = $_POST['livro_id'] ?? '';
    $dataPrevista = $_POST['data_devolucao_prevista'] ?? '';

    $usuarioId = filter_var(
        $alunoSelecionado,
        FILTER_VALIDATE_INT
    );

    $livroId = filter_var(
        $livroSelecionado,
        FILTER_VALIDATE_INT
    );

    // Validar os campos
    if (
        $usuarioId === false ||
        $usuarioId === null ||
        $livroId === false ||
        $livroId === null ||
        $usuarioId < 1 ||
        $livroId < 1 ||
        $dataPrevista === ''
    ) {

        $mensagem = 'Preencha todos os campos corretamente.';
        $erro = true;

    } else {

        // Validar a data prevista
        $data = DateTime::createFromFormat(
            'Y-m-d',
            $dataPrevista
        );

        if (
            !$data ||
            $data->format('Y-m-d') !== $dataPrevista ||
            $dataPrevista < date('Y-m-d')
        ) {

            $mensagem = 'Informe uma data de devolução válida.';
            $erro = true;

        } else {

            try {

                // Iniciar transação
                $pdo->beginTransaction();

                // Verificar se o usuário existe e é aluno
                $stmt = $pdo->prepare(
                    "SELECT id FROM usuarios
                     WHERE id = :id AND tipo = 'aluno'"
                );

                $stmt->execute([
                    'id' => $usuarioId
                ]);

                $aluno = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$aluno) {
                    throw new Exception('Aluno não encontrado.');
                }

                // Buscar e bloquear o livro durante a operação
                $stmt = $pdo->prepare(
                    'SELECT id, quantidade_disponivel
                     FROM livros
                     WHERE id = :id
                     FOR UPDATE'
                );

                $stmt->execute([
                    'id' => $livroId
                ]);

                $livro = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$livro) {
                    throw new Exception('Livro não encontrado.');
                }

                // Verificar disponibilidade
                if ((int)$livro['quantidade_disponivel'] <= 0) {
                    throw new Exception(
                        'Este livro não possui exemplares disponíveis.'
                    );
                }

                // Registrar empréstimo
                $stmt = $pdo->prepare(
                    "INSERT INTO emprestimos
                    (
                        usuario_id,
                        livro_id,
                        data_retirada,
                        data_devolucao_prevista,
                        status
                    )
                    VALUES
                    (
                        :usuario_id,
                        :livro_id,
                        :data_retirada,
                        :data_devolucao_prevista,
                        'ativo'
                    )"
                );

                $stmt->execute([
                    'usuario_id' => $usuarioId,
                    'livro_id' => $livroId,
                    'data_retirada' => date('Y-m-d'),
                    'data_devolucao_prevista' => $dataPrevista
                ]);

                // Diminuir a quantidade disponível
                $stmt = $pdo->prepare(
                    'UPDATE livros
                     SET quantidade_disponivel = quantidade_disponivel - 1
                     WHERE id = :id
                     AND quantidade_disponivel > 0'
                );

                $stmt->execute([
                    'id' => $livroId
                ]);

                if ($stmt->rowCount() !== 1) {
                    throw new Exception(
                        'Não foi possível atualizar a quantidade do livro.'
                    );
                }

                // Confirmar as duas operações
                $pdo->commit();

                $mensagem = 'Empréstimo registrado com sucesso!';

                // Limpar os campos
                $alunoSelecionado = '';
                $livroSelecionado = '';
                $dataPrevista = '';

            } catch (Exception $e) {

                // Desfazer operações em caso de erro
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $mensagem = $e->getMessage();
                $erro = true;

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $mensagem = 'Erro ao registrar o empréstimo.';
                $erro = true;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Novo empréstimo</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Registrar empréstimo</h1>

        <?php if ($mensagem !== ''): ?>

            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <label>Selecionar aluno</label>

            <select name="usuario_id" required>

                <option value="">Escolha um aluno</option>

                <?php foreach ($alunos as $aluno): ?>

                    <option
                        value="<?= (int)$aluno['id'] ?>"
                        <?= (string)$alunoSelecionado === (string)$aluno['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($aluno['nome'], ENT_QUOTES, 'UTF-8') ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Selecionar livro</label>

            <select name="livro_id" required>

                <option value="">Escolha um livro</option>

                <?php foreach ($livros as $livro): ?>

                    <option
                        value="<?= (int)$livro['id'] ?>"
                        <?= (string)$livroSelecionado === (string)$livro['id'] ? 'selected' : '' ?>
                        <?= (int)$livro['quantidade_disponivel'] <= 0 ? 'disabled' : '' ?>
                    >
                        <?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>

                        (Disponíveis: <?= (int)$livro['quantidade_disponivel'] ?>)
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Data prevista para devolução</label>

            <input
                type="date"
                name="data_devolucao_prevista"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($dataPrevista, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <button type="submit">
                Registrar empréstimo
            </button>

        </form>

        <p>
            <a href="index.php">Voltar para empréstimos</a>
        </p>

    </div>

</main>

</body>
</html>
