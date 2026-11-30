
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

// Receber ID do usuário
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Dados iniciais
$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';
$erro = false;

// Localizar usuário para edição
if ($id) {
    $stmt = $pdo->prepare(
        'SELECT * FROM usuarios WHERE id = :id'
    );

    $stmt->execute(['id' => $id]);

    $usuarioEncontrado = $stmt->fetch();

    if (!$usuarioEncontrado) {
        die('Usuário não encontrado.');
    }

    $usuario = $usuarioEncontrado;
}

// Verificar envio do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';

    // Validar campos obrigatórios
    if ($nome === '' || $email === '') {
        $mensagem = 'Preencha todos os campos obrigatórios.';
        $erro = true;

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Digite um e-mail válido.';
        $erro = true;

    } elseif (!$id && $senha === '') {
        $mensagem = 'A senha é obrigatória.';
        $erro = true;

    } elseif (!in_array($tipo, ['aluno', 'professor', 'admin'], true)) {
        $mensagem = 'Tipo de usuário inválido.';
        $erro = true;

    } elseif (!in_array($status, ['ativo', 'bloqueado'], true)) {
        $mensagem = 'Status inválido.';
        $erro = true;

    } else {

        // Verificar se o e-mail já pertence a outro usuário
        $sql = 'SELECT id FROM usuarios WHERE email = :email';

        $parametros = ['email' => $email];

        if ($id) {
            $sql .= ' AND id != :id';
            $parametros['id'] = $id;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($parametros);

        if ($stmt->fetch()) {
            $mensagem = 'Este e-mail já está cadastrado.';
            $erro = true;

        } else {

            if ($id) {

                // Editar usuário sem alterar a senha
                if ($senha === '') {

                    $stmt = $pdo->prepare(
                        'UPDATE usuarios
                         SET nome = :nome,
                             email = :email,
                             tipo = :tipo,
                             status = :status
                         WHERE id = :id'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ]);

                } else {

                    // Editar usuário alterando também a senha
                    $senhaHash = password_hash(
                        $senha,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare(
                        'UPDATE usuarios
                         SET nome = :nome,
                             email = :email,
                             senha = :senha,
                             tipo = :tipo,
                             status = :status
                         WHERE id = :id'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'senha' => $senhaHash,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ]);
                }

                $mensagem = 'Usuário atualizado com sucesso!';

                // Atualizar dados exibidos
                $usuario = [
                    'nome' => $nome,
                    'email' => $email,
                    'tipo' => $tipo,
                    'status' => $status
                ];

            } else {

                // Cadastrar novo usuário
                $senhaHash = password_hash(
                    $senha,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    'INSERT INTO usuarios
                    (nome, email, senha, tipo, status)
                    VALUES
                    (:nome, :email, :senha, :tipo, :status)'
                );

                $stmt->execute([
                    'nome' => $nome,
                    'email' => $email,
                    'senha' => $senhaHash,
                    'tipo' => $tipo,
                    'status' => $status
                ]);

                $mensagem = 'Usuário cadastrado com sucesso!';

                $usuario = [
                    'nome' => '',
                    'email' => '',
                    'tipo' => 'aluno',
                    'status' => 'ativo'
                ];
            }
        }
    }

    // Manter dados no formulário se houver erro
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

    <title><?= $id ? 'Editar usuário' : 'Novo usuário' ?></title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1><?= $id ? 'Editar usuário' : 'Novo usuário' ?></h1>

        <?php if ($mensagem !== ''): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Nome</label>
            <input
                type="text"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label>E-mail</label>
            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label>
                Senha
                <?= $id ? '(deixe vazia para manter a atual)' : '' ?>
            </label>

            <input
                type="password"
                name="senha"
                <?= $id ? '' : 'required' ?>
            >

            <label>Tipo</label>

            <select name="tipo">

                <option value="aluno"
                    <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>
                    Aluno
                </option>

                <option value="professor"
                    <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>
                    Professor
                </option>

                <option value="admin"
                    <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>
                    Administrador
                </option>

            </select>

            <label>Status</label>

            <select name="status">

                <option value="ativo"
                    <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>
                    Ativo
                </option>

                <option value="bloqueado"
                    <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>
                    Bloqueado
                </option>

            </select>

            <button type="submit">Salvar</button>

        </form>

    </div>

</main>

</body>
</html>
