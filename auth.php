<?php
require_once 'includes/db.php';
$db = getDB();

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $telefone = trim($_POST['telefone'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $cep = trim($_POST['cep'] ?? '');

    if (!$nome || !$email || !$senha) {
        header('Location: index.php?reg_error=Preencha todos os campos obrigatórios');
        exit;
    }
    if (strlen($senha) < 6) {
        header('Location: index.php?reg_error=Senha deve ter pelo menos 6 caracteres');
        exit;
    }
    $exists = $db->prepare("SELECT id FROM usuarios WHERE email=?");
    $exists->execute([$email]);
    if ($exists->fetch()) {
        header('Location: index.php?reg_error=E-mail já cadastrado');
        exit;
    }

    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO usuarios (nome, email, senha, telefone, endereco, cidade, cep) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$nome, $email, $hash, $telefone, $endereco, $cidade, $cep]);

    $id = $db->lastInsertId();
    $_SESSION['usuario'] = ['id'=>$id,'nome'=>$nome,'email'=>$email];
    header('Location: index.php?msg=Bem-vindo(a), ' . urlencode($nome) . '! Conta criada com sucesso.');
    exit;
}

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $stmt = $db->prepare("SELECT * FROM usuarios WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($senha, $user['senha'])) {
        header('Location: index.php?error=E-mail ou senha incorretos');
        exit;
    }
    $_SESSION['usuario'] = ['id'=>$user['id'],'nome'=>$user['nome'],'email'=>$user['email']];
    header('Location: index.php?msg=Bem-vindo(a) de volta, ' . urlencode($user['nome']) . '!');
    exit;
}

header('Location: index.php');
exit;
