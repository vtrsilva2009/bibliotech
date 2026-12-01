
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$livro = [
    'titulo' => '',
    'autor' => '',
    'ano_publicacao' => '',
    'quantidade_total' => 1
];

$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Receber dados
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $ano = trim($_POST['ano_publicacao'] ?? '');

    $quantidade = filter_input(
        INPUT_POST,
        'quantidade_total',
        FILTER_VALIDATE_INT
    );

    // Validar campos
    if ($titulo === '' || $autor === '') {

        $mensagem = 'Preencha o título e o autor.';
        $erro = true;

    } elseif (
        $quantidade === false ||
        $quantidade === null ||
        $quantidade < 1
    ) {

        $mensagem = 'Informe uma quantidade válida.';
        $erro = true;

    } elseif (
        $ano !== '' &&
        (!ctype_digit($ano) || (int)$ano < 1 || (int)$ano > (int)date('Y'))
    ) {

        $mensagem = 'Informe um ano válido.';
        $erro = true;

    } else {

        // Quantidade disponível começa igual à total
        $quantidadeDisponivel = $quantidade;

        // Inserir livro no banco
        $stmt = $pdo->prepare(
            'INSERT INTO livros
            (titulo, autor, ano_publicacao, quantidade_total, quantidade_disponivel)
            VALUES
            (:titulo, :autor, :ano, :quantidade_total, :quantidade_disponivel)'
        );

        $resultado = $stmt->execute([
            'titulo' => $titulo,
            'autor' => $autor,
            'ano' => $ano === '' ? null : (int)$ano,
            'quantidade_total' => $quantidade,
            'quantidade_disponivel' => $quantidadeDisponivel
        ]);

        if ($resultado) {

            $mensagem = 'Livro cadastrado com sucesso!';

            // Limpar formulário
            $livro = [
                'titulo' => '',
                'autor' => '',
                'ano_publicacao' => '',
                'quantidade_total' => 1
            ];

        } else {

            $mensagem = 'Erro ao cadastrar livro.';
            $erro = true;
        }
    }

    // Manter dados se houver erro
    if ($erro) {
        $livro = [
            'titulo' => $titulo,
            'autor' => $autor,
            'ano_publicacao' => $ano,
            'quantidade_total' => $_POST['quantidade_total'] ?? 1
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Novo livro</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Novo livro</h1>

        <?php if ($mensagem !== ''): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Título</label>
            <input
                type="text"
                name="titulo"
                value="<?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label>Autor</label>
            <input
                type="text"
                name="autor"
                value="<?= htmlspecialchars($livro['autor'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label>Ano de publicação</label>
            <input
                type="number"
                name="ano_publicacao"
                min="1"
                max="<?= date('Y') ?>"
                value="<?= htmlspecialchars((string)$livro['ano_publicacao'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label>Quantidade total</label>
            <input
                type="number"
                name="quantidade_total"
                min="1"
                value="<?= htmlspecialchars((string)$livro['quantidade_total'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <button type="submit">Salvar</button>

        </form>

        <p>
            <a href="index.php">Voltar para a lista de livros</a>
        </p>

    </div>

</main>

</body>
</html>
