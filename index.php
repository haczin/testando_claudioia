<?php
require_once 'includes/db.php';
$db = getDB();

// Handle cart in session
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Search
$search = $_GET['search'] ?? '';
$categoria = $_GET['categoria'] ?? '';

$sql = "SELECT * FROM produtos WHERE ativo=1";
$params = [];
if ($search) { $sql .= " AND (nome LIKE ? OR descricao LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($categoria) { $sql .= " AND categoria=?"; $params[] = $categoria; }
$stmt = $db->prepare($sql); $stmt->execute($params);
$produtos = $stmt->fetchAll();

$categorias = $db->query("SELECT DISTINCT categoria FROM produtos WHERE ativo=1 ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);

$cartCount = array_sum(array_column($_SESSION['cart'], 'qty'));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FarmaSync – Sua Farmácia Digital</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root {
    --green: #00C896;
    --green-dark: #009E75;
    --green-light: #E8FBF5;
    --navy: #0D1F2D;
    --navy-mid: #1A3345;
    --slate: #4A6274;
    --white: #FFFFFF;
    --gray: #F4F7F9;
    --border: #E2EBF0;
    --red: #FF4757;
    --amber: #FFA502;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'DM Sans',sans-serif; background:var(--gray); color:var(--navy); min-height:100vh; }

/* HEADER */
header {
    background:var(--navy);
    padding:0 2rem;
    position:sticky; top:0; z-index:100;
    box-shadow:0 2px 20px rgba(0,0,0,0.3);
}
.header-inner { max-width:1400px; margin:auto; display:flex; align-items:center; gap:2rem; height:70px; }
.logo { font-family:'Syne',sans-serif; font-size:1.6rem; font-weight:800; color:var(--white); text-decoration:none; display:flex; align-items:center; gap:0.5rem; }
.logo span { color:var(--green); }
.logo-icon { width:36px; height:36px; background:var(--green); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; }
.search-bar { flex:1; display:flex; gap:0; }
.search-bar input { width:100%; padding:0.65rem 1.2rem; border:none; border-radius:8px 0 0 8px; font-size:0.95rem; background:var(--navy-mid); color:var(--white); outline:none; }
.search-bar input::placeholder { color:#8FA8BB; }
.search-bar button { padding:0.65rem 1.2rem; background:var(--green); color:var(--white); border:none; border-radius:0 8px 8px 0; cursor:pointer; font-size:1rem; transition:background 0.2s; }
.search-bar button:hover { background:var(--green-dark); }
.header-actions { display:flex; align-items:center; gap:1rem; }
.btn-ghost { background:none; border:1.5px solid rgba(255,255,255,0.2); color:var(--white); padding:0.5rem 1rem; border-radius:8px; cursor:pointer; font-size:0.85rem; text-decoration:none; display:flex; align-items:center; gap:0.4rem; transition:all 0.2s; white-space:nowrap; }
.btn-ghost:hover { border-color:var(--green); color:var(--green); }
.btn-green { background:var(--green); color:var(--white); border:none; padding:0.5rem 1.2rem; border-radius:8px; cursor:pointer; font-size:0.85rem; text-decoration:none; display:flex; align-items:center; gap:0.4rem; font-weight:600; transition:background 0.2s; white-space:nowrap; }
.btn-green:hover { background:var(--green-dark); }
.cart-btn { position:relative; }
.cart-badge { position:absolute; top:-6px; right:-6px; background:var(--red); color:white; border-radius:50%; width:18px; height:18px; font-size:0.65rem; display:flex; align-items:center; justify-content:center; font-weight:700; }
.welcome-pill { background:rgba(0,200,150,0.15); border:1px solid rgba(0,200,150,0.3); color:var(--green); padding:0.3rem 0.8rem; border-radius:20px; font-size:0.8rem; font-weight:500; }

/* HERO */
.hero { background:linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 60%, #0A3D2E 100%); padding:4rem 2rem; position:relative; overflow:hidden; }
.hero::before { content:''; position:absolute; top:-50%; right:-10%; width:600px; height:600px; background:radial-gradient(circle, rgba(0,200,150,0.12) 0%, transparent 70%); border-radius:50%; }
.hero-inner { max-width:1400px; margin:auto; display:grid; grid-template-columns:1fr 1fr; gap:4rem; align-items:center; position:relative; }
.hero h1 { font-family:'Syne',sans-serif; font-size:3rem; font-weight:800; color:var(--white); line-height:1.1; margin-bottom:1rem; }
.hero h1 em { color:var(--green); font-style:normal; }
.hero p { color:#8FA8BB; font-size:1.05rem; line-height:1.6; margin-bottom:2rem; }
.hero-stats { display:flex; gap:2rem; }
.stat { text-align:center; }
.stat-num { font-family:'Syne',sans-serif; font-size:1.8rem; font-weight:800; color:var(--green); }
.stat-label { font-size:0.75rem; color:#8FA8BB; text-transform:uppercase; letter-spacing:0.05em; }
.hero-visual { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
.hero-card { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:16px; padding:1.5rem; text-align:center; backdrop-filter:blur(10px); transition:transform 0.3s; }
.hero-card:hover { transform:translateY(-4px); }
.hero-card .icon { font-size:2.5rem; margin-bottom:0.5rem; }
.hero-card p { color:rgba(255,255,255,0.7); font-size:0.85rem; }
.hero-card strong { color:white; font-family:'Syne',sans-serif; display:block; margin-bottom:0.2rem; }

/* CONTENT */
.content { max-width:1400px; margin:0 auto; padding:2rem; }

/* CATEGORIES */
.section-title { font-family:'Syne',sans-serif; font-size:1.5rem; font-weight:700; color:var(--navy); margin-bottom:1.2rem; }
.cat-grid { display:flex; gap:0.8rem; flex-wrap:wrap; margin-bottom:2.5rem; }
.cat-btn { padding:0.5rem 1rem; border-radius:20px; border:1.5px solid var(--border); background:white; cursor:pointer; font-size:0.85rem; text-decoration:none; color:var(--slate); transition:all 0.2s; }
.cat-btn:hover, .cat-btn.active { background:var(--green); border-color:var(--green); color:white; }

/* PRODUCTS */
.products-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:1.2rem; }
.product-card { background:white; border-radius:16px; overflow:hidden; border:1px solid var(--border); transition:all 0.3s; cursor:pointer; }
.product-card:hover { box-shadow:0 8px 30px rgba(0,0,0,0.12); transform:translateY(-3px); }
.product-img { background:linear-gradient(135deg, var(--green-light), #E0F8F0); height:160px; display:flex; align-items:center; justify-content:center; font-size:4rem; position:relative; }
.product-badge { position:absolute; top:10px; right:10px; background:var(--green); color:white; padding:0.2rem 0.6rem; border-radius:10px; font-size:0.7rem; font-weight:600; }
.product-info { padding:1rem; }
.product-cat { font-size:0.72rem; color:var(--green); font-weight:600; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:0.3rem; }
.product-name { font-family:'Syne',sans-serif; font-weight:700; font-size:0.95rem; margin-bottom:0.4rem; line-height:1.3; }
.product-desc { font-size:0.8rem; color:var(--slate); margin-bottom:0.8rem; line-height:1.4; }
.product-footer { display:flex; align-items:center; justify-content:space-between; }
.product-price { font-family:'Syne',sans-serif; font-size:1.2rem; font-weight:800; color:var(--navy); }
.product-price small { font-size:0.7rem; font-weight:400; color:var(--slate); }
.add-btn { background:var(--green); color:white; border:none; width:36px; height:36px; border-radius:8px; cursor:pointer; font-size:1.1rem; display:flex; align-items:center; justify-content:center; transition:background 0.2s; }
.add-btn:hover { background:var(--green-dark); }
.out-stock { color:var(--red); font-size:0.75rem; font-weight:500; }

/* TOAST */
.toast { position:fixed; bottom:2rem; right:2rem; background:var(--navy); color:white; padding:1rem 1.5rem; border-radius:12px; font-size:0.9rem; z-index:1000; display:flex; align-items:center; gap:0.7rem; box-shadow:0 8px 30px rgba(0,0,0,0.3); transform:translateY(100px); opacity:0; transition:all 0.3s; }
.toast.show { transform:translateY(0); opacity:1; }
.toast-icon { color:var(--green); font-size:1.2rem; }

/* MODAL */
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:200; display:none; align-items:center; justify-content:center; backdrop-filter:blur(4px); }
.modal-overlay.open { display:flex; }
.modal { background:white; border-radius:20px; padding:2.5rem; max-width:500px; width:90%; max-height:90vh; overflow-y:auto; animation:slideUp 0.3s ease; }
@keyframes slideUp { from { transform:translateY(30px); opacity:0; } to { transform:translateY(0); opacity:1; } }
.modal h2 { font-family:'Syne',sans-serif; font-size:1.5rem; margin-bottom:1.5rem; color:var(--navy); }
.form-group { margin-bottom:1.2rem; }
.form-group label { display:block; font-size:0.85rem; font-weight:500; color:var(--slate); margin-bottom:0.4rem; }
.form-group input, .form-group select, .form-group textarea { width:100%; padding:0.75rem 1rem; border:1.5px solid var(--border); border-radius:10px; font-size:0.9rem; font-family:'DM Sans',sans-serif; outline:none; transition:border-color 0.2s; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:var(--green); }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
.modal-actions { display:flex; gap:0.8rem; margin-top:1.5rem; }
.btn-cancel { flex:1; padding:0.75rem; background:var(--gray); border:none; border-radius:10px; cursor:pointer; font-size:0.9rem; color:var(--slate); }
.btn-submit { flex:2; padding:0.75rem; background:var(--green); color:white; border:none; border-radius:10px; cursor:pointer; font-size:0.9rem; font-weight:600; transition:background 0.2s; }
.btn-submit:hover { background:var(--green-dark); }
.error-msg { color:var(--red); font-size:0.82rem; margin-top:0.3rem; }
.tabs { display:flex; gap:0; margin-bottom:1.5rem; border:1.5px solid var(--border); border-radius:10px; overflow:hidden; }
.tab { flex:1; padding:0.7rem; text-align:center; cursor:pointer; font-size:0.9rem; border:none; background:white; transition:all 0.2s; }
.tab.active { background:var(--green); color:white; font-weight:600; }

/* CART SIDEBAR */
.cart-sidebar { position:fixed; right:0; top:0; height:100vh; width:380px; background:white; z-index:300; box-shadow:-10px 0 40px rgba(0,0,0,0.15); transform:translateX(100%); transition:transform 0.3s; overflow-y:auto; }
.cart-sidebar.open { transform:translateX(0); }
.cart-header { background:var(--navy); padding:1.5rem; display:flex; align-items:center; justify-content:space-between; }
.cart-header h3 { font-family:'Syne',sans-serif; color:white; font-size:1.2rem; }
.close-btn { background:none; border:none; color:white; font-size:1.4rem; cursor:pointer; opacity:0.7; }
.close-btn:hover { opacity:1; }
.cart-items { padding:1.5rem; flex:1; }
.cart-item { display:flex; gap:1rem; align-items:center; padding:1rem 0; border-bottom:1px solid var(--border); }
.cart-item-icon { width:50px; height:50px; background:var(--green-light); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.5rem; flex-shrink:0; }
.cart-item-info { flex:1; }
.cart-item-info strong { font-size:0.9rem; display:block; margin-bottom:0.2rem; }
.cart-item-info span { font-size:0.8rem; color:var(--slate); }
.cart-item-qty { display:flex; align-items:center; gap:0.5rem; }
.qty-btn { width:28px; height:28px; border-radius:6px; border:1.5px solid var(--border); background:white; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; }
.qty-btn:hover { border-color:var(--green); color:var(--green); }
.cart-footer { padding:1.5rem; border-top:2px solid var(--border); background:var(--gray); }
.cart-total { display:flex; justify-content:space-between; font-family:'Syne',sans-serif; font-size:1.2rem; font-weight:700; margin-bottom:1rem; }
.btn-checkout { width:100%; padding:1rem; background:var(--green); color:white; border:none; border-radius:12px; cursor:pointer; font-size:1rem; font-weight:700; font-family:'Syne',sans-serif; transition:background 0.2s; }
.btn-checkout:hover { background:var(--green-dark); }
.cart-empty { text-align:center; padding:3rem 1rem; color:var(--slate); }
.cart-empty .icon { font-size:4rem; margin-bottom:1rem; }
.overlay-bg { position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:250; display:none; }
.overlay-bg.open { display:block; }

/* USER PANEL */
.user-panel { background:white; border-radius:16px; padding:1.5rem; margin-bottom:2rem; border:1px solid var(--border); display:flex; align-items:center; gap:1.5rem; }
.user-avatar { width:60px; height:60px; background:linear-gradient(135deg, var(--green), var(--green-dark)); border-radius:50%; display:flex; align-items:center; justify-content:center; font-family:'Syne',sans-serif; font-size:1.4rem; font-weight:800; color:white; flex-shrink:0; }
.user-info h3 { font-family:'Syne',sans-serif; font-size:1.1rem; margin-bottom:0.2rem; }
.user-info p { color:var(--slate); font-size:0.85rem; }
.user-actions { margin-left:auto; display:flex; gap:0.8rem; }
.btn-sm { padding:0.4rem 0.8rem; border-radius:8px; font-size:0.82rem; cursor:pointer; text-decoration:none; border:1.5px solid var(--border); background:white; color:var(--slate); transition:all 0.2s; }
.btn-sm:hover { border-color:var(--green); color:var(--green); }
.btn-sm.danger:hover { border-color:var(--red); color:var(--red); }

/* ORDERS */
.orders-section { background:white; border-radius:16px; border:1px solid var(--border); overflow:hidden; margin-top:2rem; }
.orders-title { font-family:'Syne',sans-serif; font-size:1.1rem; padding:1.2rem 1.5rem; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
.order-row { padding:1rem 1.5rem; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:1rem; }
.order-row:last-child { border-bottom:none; }
.order-id { font-family:'Syne',sans-serif; font-weight:700; color:var(--green); }
.status-badge { padding:0.2rem 0.7rem; border-radius:20px; font-size:0.75rem; font-weight:600; text-transform:uppercase; }
.status-pendente { background:#FFF3CD; color:#856404; }
.status-processando { background:#CCE5FF; color:#004085; }
.status-enviado { background:#D4EDDA; color:#155724; }
.status-entregue { background:#D1ECF1; color:#0C5460; }
.status-cancelado { background:#F8D7DA; color:#721C24; }

/* FOOTER */
footer { background:var(--navy); color:#8FA8BB; text-align:center; padding:2rem; margin-top:4rem; font-size:0.85rem; }
footer strong { color:var(--green); }

/* RESPONSIVE */
@media(max-width:768px) {
    .hero-inner { grid-template-columns:1fr; }
    .hero-visual { display:none; }
    .hero h1 { font-size:2rem; }
    .form-row { grid-template-columns:1fr; }
    .cart-sidebar { width:100%; }
    .header-inner { gap:0.8rem; }
    .logo { font-size:1.2rem; }
}
</style>
</head>
<body>

<!-- HEADER -->
<header>
  <div class="header-inner">
    <a class="logo" href="index.php">
      <div class="logo-icon">💊</div>
      Farma<span>Sync</span>
    </a>
    <form class="search-bar" method="GET">
      <input type="text" name="search" placeholder="Buscar medicamentos, vitaminas..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit">🔍</button>
    </form>
    <div class="header-actions">
      <?php if(isset($_SESSION['usuario'])): ?>
        <span class="welcome-pill">👋 <?= htmlspecialchars(explode(' ', $_SESSION['usuario']['nome'])[0]) ?></span>
        <a href="minha-conta.php" class="btn-ghost">👤 Conta</a>
        <a href="logout.php" class="btn-ghost">Sair</a>
      <?php else: ?>
        <button class="btn-ghost" onclick="openModal('login')">Entrar</button>
        <button class="btn-green" onclick="openModal('register')">Cadastrar</button>
      <?php endif; ?>
      <button class="btn-ghost cart-btn" onclick="toggleCart()">
        🛒 Carrinho
        <?php if($cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
      </button>
    </div>
  </div>
</header>

<!-- HERO -->
<div class="hero">
  <div class="hero-inner">
    <div>
      <h1>Saúde e bem-estar<br>ao seu <em>alcance</em></h1>
      <p>Medicamentos, vitaminas e produtos de saúde com entrega rápida e segura. Cuide de quem você ama com a FarmaSync.</p>
      <div class="hero-stats">
        <div class="stat"><div class="stat-num">500+</div><div class="stat-label">Produtos</div></div>
        <div class="stat"><div class="stat-num">24h</div><div class="stat-label">Entrega</div></div>
        <div class="stat"><div class="stat-num">100%</div><div class="stat-label">Seguro</div></div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card"><div class="icon">💊</div><strong>Medicamentos</strong><p>Genéricos e de marca</p></div>
      <div class="hero-card"><div class="icon">🌿</div><strong>Vitaminas</strong><p>Suplementos naturais</p></div>
      <div class="hero-card"><div class="icon">🏥</div><strong>Receita Digital</strong><p>Upload facilitado</p></div>
      <div class="hero-card"><div class="icon">🚚</div><strong>Entrega Rápida</strong><p>Em até 24 horas</p></div>
    </div>
  </div>
</div>

<!-- CONTENT -->
<div class="content">

  <?php if(isset($_SESSION['usuario'])): ?>
  <!-- USER WELCOME PANEL -->
  <div class="user-panel">
    <div class="user-avatar"><?= strtoupper(substr($_SESSION['usuario']['nome'], 0, 1)) ?></div>
    <div class="user-info">
      <h3>Olá, <?= htmlspecialchars($_SESSION['usuario']['nome']) ?>! 👋</h3>
      <p>Bem-vindo(a) de volta à FarmaSync – sua saúde em boas mãos.</p>
    </div>
    <div class="user-actions">
      <a href="minha-conta.php" class="btn-sm">⚙️ Minha Conta</a>
      <a href="meus-pedidos.php" class="btn-sm">📦 Meus Pedidos</a>
    </div>
  </div>
  <?php endif; ?>

  <?php if(isset($_GET['msg'])): ?>
  <div style="background:var(--green-light); border:1px solid var(--green); color:var(--green-dark); padding:1rem 1.5rem; border-radius:12px; margin-bottom:1.5rem;">
    ✅ <?= htmlspecialchars($_GET['msg']) ?>
  </div>
  <?php endif; ?>

  <!-- CATEGORIAS -->
  <h2 class="section-title">🗂️ Categorias</h2>
  <div class="cat-grid">
    <a href="index.php" class="cat-btn <?= !$categoria && !$search ? 'active' : '' ?>">Todos</a>
    <?php foreach($categorias as $cat): ?>
    <a href="?categoria=<?= urlencode($cat) ?>" class="cat-btn <?= $categoria===$cat ? 'active' : '' ?>"><?= htmlspecialchars($cat) ?></a>
    <?php endforeach; ?>
  </div>

  <!-- PRODUTOS -->
  <h2 class="section-title">
    💊 <?= $search ? "Resultados para \"$search\"" : ($categoria ?: 'Todos os Produtos') ?>
    <small style="font-size:0.85rem;font-weight:400;color:var(--slate);">(<?= count($produtos) ?> itens)</small>
  </h2>

  <?php if(empty($produtos)): ?>
  <div style="text-align:center;padding:4rem;color:var(--slate);">
    <div style="font-size:4rem;margin-bottom:1rem;">🔍</div>
    <p>Nenhum produto encontrado.</p>
  </div>
  <?php else: ?>
  <div class="products-grid">
    <?php foreach($produtos as $p): ?>
    <div class="product-card">
      <div class="product-img">
        <?= $p['imagem'] ?>
        <?php if($p['estoque'] <= 10 && $p['estoque'] > 0): ?>
        <span class="product-badge">Últimas unidades</span>
        <?php endif; ?>
      </div>
      <div class="product-info">
        <div class="product-cat"><?= htmlspecialchars($p['categoria']) ?></div>
        <div class="product-name"><?= htmlspecialchars($p['nome']) ?></div>
        <div class="product-desc"><?= htmlspecialchars($p['descricao']) ?></div>
        <div class="product-footer">
          <div class="product-price">
            <small>R$</small><?= number_format($p['preco'], 2, ',', '.') ?>
          </div>
          <?php if($p['estoque'] > 0): ?>
          <button class="add-btn" onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes($p['nome']) ?>', <?= $p['preco'] ?>, '<?= $p['imagem'] ?>')">+</button>
          <?php else: ?>
          <span class="out-stock">Esgotado</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- CART SIDEBAR -->
<div class="overlay-bg" id="overlayBg" onclick="toggleCart()"></div>
<div class="cart-sidebar" id="cartSidebar">
  <div class="cart-header">
    <h3>🛒 Meu Carrinho</h3>
    <button class="close-btn" onclick="toggleCart()">✕</button>
  </div>
  <div id="cartItems" class="cart-items"></div>
  <div class="cart-footer" id="cartFooter" style="display:none">
    <div class="cart-total"><span>Total:</span><span id="cartTotal">R$ 0,00</span></div>
    <button class="btn-checkout" onclick="checkout()">Finalizar Pedido →</button>
  </div>
</div>

<!-- MODAL AUTH -->
<div class="modal-overlay" id="authModal">
  <div class="modal">
    <div class="tabs">
      <button class="tab" id="tab-login" onclick="switchTab('login')">Entrar</button>
      <button class="tab" id="tab-register" onclick="switchTab('register')">Cadastrar</button>
    </div>

    <!-- LOGIN FORM -->
    <div id="form-login">
      <h2>Bem-vindo de volta! 👋</h2>
      <form method="POST" action="auth.php">
        <input type="hidden" name="action" value="login">
        <div class="form-group">
          <label>E-mail</label>
          <input type="email" name="email" placeholder="seu@email.com" required>
        </div>
        <div class="form-group">
          <label>Senha</label>
          <input type="password" name="senha" placeholder="••••••••" required>
        </div>
        <?php if(isset($_GET['error'])): ?>
        <div class="error-msg">❌ <?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        <div class="modal-actions">
          <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
          <button type="submit" class="btn-submit">Entrar →</button>
        </div>
      </form>
    </div>

    <!-- REGISTER FORM -->
    <div id="form-register" style="display:none">
      <h2>Criar conta gratuita 🎉</h2>
      <form method="POST" action="auth.php">
        <input type="hidden" name="action" value="register">
        <div class="form-group">
          <label>Nome completo</label>
          <input type="text" name="nome" placeholder="Seu nome completo" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>E-mail</label>
            <input type="email" name="email" placeholder="seu@email.com" required>
          </div>
          <div class="form-group">
            <label>Telefone</label>
            <input type="tel" name="telefone" placeholder="(11) 99999-9999">
          </div>
        </div>
        <div class="form-group">
          <label>Endereço</label>
          <input type="text" name="endereco" placeholder="Rua, número, bairro">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Cidade</label>
            <input type="text" name="cidade" placeholder="Sua cidade">
          </div>
          <div class="form-group">
            <label>CEP</label>
            <input type="text" name="cep" placeholder="00000-000">
          </div>
        </div>
        <div class="form-group">
          <label>Senha</label>
          <input type="password" name="senha" placeholder="Mínimo 6 caracteres" minlength="6" required>
        </div>
        <?php if(isset($_GET['reg_error'])): ?>
        <div class="error-msg">❌ <?= htmlspecialchars($_GET['reg_error']) ?></div>
        <?php endif; ?>
        <div class="modal-actions">
          <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
          <button type="submit" class="btn-submit">Criar Conta 🎉</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"><span class="toast-icon">✅</span><span id="toastMsg"></span></div>

<footer>
  <strong>FarmaSync</strong> – Sua farmácia digital de confiança · © 2024 · Todos os direitos reservados
</footer>

<script>
// CART
let cart = <?= json_encode(array_values($_SESSION['cart'] ?? [])) ?>;

function addToCart(id, nome, preco, icone) {
  const existing = cart.find(i => i.id == id);
  if (existing) { existing.qty++; }
  else { cart.push({id, nome, preco, icone, qty:1}); }
  saveCart();
  showToast('➕ ' + nome + ' adicionado ao carrinho!');
  renderCart();
}

function saveCart() {
  fetch('cart-action.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify(cart)
  });
  const total = cart.reduce((s,i) => s + i.qty, 0);
  document.querySelectorAll('.cart-badge').forEach(b => { b.textContent = total; b.style.display = total > 0 ? 'flex' : 'none'; });
}

function renderCart() {
  const container = document.getElementById('cartItems');
  const footer = document.getElementById('cartFooter');
  if (!cart.length) {
    container.innerHTML = '<div class="cart-empty"><div class="icon">🛒</div><p>Seu carrinho está vazio</p></div>';
    footer.style.display = 'none'; return;
  }
  footer.style.display = 'block';
  let total = 0;
  container.innerHTML = cart.map(item => {
    total += item.preco * item.qty;
    return `<div class="cart-item">
      <div class="cart-item-icon">${item.icone}</div>
      <div class="cart-item-info">
        <strong>${item.nome}</strong>
        <span>R$ ${(item.preco * item.qty).toFixed(2).replace('.',',')}</span>
      </div>
      <div class="cart-item-qty">
        <button class="qty-btn" onclick="changeQty(${item.id},-1)">−</button>
        <span>${item.qty}</span>
        <button class="qty-btn" onclick="changeQty(${item.id},1)">+</button>
      </div>
    </div>`;
  }).join('');
  document.getElementById('cartTotal').textContent = 'R$ ' + total.toFixed(2).replace('.',',');
}

function changeQty(id, delta) {
  const item = cart.find(i => i.id == id);
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) cart = cart.filter(i => i.id != id);
  saveCart(); renderCart();
}

function toggleCart() {
  document.getElementById('cartSidebar').classList.toggle('open');
  document.getElementById('overlayBg').classList.toggle('open');
  renderCart();
}

function checkout() {
  <?php if(!isset($_SESSION['usuario'])): ?>
  alert('Por favor, faça login para finalizar seu pedido.');
  toggleCart();
  openModal('login');
  <?php else: ?>
  window.location.href = 'checkout.php';
  <?php endif; ?>
}

// MODAL
function openModal(tab) {
  document.getElementById('authModal').classList.add('open');
  switchTab(tab);
}
function closeModal() { document.getElementById('authModal').classList.remove('open'); }
function switchTab(tab) {
  document.getElementById('form-login').style.display = tab==='login' ? '' : 'none';
  document.getElementById('form-register').style.display = tab==='register' ? '' : 'none';
  document.getElementById('tab-login').classList.toggle('active', tab==='login');
  document.getElementById('tab-register').classList.toggle('active', tab==='register');
}

// TOAST
function showToast(msg) {
  const t = document.getElementById('toast');
  document.getElementById('toastMsg').textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3000);
}

// Auto open modal
<?php if(isset($_GET['error']) || isset($_GET['open']) && $_GET['open']==='login'): ?>
document.addEventListener('DOMContentLoaded', () => openModal('login'));
<?php endif; ?>
<?php if(isset($_GET['reg_error'])): ?>
document.addEventListener('DOMContentLoaded', () => openModal('register'));
<?php endif; ?>
<?php if(isset($_GET['msg'])): ?>
document.addEventListener('DOMContentLoaded', () => showToast('✅ <?= addslashes($_GET['msg']) ?>'));
<?php endif; ?>

renderCart();
</script>
</body>
</html>
