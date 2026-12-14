<?php
require_once 'includes/config.php';
$pageTitle = 'Bag';

// Viewing cart ok without login, but actions need login
if ($_SERVER['REQUEST_METHOD']==='POST') {
    requireCustomer();
    if (isset($_POST['update'])) {
        foreach ($_POST['qty']??[] as $pid=>$qty) {
            $qty = max(0,(int)$qty);
            foreach ($_SESSION['cart']??[] as $i=>&$it) {
                if ($it['product_id']===$pid) {
                    if ($qty===0) unset($_SESSION['cart'][$i]); else $it['qty']=$qty;
                }
            }
        }
        $_SESSION['cart'] = array_values($_SESSION['cart']??[]);
    }
    if (isset($_POST['remove'])) {
        $_SESSION['cart'] = array_values(array_filter($_SESSION['cart']??[], fn($i)=>$i['product_id']!==$_POST['remove']));
    }
    header('Location: cart.php'); exit;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart']=[];
$subtotal = 0;
foreach ($_SESSION['cart'] as $it) $subtotal += $it['price']*$it['qty'];

require 'includes/header.php';
?>
<div class="container" style="max-width:800px;">
  <h1 style="font-size:28px;margin-bottom:24px;">Your bag</h1>
  <?php if (empty($_SESSION['cart'])): ?>
    <div class="card" style="text-align:center;padding:40px;">
      <p style="color:var(--muted);margin-bottom:16px;">Your bag is empty.</p>
      <a href="index.php" class="btn btn-primary">Continue shopping</a>
    </div>
  <?php else: ?>
    <?php if (!isLoggedIn() || currentUser()['role']!=='Customer'): ?>
      <div class="alert alert-info">Please <a href="login-customer.php">login as Customer</a> to update bag or checkout.</div>
    <?php endif; ?>
    <form method="post">
      <div class="card">
        <?php foreach ($_SESSION['cart'] as $item): ?>
          <div style="display:flex;gap:14px;align-items:center;padding:12px 0;border-bottom:1px solid var(--border);">
            <img src="<?= e($item['image']) ?>" style="width:64px;height:64px;object-fit:cover;border-radius:8px;background:#f0ebe3;" onerror="this.style.display='none'">
            <div style="flex:1;"><strong><?= e($item['name']) ?></strong><?php if (!empty($item['variant'])): ?><div style="font-size:12px;color:var(--primary);"><?= e($item['variant']) ?></div><?php endif; ?><div style="font-size:13px;color:var(--muted);"><?= money($item['price']) ?> each</div></div>
            <input type="number" name="qty[<?= e($item['product_id']) ?>]" value="<?= (int)$item['qty'] ?>" min="0" class="form-control" style="width:70px;" <?= (!isLoggedIn()||currentUser()['role']!=='Customer')?'disabled':'' ?>>
            <strong style="min-width:70px;text-align:right;"><?= money($item['price']*$item['qty']) ?></strong>
            <?php if (isLoggedIn()&&currentUser()['role']==='Customer'): ?>
              <button type="submit" name="remove" value="<?= e($item['product_id']) ?>" class="btn btn-outline btn-sm">✕</button>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (isLoggedIn()&&currentUser()['role']==='Customer'): ?>
        <button type="submit" name="update" class="btn btn-outline btn-sm" style="margin-top:10px;">Update bag</button>
      <?php endif; ?>
    </form>
    <div class="card" style="margin-top:20px;">
      <div style="display:flex;justify-content:space-between;margin-bottom:12px;"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
      <?php if (isLoggedIn()&&currentUser()['role']==='Customer'): ?>
        <a href="checkout.php" class="btn btn-primary btn-block btn-lg">Proceed to checkout</a>
      <?php else: ?>
        <a href="login-customer.php" class="btn btn-primary btn-block btn-lg">Login to checkout</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
