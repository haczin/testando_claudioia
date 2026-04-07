<?php
require_once 'includes/db.php';
if (!isset($_SESSION['usuario'])) { header('Location: index.php?open=login'); exit; }
$db = getDB();
$uid = $_SESSION['usuario']['id'];
$msg = ''; $error = '';

// UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $endereco = trim($_POST['endereco'] ?? '');
        $cidade = trim($_POST['cidade'] ?? '');
        $cep = trim($_POST['cep'] ?? '');

        if (!$nome) { $error = 'Nome é obrigatório.'; }
        else {
            $db->prepare("UPDATE usuarios SET nome=?, telefone=?, endereco=?, cidade=?, cep=? WHERE id=?")
               ->execute([$nome, $telefone, $endereco, $cidade, $cep, $uid]);
            $_SESSION['usuario']['nome'] = $nome;
            $msg = 'Dados atualizados com sucesso!';
        }
    }
    if ($action === 'change_pass') {
        $atual = $_POST['senha_atual'] ?? '';
        $nova = $_POST['senha_nova'] ?? '';
        $user = $db->prepare("SELECT senha FROM usuarios WHERE id=?");
        $user->execute([$uid]);
        $u = $user->fetch();
        if (!password_verify($atual, $u['senha'])) { $error = 'Senha atual incorreta.'; }
        elseif (strlen($nova) < 6) { $error = 'Nova senha deve ter pelo menos 6 caracteres.'; }
        else {
            $db->prepare("UPDATE usuarios SET senha=? WHERE id=?")->execute([password_hash($nova, PASSWORD_DEFAULT), $uid]);
            $msg = 'Senha alterada com sucesso!';
        }
    }
    if ($action === 'delete') {
        $db->prepare("DELETE FROM pedido_itens WHERE pedido_id IN (SELECT id FROM pedidos WHERE usuario_id=?)")->execute([$uid]);
        $db->prepare("DELETE FROM pedidos WHERE usuario_id=?")->execute([$uid]);
        $db->prepare("DELETE FROM usuarios WHERE id=?")->execute([$uid]);
        session_destroy();
        header('Location: index.php?msg=Conta excluída com sucesso.');
        exit;
    }
}

$user = $db->prepare("SELECT * FROM usuarios WHERE id=?");
$user->execute([$uid]);
$user = $user->fetch();

$pedidos = $db->prepare("SELECT p.*, COUNT(pi.id) as itens FROM pedidos p LEFT JOIN pedido_itens pi ON pi.pedido_id=p.id WHERE p.usuario_id=? GROUP BY p.id ORDER BY p.created_at DESC");
$pedidos->execute([$uid]);
$pedidos = $pedidos->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Minha Conta – FarmaSync</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root{--green:#00C896;--green-dark:#009E75;--green-light:#E8FBF5;--navy:#0D1F2D;--navy-mid:#1A3345;--slate:#4A6274;--white:#FFFFFF;--gray:#F4F7F9;--border:#E2EBF0;--red:#FF4757;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'DM Sans',sans-serif;background:var(--gray);color:var(--navy);}
header{background:var(--navy);padding:0 2rem;}
.header-inner{max-width:1200px;margin:auto;display:flex;align-items:center;gap:1.5rem;height:70px;}
.logo{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:white;text-decoration:none;}
.logo span{color:var(--green);}
.back-btn{margin-left:auto;color:rgba(255,255,255,0.7);text-decoration:none;font-size:0.9rem;display:flex;align-items:center;gap:0.4rem;}
.back-btn:hover{color:var(--green);}
.page{max-width:1000px;margin:2rem auto;padding:0 2rem;}
.page-title{font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:0.5rem;}
.page-sub{color:var(--slate);margin-bottom:2rem;}
.grid{display:grid;grid-template-columns:280px 1fr;gap:1.5rem;align-items:start;}
.sidebar{background:white;border-radius:16px;border:1px solid var(--border);overflow:hidden;}
.user-header{background:linear-gradient(135deg,var(--navy),var(--navy-mid));padding:2rem;text-align:center;}
.avatar{width:80px;height:80px;background:linear-gradient(135deg,var(--green),var(--green-dark));border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:white;margin:0 auto 1rem;}
.user-header h3{color:white;font-family:'Syne',sans-serif;font-size:1.1rem;}
.user-header p{color:rgba(255,255,255,0.6);font-size:0.82rem;}
.sidebar-menu a{display:flex;align-items:center;gap:0.8rem;padding:0.9rem 1.5rem;text-decoration:none;color:var(--slate);border-bottom:1px solid var(--border);transition:all 0.2s;font-size:0.9rem;}
.sidebar-menu a:hover,.sidebar-menu a.active{background:var(--green-light);color:var(--green-dark);}
.sidebar-menu a.danger:hover{background:#FEE2E2;color:var(--red);}
.card{background:white;border-radius:16px;border:1px solid var(--border);padding:2rem;}
.card h2{font-family:'Syne',sans-serif;font-size:1.2rem;margin-bottom:1.5rem;color:var(--navy);display:flex;align-items:center;gap:0.5rem;}
.form-group{margin-bottom:1.2rem;}
.form-group label{display:block;font-size:0.82rem;font-weight:500;color:var(--slate);margin-bottom:0.4rem;}
.form-group input{width:100%;padding:0.75rem 1rem;border:1.5px solid var(--border);border-radius:10px;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;transition:border-color 0.2s;}
.form-group input:focus{border-color:var(--green);}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
.btn-green{background:var(--green);color:white;border:none;padding:0.75rem 1.5rem;border-radius:10px;cursor:pointer;font-size:0.9rem;font-weight:600;transition:background 0.2s;}
.btn-green:hover{background:var(--green-dark);}
.btn-red{background:var(--red);color:white;border:none;padding:0.75rem 1.5rem;border-radius:10px;cursor:pointer;font-size:0.9rem;font-weight:600;}
.alert{padding:1rem 1.2rem;border-radius:10px;margin-bottom:1.5rem;font-size:0.9rem;}
.alert-success{background:var(--green-light);color:var(--green-dark);border:1px solid var(--green);}
.alert-error{background:#FEE2E2;color:#991B1B;border:1px solid var(--red);}
.section-divider{margin:2rem 0;border-top:1px solid var(--border);}
.orders-table{width:100%;border-collapse:collapse;}
.orders-table th{text-align:left;padding:0.8rem 1rem;font-size:0.8rem;text-transform:uppercase;letter-spacing:0.05em;color:var(--slate);border-bottom:2px solid var(--border);}
.orders-table td{padding:0.9rem 1rem;border-bottom:1px solid var(--border);font-size:0.88rem;}
.status-badge{padding:0.25rem 0.7rem;border-radius:20px;font-size:0.72rem;font-weight:600;text-transform:uppercase;}
.status-pendente{background:#FFF3CD;color:#856404;}
.status-processando{background:#CCE5FF;color:#004085;}
.status-enviado{background:#D4EDDA;color:#155724;}
.status-entregue{background:#D1ECF1;color:#0C5460;}
.status-cancelado{background:#F8D7DA;color:#721C24;}
.delete-zone{background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:1.5rem;}
.delete-zone h3{color:var(--red);font-family:'Syne',sans-serif;margin-bottom:0.5rem;}
.delete-zone p{color:#991B1B;font-size:0.85rem;margin-bottom:1rem;}
.tab-content{display:none;}
.tab-content.active{display:block;}
.page-tabs{display:flex;gap:0.5rem;margin-bottom:1.5rem;border-bottom:2px solid var(--border);padding-bottom:0;}
.page-tab{padding:0.7rem 1.2rem;cursor:pointer;font-size:0.9rem;color:var(--slate);border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;font-family:'DM Sans',sans-serif;}
.page-tab.active{color:var(--green);border-bottom-color:var(--green);font-weight:600;}
</style>
</head>
<body>
<header>
  <div class="header-inner">
    <a class="logo" href="index.php">Farma<span>Sync</span></a>
    <a class="back-btn" href="index.php">← Voltar à Loja</a>
  </div>
</header>

<div class="page">
  <h1 class="page-title">Minha Conta</h1>
  <p class="page-sub">Gerencie seus dados, pedidos e preferências</p>

  <div class="grid">
    <!-- SIDEBAR -->
    <div class="sidebar">
      <div class="user-header">
        <div class="avatar"><?= strtoupper(substr($user['nome'],0,1)) ?></div>
        <h3><?= htmlspecialchars($user['nome']) ?></h3>
        <p><?= htmlspecialchars($user['email']) ?></p>
      </div>
      <div class="sidebar-menu">
        <a href="#" class="active" onclick="showTab('dados')">👤 Meus Dados</a>
        <a href="#" onclick="showTab('senha')">🔒 Alterar Senha</a>
        <a href="meus-pedidos.php">📦 Meus Pedidos</a>
        <a href="index.php">🛒 Continuar Comprando</a>
        <a href="logout.php">🚪 Sair</a>
        <a href="#" class="danger" onclick="showTab('delete')">🗑️ Excluir Conta</a>
      </div>
    </div>

    <!-- MAIN -->
    <div>
      <?php if($msg): ?><div class="alert alert-success">✅ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
      <?php if($error): ?><div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>

      <!-- DADOS -->
      <div class="card tab-content active" id="tab-dados">
        <h2>👤 Meus Dados Pessoais</h2>
        <form method="POST">
          <input type="hidden" name="action" value="update">
          <div class="form-group"><label>Nome completo *</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($user['nome']) ?>" required>
          </div>
          <div class="form-row">
            <div class="form-group"><label>E-mail (não editável)</label>
              <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:0.6">
            </div>
            <div class="form-group"><label>Telefone</label>
              <input type="tel" name="telefone" value="<?= htmlspecialchars($user['telefone'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group"><label>Endereço de entrega</label>
            <input type="text" name="endereco" value="<?= htmlspecialchars($user['endereco'] ?? '') ?>">
          </div>
          <div class="form-row">
            <div class="form-group"><label>Cidade</label>
              <input type="text" name="cidade" value="<?= htmlspecialchars($user['cidade'] ?? '') ?>">
            </div>
            <div class="form-group"><label>CEP</label>
              <input type="text" name="cep" value="<?= htmlspecialchars($user['cep'] ?? '') ?>">
            </div>
          </div>
          <button type="submit" class="btn-green">💾 Salvar Alterações</button>
        </form>
      </div>

      <!-- SENHA -->
      <div class="card tab-content" id="tab-senha">
        <h2>🔒 Alterar Senha</h2>
        <form method="POST">
          <input type="hidden" name="action" value="change_pass">
          <div class="form-group"><label>Senha atual</label>
            <input type="password" name="senha_atual" required>
          </div>
          <div class="form-group"><label>Nova senha (mínimo 6 caracteres)</label>
            <input type="password" name="senha_nova" minlength="6" required>
          </div>
          <button type="submit" class="btn-green">🔑 Alterar Senha</button>
        </form>
      </div>

      <!-- DELETE -->
      <div class="card tab-content" id="tab-delete">
        <h2>🗑️ Excluir Conta</h2>
        <div class="delete-zone">
          <h3>⚠️ Atenção: esta ação é irreversível!</h3>
          <p>Ao excluir sua conta, todos os seus dados e histórico de pedidos serão permanentemente removidos do sistema.</p>
          <form method="POST" onsubmit="return confirm('Tem certeza? Esta ação não pode ser desfeita!');">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn-red">🗑️ Excluir Minha Conta Permanentemente</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function showTab(name) {
  document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-'+name).classList.add('active');
  document.querySelectorAll('.sidebar-menu a').forEach(a => a.classList.remove('active'));
  event.target.classList.add('active');
  event.preventDefault();
}
</script>
</body>
</html>
