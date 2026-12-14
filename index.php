<?php
require_once 'includes/config.php';
require_once 'includes/variants.php';
$pageTitle = 'Shop';
$db = getDB();

$cat = $_GET['cat'] ?? 'all';
$q = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM products WHERE active=1";
$params = [];
if ($cat !== 'all') { $sql .= " AND category=?"; $params[] = $cat; }
if ($q !== '') { $sql .= " AND (name LIKE ? OR description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
$sql .= " ORDER BY name";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = $db->query("SELECT * FROM categories")->fetchAll();

// Variants loaded via getProductVariants() — DB first, then built-in defaults

// Add to bag with variant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn() || currentUser()['role'] !== 'Customer') {
        $_SESSION['pending_add'] = $_POST['product_id'] ?? '';
        flash('info', 'Please login as Customer to add items to your bag.');
        header('Location: login-customer.php');
        exit;
    }
    $pid = $_POST['product_id'] ?? '';
    $vid = $_POST['variant_id'] ?? '';
    $vlabel = trim($_POST['variant_label'] ?? '');
    $vimage = $_POST['variant_image'] ?? '';
    $stmt = $db->prepare("SELECT * FROM products WHERE id=? AND active=1");
    $stmt->execute([$pid]);
    $p = $stmt->fetch();
    if ($p && $p['stock'] > 0) {
        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        $cartKey = $pid . '|' . $vlabel;
        $found = false;
        foreach ($_SESSION['cart'] as &$it) {
            $key = ($it['product_id'] ?? '') . '|' . ($it['variant'] ?? '');
            if ($key === $cartKey) {
                if ($it['qty'] < $p['stock']) $it['qty']++;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $_SESSION['cart'][] = [
                'product_id' => $p['id'],
                'name' => $p['name'],
                'price' => (float)$p['price'],
                'qty' => 1,
                'image' => $vimage ?: $p['image'],
                'sku' => $p['sku'],
                'variant' => $vlabel ?: 'Default',
                'variant_id' => $vid,
            ];
        }
        flash('success', $p['name'] . ($vlabel ? " ($vlabel)" : '') . ' added to bag.');
    }
    header('Location: index.php' . ($cat!=='all'?'?cat='.urlencode($cat):''));
    exit;
}

// After login pending add
if (isLoggedIn() && currentUser()['role']==='Customer' && !empty($_SESSION['pending_add'])) {
    $pend = $_SESSION['pending_add'];
    unset($_SESSION['pending_add']);
    $pid = is_array($pend) ? ($pend['product_id'] ?? '') : $pend;
    $stmt = $db->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([$pid]);
    $p = $stmt->fetch();
    if ($p) {
        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        $_SESSION['cart'][] = [
            'product_id'=>$p['id'],'name'=>$p['name'],'price'=>(float)$p['price'],
            'qty'=>1,'image'=>$p['image'],'sku'=>$p['sku']
        ];
        flash('success', $p['name'].' added to bag.');
    }
}

require 'includes/header.php';
?>
<div class="container">
  <div class="hero-slide-wrap" id="heroSlideshow">
    <div class="hero-slide active" style="background-image:url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1400&h=600&fit=crop')"></div>
    <div class="hero-slide" style="background-image:url('https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=1400&h=600&fit=crop')"></div>
    <div class="hero-slide" style="background-image:url('https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=1400&h=600&fit=crop')"></div>
    <div class="hero-slide" style="background-image:url('https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=1400&h=600&fit=crop')"></div>
    <div class="hero-slide-overlay"></div>
    <div class="hero-slide-content">
      <div style="font-size:12px;letter-spacing:.08em;opacity:.9;margin-bottom:10px;">CLICKMART</div>
      <h1>Shop. Click. Delivered.</h1>
      <p>Browse the catalog, pick your design, and checkout in a few clicks — built for everyday shopping.</p>
      <?php if (!isLoggedIn()): ?>
        <a href="login-customer.php" class="btn" style="background:#fff;color:#1a3c34;font-weight:600;">Shop as Customer</a>
      <?php endif; ?>
    </div>
    <div class="hero-dots" id="heroDots"></div>
  </div>

  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
    <input type="text" name="q" class="form-control" style="max-width:260px;" placeholder="Search products..." value="<?= e($q) ?>">
    <select name="cat" class="form-control" style="max-width:180px;">
      <?php foreach ($categories as $c): ?>
        <option value="<?= e($c['id']) ?>" <?= $cat===$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Search</button>
  </form>

  <p id="products" style="color:var(--muted);margin-bottom:16px;"><strong><?= count($products) ?></strong> products — click to choose design / color</p>
  <div class="grid-products">
    <?php
    $productsJson = [];
    foreach ($products as $p):
      $vars = getProductVariants($db, $p['id'], $p['image'] ?? '');
      foreach ($vars as &$vv) {
        if (empty($vv['image'])) $vv['image'] = $p['image'];
      }
      unset($vv);
      $productsJson[$p['id']] = [
        'id'=>$p['id'],'name'=>$p['name'],'price'=>(float)$p['price'],
        'desc'=>$p['description'],'image'=>$p['image'],'sku'=>$p['sku'],
        'stock'=>(int)$p['stock'],'category'=>$p['category'],'variants'=>$vars
      ];
    ?>
      <div class="product-card" style="cursor:pointer;" onclick="openProductById('<?= e($p['id']) ?>')">
        <div class="product-img-wrap">
          <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" onerror="this.src='https://placehold.co/400x300/f0ebe3/1a3c34?text=<?= urlencode($p['name']) ?>'">
        </div>
        <div class="product-body">
          <div class="product-cat"><?= e($p['category']) ?></div>
          <div class="product-name"><?= e($p['name']) ?></div>
          <div style="font-size:13px;color:var(--muted);margin-bottom:10px;"><?= e(mb_strimwidth($p['description']??'',0,55,'...')) ?></div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <span class="product-price"><?= money($p['price']) ?></span>
            <?php if ($p['stock'] > 0): ?>
              <span class="btn btn-outline btn-sm" style="pointer-events:none;">View options</span>
            <?php else: ?>
              <span class="badge badge-danger">Out of stock</span>
            <?php endif; ?>
          </div>
          <?php if (count($vars)): ?>
            <div style="margin-top:10px;display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
              <?php foreach (array_slice($vars,0,5) as $v): ?>
                <span title="<?= e($v['label']) ?>" style="width:16px;height:16px;border-radius:50%;background:<?= e($v['color_hex']) ?>;border:2px solid #fff;box-shadow:0 0 0 1px #ccc;"></span>
              <?php endforeach; ?>
              <span style="font-size:11px;color:var(--muted);"><?= count($vars) ?> designs</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (!$products): ?>
    <p style="text-align:center;color:var(--muted);padding:40px;">No products found.</p>
  <?php endif; ?>
</div>

<script>
window.PRODUCTS = <?= json_encode($productsJson ?? new stdClass(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>

<div id="productModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:2000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px);">
  <div style="background:#fff;border-radius:20px;max-width:880px;width:100%;max-height:92vh;overflow:auto;box-shadow:0 24px 60px rgba(0,0,0,.28);">
    <div class="pm-grid" style="display:grid;grid-template-columns:1.05fr 1fr;gap:0;">
      <div style="background:linear-gradient(145deg,#f0ebe3,#e8f0e9);min-height:360px;position:relative;">
        <img id="pmImage" src="" alt="" style="width:100%;height:100%;object-fit:cover;min-height:360px;display:block;">
      </div>
      <div style="padding:32px;">
        <button type="button" onclick="closeProduct()" style="float:right;border:none;background:#f1f5f9;border-radius:10px;padding:8px 12px;cursor:pointer;font-size:16px;">✕</button>
        <div id="pmCat" style="font-size:11px;text-transform:uppercase;color:#6b7280;letter-spacing:.06em;font-weight:600;"></div>
        <h2 id="pmName" style="font-size:24px;margin:8px 0 10px;font-weight:700;"></h2>
        <div id="pmPrice" style="font-size:22px;font-weight:700;margin-bottom:14px;color:#1a3c34;"></div>
        <p id="pmDesc" style="font-size:14px;color:#6b7280;margin-bottom:20px;line-height:1.6;"></p>
        <div style="font-size:13px;font-weight:600;margin-bottom:10px;">Choose design / color</div>
        <div id="pmVariants" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;"></div>
        <div id="pmSelected" style="font-size:13px;color:#1a3c34;font-weight:500;margin-bottom:20px;padding:10px 14px;background:#f0f9f6;border-radius:10px;border:1px solid #d1fae5;"></div>
        <form method="post">
          <input type="hidden" name="product_id" id="pmPid">
          <input type="hidden" name="variant_id" id="pmVid">
          <input type="hidden" name="variant_label" id="pmVlabel">
          <input type="hidden" name="variant_image" id="pmVimage">
          <button type="submit" name="add_to_cart" class="btn btn-primary btn-block btn-lg" id="pmAddBtn" style="padding:14px;font-size:15px;border-radius:12px;">+ Add to bag</button>
        </form>
        <p style="font-size:12px;color:#6b7280;margin-top:14px;">Customer login required to order.</p>
      </div>
    </div>
  </div>
</div>
<style>
@media (max-width:700px){ .pm-grid { grid-template-columns: 1fr !important; } }
.var-chip {
  display:flex; align-items:center; gap:8px;
  padding:10px 14px; border:2px solid #e5e2d9; border-radius:12px;
  cursor:pointer; font-size:13px; font-weight:500; background:#fff;
  transition:.15s; font-family:inherit;
}
.var-chip:hover { border-color:#2d5a4a; transform:translateY(-1px); }
.var-chip.active { border-color:#1a3c34; background:#f0f9f6; box-shadow:0 0 0 1px #1a3c34; }
.var-dot { width:18px;height:18px;border-radius:50%;border:1px solid rgba(0,0,0,.12); flex-shrink:0; }
.product-img-wrap { overflow:hidden; }
.product-img-wrap img { transition: transform .35s ease; }
.product-card:hover .product-img-wrap img { transform: scale(1.05); }
</style>
<script>
(function(){
  var slides=document.querySelectorAll('.hero-slide');
  var dots=document.getElementById('heroDots');
  if(!dots||!slides.length) return;
  var i=0;
  slides.forEach(function(_,idx){
    var b=document.createElement('button');
    if(idx===0)b.classList.add('active');
    b.onclick=function(){go(idx)};
    dots.appendChild(b);
  });
  var btns=dots.querySelectorAll('button');
  function go(n){
    slides[i].classList.remove('active'); btns[i].classList.remove('active');
    i=n; slides[i].classList.add('active'); btns[i].classList.add('active');
  }
  setInterval(function(){go((i+1)%slides.length)},4500);
})();

function openProductById(id) {
  var p = window.PRODUCTS && window.PRODUCTS[id];
  if (!p) return;
  document.getElementById('pmName').textContent = p.name;
  document.getElementById('pmCat').textContent = p.category || '';
  document.getElementById('pmPrice').textContent = '₱' + Number(p.price).toFixed(2);
  document.getElementById('pmDesc').textContent = p.desc || '';
  document.getElementById('pmImage').src = p.image || '';
  document.getElementById('pmPid').value = p.id;
  document.getElementById('pmAddBtn').disabled = (p.stock <= 0);
  var wrap = document.getElementById('pmVariants');
  wrap.innerHTML = '';
  var variants = (p.variants && p.variants.length) ? p.variants : [
    {label:'Standard', color_hex:'#6b7280', image:p.image}
  ];
  variants.forEach(function(v, idx){
    var chip = document.createElement('button');
    chip.type = 'button';
    chip.className = 'var-chip' + (idx===0 ? ' active' : '');
    chip.innerHTML = '<span class="var-dot" style="background:'+ (v.color_hex||'#888') +'"></span><span>'+ (v.label||'Option') +'</span>';
    chip.onclick = function(){
      wrap.querySelectorAll('.var-chip').forEach(function(c){ c.classList.remove('active'); });
      chip.classList.add('active');
      selectVariant(v, p);
    };
    wrap.appendChild(chip);
  });
  selectVariant(variants[0], p);
  document.getElementById('productModal').style.display = 'flex';
}
function selectVariant(v, p) {
  document.getElementById('pmVid').value = v.id || '';
  document.getElementById('pmVlabel').value = v.label || 'Default';
  var img = v.image || (p && p.image) || '';
  document.getElementById('pmVimage').value = img;
  if (img) document.getElementById('pmImage').src = img;
  document.getElementById('pmSelected').textContent = 'Selected design: ' + (v.label || 'Default');
}
function closeProduct() {
  document.getElementById('productModal').style.display = 'none';
}
document.getElementById('productModal').addEventListener('click', function(e){
  if (e.target === this) closeProduct();
});
</script>

<?php require 'includes/footer.php'; ?>
