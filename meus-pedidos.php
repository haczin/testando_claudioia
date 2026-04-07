<?php
require_once 'includes/db.php';
if (!isset($_SESSION['usuario'])) { header('Location: index.php?open=login'); exit; }
$db = getDB();
$uid = $_SESSION['usuario']['id'];

// Cancel order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cid = (int)$_POST['cancel_id'];
    $stmt = $db->prepare("SELECT * FROM pedidos WHERE id=? AND usuario_id=?");
    $stmt->execute([$cid, $uid]);
    $ped = $stmt->fetch();
    if ($ped && in_array($ped['status'], ['pendente','processando'])) {
        $db->prepare("UPDATE pedidos SET status='cancelado' WHERE id=?")->execute([$cid]);
        header('Location: meus-pedidos.php?msg=Pedido+%23'.$cid+' cancelado.');
        exit;
    }
}

$pedidos = $db->prepare("SELECT * FROM pedidos WHERE usuario_id=? ORDER BY created_at DESC");
$pedidos->execute([$uid]);
$pedidos = $pedidos->fetchAll();

$selectedPedido = null;
if (isset($_GET['ver'])) {
    $stmt = $db->prepare("SELECT * FROM pedidos WHERE id=? AND usuario_id=?");
    $stmt->execute([(int)$_GET['ver'], $uid]);
    $selectedPedido = $stmt->fetch();
    if ($selectedPedido) {
        $itens = $db->prepare("SELECT pi.*, p.nome, p.imagem FROM pedido_itens pi JOIN produtos p ON pi.produto_id=p.id WHERE pi.pedido_id=?");
        $itens->execute([$selectedPedido['id']]);
        $selectedPedido['itens'] = $itens->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Meus Pedidos – FarmaSync</title>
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
.page{max-width:1000px;margin:2rem auto;padding:0 2rem;}
.page-title{font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:2rem;}
.card{background:white;border-radius:16px;border:1px solid var(--border);padding:2rem;margin-bottom:1.5rem;}
.card h2{font-family:'Syne',sans-serif;font-size:1.2rem;margin-bottom:1.5rem;}
.order-card{background:white;border-radius:14px;border:1px solid var(--border);padding:1.5rem;margin-bottom:1rem;display:flex;align-items:center;gap:1.5rem;transition:box-shadow 0.2s;}
.order-card:hover{box-shadow:0 4px 20px rgba(0,0,0,0.08);}
.order-id{font-family:'Syne',sans-serif;font-size:1.3rem;font-weight:800;color:var(--green);}
.order-meta{flex:1;}
.order-meta p{font-size:0.85rem;color:var(--slate);margin-top:0.2rem;}
.status-badge{padding:0.3rem 0.8rem;border-radius:20px;font-size:0.75rem;font-weight:600;text-transform:uppercase;}
.status-pendente{background:#FFF3CD;color:#856404;}
.status-processando{background:#CCE5FF;color:#004085;}
.status-enviado{background:#D4EDDA;color:#155724;}
.status-entregue{background:#D1ECF1;color:#0C5460;}
.status-cancelado{background:#F8D7DA;color:#721C24;}
.order-actions{display:flex;gap:0.7rem;flex-shrink:0;}
.btn-view{padding:0.5rem 1rem;background:var(--green-light);color:var(--green-dark);border:none;border-radius:8px;cursor:pointer;font-size:0.82rem;text-decoration:none;font-weight:500;}
.btn-cancel{padding:0.5rem 1rem;background:#FEE2E2;color:var(--red);border:none;border-radius:8px;cursor:pointer;font-size:0.82rem;font-weight:500;}
.btn-cancel:hover{background:var(--red);color:white;}
.empty-state{text-align:center;padding:4rem;color:var(--slate);}
.empty-state .icon{font-size:4rem;margin-bottom:1rem;}
.alert{padding:1rem;border-radius:10px;margin-bottom:1.5rem;font-size:0.9rem;}
.alert-success{background:var(--green-light);color:var(--green-dark);border:1px solid var(--green);}
.detail-items{margin-top:1rem;}
.detail-item{display:flex;align-items:center;gap:1rem;padding:0.8rem 0;border-bottom:1px solid var(--border);}
.item-icon{width:40px;height:40px;background:var(--green-light);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;}
.detail-total{display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-size:1.1rem;font-weight:700;padding:1rem 0;border-top:2px solid var(--border);margin-top:1rem;}
.progress-bar{display:flex;gap:0;margin:1.5rem 0;}
.prog-step{flex:1;text-align:center;font-size:0.72rem;color:var(--slate);}
.prog-step .dot{width:28px;height:28px;border-radius:50%;background:var(--border);margin:0 auto 0.4rem;display:flex;align-items:center;justify-content:center;font-size:0.8rem;}
.prog-step.done .dot{background:var(--green);color:white;}
.prog-step.current .dot{background:var(--navy);color:white;box-shadow:0 0 0 3px rgba(0,200,150,0.3);}
.prog-line{flex:1;height:2px;background:var(--border);margin:14px -5px 0;z-index:-1;}
.prog-line.done{background:var(--green);}
</style>
</head>
<body>
<header>
  <div class="header-inner">
    <a class="logo" href="index.php">Farma<span>Sync</span></a>
    <a class="back-btn" href="minha-conta.php">← Minha Conta</a>
  </div>
</header>
<div class="page">
  <h1 class="page-title">📦 Meus Pedidos</h1>

  <?php if(isset($_GET['msg'])): ?>
  <div class="alert alert-success">✅ <?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <?php if($selectedPedido): ?>
  <!-- ORDER DETAIL -->
  <div class="card">
    <h2>📋 Pedido #<?= $selectedPedido['id'] ?> <span class="status-badge status-<?= $selectedPedido['status'] ?>"><?= ucfirst($selectedPedido['status']) ?></span></h2>

    <?php
    $steps = ['pendente','processando','enviado','entregue'];
    $currIdx = array_search($selectedPedido['status'], $steps);
    if($selectedPedido['status'] !== 'cancelado'):
    ?>
    <div class="progress-bar">
      <?php foreach($steps as $i=>$step): ?>
      <?php if($i > 0): ?><div class="prog-line <?= ($currIdx !== false && $i <= $currIdx) ? 'done':'' ?>"></div><?php endif; ?>
      <div class="prog-step <?= ($currIdx !== false && $i < $currIdx) ? 'done':'' ?> <?= ($currIdx !== false && $i == $currIdx) ? 'current':'' ?>">
        <div class="dot"><?= ['📋','⚙️','🚚','✅'][$i] ?></div>
        <?= ucfirst($step) ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <p><strong>📍 Entrega:</strong> <?= htmlspecialchars($selectedPedido['endereco_entrega']) ?></p>
    <p style="margin-top:0.5rem"><strong>📅 Data:</strong> <?= date('d/m/Y H:i', strtotime($selectedPedido['created_at'])) ?></p>
    <?php if($selectedPedido['observacoes']): ?>
    <p style="margin-top:0.5rem"><strong>📝 Obs:</strong> <?= htmlspecialchars($selectedPedido['observacoes']) ?></p>
    <?php endif; ?>

    <div class="detail-items">
      <?php foreach($selectedPedido['itens'] as $item): ?>
      <div class="detail-item">
        <div class="item-icon"><?= $item['imagem'] ?? '💊' ?></div>
        <div style="flex:1"><strong><?= htmlspecialchars($item['nome']) ?></strong>
        <br><span style="font-size:0.82rem;color:var(--slate)"><?= $item['quantidade'] ?> × R$ <?= number_format($item['preco_unitario'],2,',','.') ?></span></div>
        <strong>R$ <?= number_format($item['quantidade']*$item['preco_unitario'],2,',','.') ?></strong>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="detail-total"><span>Total do Pedido</span><span style="color:var(--green)">R$ <?= number_format($selectedPedido['total'],2,',','.') ?></span></div>

    <a href="meus-pedidos.php" class="btn-view" style="display:inline-block;margin-top:1rem">← Voltar aos Pedidos</a>
    <?php if(in_array($selectedPedido['status'],['pendente','processando'])): ?>
    <form method="POST" style="display:inline-block;margin-left:0.8rem" onsubmit="return confirm('Cancelar este pedido?')">
      <input type="hidden" name="cancel_id" value="<?= $selectedPedido['id'] ?>">
      <button type="submit" class="btn-cancel">🗑️ Cancelar Pedido</button>
    </form>
    <?php endif; ?>
  </div>

  <?php else: ?>
  <!-- ORDER LIST -->
  <?php if(empty($pedidos)): ?>
  <div class="card">
    <div class="empty-state">
      <div class="icon">📭</div>
      <p style="font-size:1.1rem;font-weight:500;margin-bottom:0.5rem">Nenhum pedido ainda</p>
      <p>Comece a comprar na FarmaSync!</p>
      <br><a href="index.php" style="color:var(--green);font-weight:600">→ Ir às compras</a>
    </div>
  </div>
  <?php else: ?>
  <?php foreach($pedidos as $ped): ?>
  <div class="order-card">
    <div class="order-id">#<?= $ped['id'] ?></div>
    <div class="order-meta">
      <strong>Pedido realizado em <?= date('d/m/Y', strtotime($ped['created_at'])) ?></strong>
      <p>Total: R$ <?= number_format($ped['total'],2,',','.') ?> · <?= ucfirst($ped['status']) ?></p>
    </div>
    <div><span class="status-badge status-<?= $ped['status'] ?>"><?= ucfirst($ped['status']) ?></span></div>
    <div class="order-actions">
      <a href="?ver=<?= $ped['id'] ?>" class="btn-view">👁️ Ver</a>
      <?php if(in_array($ped['status'],['pendente','processando'])): ?>
      <form method="POST" onsubmit="return confirm('Cancelar este pedido?')">
        <input type="hidden" name="cancel_id" value="<?= $ped['id'] ?>">
        <button type="submit" class="btn-cancel">✕ Cancelar</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
