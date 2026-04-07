<?php
require_once 'includes/db.php';
if (!isset($_SESSION['usuario'])) { header('Location: index.php?open=login'); exit; }
$db = getDB();
$uid = $_SESSION['usuario']['id'];

if (empty($_SESSION['cart'])) { header('Location: index.php?msg=Carrinho vazio'); exit; }

$user = $db->prepare("SELECT * FROM usuarios WHERE id=?");
$user->execute([$uid]);
$user = $user->fetch();

$msg = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $endereco = trim($_POST['endereco'] ?? '');
    $obs = trim($_POST['obs'] ?? '');
    if (!$endereco) { $error = 'Informe o endereço de entrega.'; }
    else {
        $total = 0;
        foreach ($_SESSION['cart'] as $item) $total += $item['preco'] * $item['qty'];

        $db->prepare("INSERT INTO pedidos (usuario_id, total, status, endereco_entrega, observacoes) VALUES (?,?,?,?,?)")
           ->execute([$uid, $total, 'pendente', $endereco, $obs]);
        $pedido_id = $db->lastInsertId();

        foreach ($_SESSION['cart'] as $item) {
            $db->prepare("INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario) VALUES (?,?,?,?)")
               ->execute([$pedido_id, $item['id'], $item['qty'], $item['preco']]);
            $db->prepare("UPDATE produtos SET estoque = estoque - ? WHERE id=? AND estoque >= ?")->execute([$item['qty'], $item['id'], $item['qty']]);
        }
        $_SESSION['cart'] = [];
        header('Location: meus-pedidos.php?msg=Pedido+%23'.$pedido_id.'+realizado+com+sucesso!');
        exit;
    }
}

$cartItems = array_values($_SESSION['cart']);
$total = array_sum(array_map(fn($i)=>$i['preco']*$i['qty'], $cartItems));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Finalizar Pedido – FarmaSync</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root{--green:#00C896;--green-dark:#009E75;--green-light:#E8FBF5;--navy:#0D1F2D;--slate:#4A6274;--gray:#F4F7F9;--border:#E2EBF0;--red:#FF4757;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'DM Sans',sans-serif;background:var(--gray);color:var(--navy);}
header{background:var(--navy);padding:0 2rem;}
.header-inner{max-width:1100px;margin:auto;display:flex;align-items:center;gap:1.5rem;height:70px;}
.logo{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:white;text-decoration:none;}
.logo span{color:var(--green);}
.back-btn{margin-left:auto;color:rgba(255,255,255,0.7);text-decoration:none;font-size:0.9rem;}
.back-btn:hover{color:var(--green);}
.page{max-width:1000px;margin:2rem auto;padding:0 2rem;display:grid;grid-template-columns:1fr 380px;gap:1.5rem;align-items:start;}
.card{background:white;border-radius:16px;border:1px solid var(--border);padding:2rem;}
.card h2{font-family:'Syne',sans-serif;font-size:1.2rem;margin-bottom:1.5rem;}
.form-group{margin-bottom:1.2rem;}
.form-group label{display:block;font-size:0.82rem;font-weight:500;color:var(--slate);margin-bottom:0.4rem;}
.form-group input,.form-group textarea{width:100%;padding:0.75rem 1rem;border:1.5px solid var(--border);border-radius:10px;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;transition:border-color 0.2s;}
.form-group input:focus,.form-group textarea:focus{border-color:var(--green);}
.cart-item{display:flex;gap:1rem;align-items:center;padding:0.8rem 0;border-bottom:1px solid var(--border);}
.cart-icon{width:45px;height:45px;background:var(--green-light);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;}
.cart-info{flex:1;}
.cart-info strong{font-size:0.9rem;display:block;}
.cart-info span{font-size:0.8rem;color:var(--slate);}
.cart-price{font-family:'Syne',sans-serif;font-weight:700;}
.total-row{display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-size:1.3rem;font-weight:800;margin:1.2rem 0;padding-top:1rem;border-top:2px solid var(--border);}
.btn-checkout{width:100%;padding:1rem;background:var(--green);color:white;border:none;border-radius:12px;cursor:pointer;font-size:1rem;font-weight:700;font-family:'Syne',sans-serif;transition:background 0.2s;}
.btn-checkout:hover{background:var(--green-dark);}
.alert-error{background:#FEE2E2;color:#991B1B;border:1px solid var(--red);padding:1rem;border-radius:10px;margin-bottom:1rem;}
@media(max-width:768px){.page{grid-template-columns:1fr;}}
</style>
</head>
<body>
<header>
  <div class="header-inner">
    <a class="logo" href="index.php">Farma<span>Sync</span></a>
    <a class="back-btn" href="index.php">← Continuar Comprando</a>
  </div>
</header>

<div class="page">
  <div>
    <div class="card">
      <h2>📋 Dados de Entrega</h2>
      <?php if($error): ?><div class="alert-error">❌ <?= $error ?></div><?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label>Endereço de entrega *</label>
          <input type="text" name="endereco" value="<?= htmlspecialchars($user['endereco'] ?? '') ?>" placeholder="Rua, número, bairro, cidade" required>
        </div>
        <div class="form-group">
          <label>Observações (opcional)</label>
          <textarea name="obs" rows="3" placeholder="Ex: Deixar com porteiro, não tocar campainha..."></textarea>
        </div>
        <button type="submit" class="btn-checkout">✅ Confirmar Pedido</button>
      </form>
    </div>
  </div>

  <div class="card">
    <h2>🛒 Resumo do Pedido</h2>
    <?php foreach($cartItems as $item): ?>
    <div class="cart-item">
      <div class="cart-icon"><?= $item['icone'] ?? '💊' ?></div>
      <div class="cart-info">
        <strong><?= htmlspecialchars($item['nome']) ?></strong>
        <span>Qtd: <?= $item['qty'] ?> × R$ <?= number_format($item['preco'],2,',','.') ?></span>
      </div>
      <div class="cart-price">R$ <?= number_format($item['preco']*$item['qty'],2,',','.') ?></div>
    </div>
    <?php endforeach; ?>
    <div class="total-row">
      <span>Total</span>
      <span style="color:var(--green)">R$ <?= number_format($total,2,',','.') ?></span>
    </div>
    <div style="font-size:0.8rem;color:var(--slate);text-align:center;">🚚 Entrega em até 24 horas úteis</div>
  </div>
</div>
</body>
</html>
