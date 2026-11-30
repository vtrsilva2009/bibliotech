
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';
$erro = false;

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $usuario = $stmt->fetch() ?: $usuario;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    // Validar campos obrigatórios
    if (empty($nome) || empty($email) || empty($senha)) {
        $mensagem = 'Preencha todos os campos obrigatórios.';
        $erro = true;

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Informe um e-mail válido.';
        $erro = true;

    } else {

        // Verificar se o e-mail já está cadastrado
        $stmt = $pdo->prepare(
            'SELECT id FROM usuarios WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            $mensagem = 'Este e-mail já está cadastrado.';
            $erro = true;

        } else {

            // Proteger a senha
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            // Inserir usuário no banco
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha, tipo, status)
                 VALUES (:nome, :email, :senha, :tipo, :status)'
            );

            $resultado = $stmt->execute([
                'nome' => $nome,
                'email' => $email,
                'senha' => $senhaHash,
                'tipo' => $tipo,
                'status' => $status
            ]);

            if ($resultado) {
                $mensagem = 'Usuário cadastrado com sucesso!';

                $usuario = [
                    'nome' => '',
                    'email' => '',
                    'tipo' => 'aluno',
                    'status' => 'ativo'
                ];
            } else {
                $mensagem = 'Erro ao cadastrar usuário.';
                $erro = true;
            }
        }
    }

    // Manter os dados preenchidos em caso de erro
    if ($erro) {
        $usuario = [
            'nome' => $nome,
            'email' => $email,
            'tipo' => $tipo,
            'status' => $status
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id ? 'Editar' : 'Novo' ?> usuário</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">

        <h1><?= $id ? 'Editar usuário' : 'Novo usuário' ?></h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <label>Nome</label>
            <input
                type="text"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome']) ?>"
                required
            >

            <label>E-mail</label>
            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email']) ?>"
                required
            >

            <label>Senha</label>
            <input
                type="password"
                name="senha"
                required
            >

            <label>Tipo</label>
            <select name="tipo">
                <option value="aluno" <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>Aluno</option>
                <option value="professor" <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>Professor</option>
                <option value="admin" <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
            </select>

            <label>Status</label>
            <select name="status">
                <option value="ativo" <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                <option value="bloqueado" <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>Bloqueado</option>
            </select>

            <button type="submit">Salvar</button>

        </form>
    </div>
</main>

</body>
</html>
