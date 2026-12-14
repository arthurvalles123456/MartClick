<?php
require_once 'includes/config.php';
requireCustomer();
$pageTitle = 'Checkout';
if (empty($_SESSION['cart'])) { header('Location: cart.php'); exit; }

$user = currentUser();
$db = getDB();
$error = '';
$subtotal = 0;
foreach ($_SESSION['cart'] as $it) $subtotal += $it['price']*$it['qty'];

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['place_order'])) {
    $name = trim($_POST['full_name']??'');
    $email = trim($_POST['email']??'');
    $phone = trim($_POST['phone']??'');
    $street = trim($_POST['street']??'');
    $city = trim($_POST['city']??'');
    $ship = $_POST['shipping']??'Standard';
    $pay = $_POST['payment']??'Card';
    $promo = strtoupper(trim($_POST['promo']??''));
    $card = preg_replace('/\s+/','', $_POST['card_number']??'');
    $cvv = $_POST['cvv']??'';

    $discount = 0;
    if ($promo) {
        $st = $db->prepare("SELECT * FROM promotions WHERE code=? AND active=1");
        $st->execute([$promo]);
        $pr = $st->fetch();
        if ($pr && $pr['type']==='percent') $discount = round($subtotal*($pr['value']/100),2);
    }
    $shipping = ($ship==='Express') ? 12 : ($subtotal >= 100 ? 0 : 50);
    $tax = round(($subtotal-$discount)*0.08, 2);
    $total = round($subtotal-$discount+$shipping+$tax, 2);

    if ($pay==='Card' && (strlen($card)<12 || strlen($cvv)<3)) {
        $error = 'Enter valid card details to continue.';
    }

    foreach ($_SESSION['cart'] as $it) {
        $st = $db->prepare("SELECT stock,name FROM products WHERE id=?");
        $st->execute([$it['product_id']]);
        $p = $st->fetch();
        if (!$p || $p['stock'] < $it['qty']) { $error = 'Insufficient stock for '.($p['name']??$it['name']); break; }
    }

    if (!$error) {
        try {
            $db->beginTransaction();
            $last = $db->query("SELECT id FROM orders ORDER BY id DESC LIMIT 1")->fetch();
            $num = $last ? (int)preg_replace('/\D/','',$last['id'])+1 : 20001;
            $orderId = 'FW-'.$num;
            $now = date('Y-m-d H:i:s');
            $addr = json_encode(['fullName'=>$name,'email'=>$email,'phone'=>$phone,'street'=>$street,'city'=>$city]);

            // Card / GCash / COD — for demo, mark Paid if Card or GCash; COD stays Pending until delivery
            $payStatus = in_array($pay, ['Card','GCash']) ? 'Paid' : 'Pending';
            $status = $payStatus==='Paid' ? 'Paid' : 'Pending Payment';

            $db->prepare("INSERT INTO orders (id,customer_id,customer_name,customer_email,subtotal,discount,shipping,tax,total,status,payment_status,payment_method,shipping_method,promo_code,shipping_address,created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$orderId,$user['id'],$name,$email,$subtotal,$discount,$shipping,$tax,$total,$status,$payStatus,$pay,$ship,$promo?:null,$addr,$now]);

            $ins = $db->prepare("INSERT INTO order_items (order_id,product_id,name,qty,price) VALUES (?,?,?,?,?)");
            $up = $db->prepare("UPDATE products SET stock=stock-? WHERE id=?");
            $gs = $db->prepare("SELECT stock,name FROM products WHERE id=?");
            $aud = $db->prepare("INSERT INTO inventory_audit (product_id,product_name,type,qty_change,stock_after,user_name,reason,created_at) VALUES (?,?,?,?,?,?,?,?)");

            foreach ($_SESSION['cart'] as $it) {
                $ins->execute([$orderId,$it['product_id'],$it['name'],$it['qty'],$it['price']]);
                if ($payStatus==='Paid') {
                    $up->execute([$it['qty'],$it['product_id']]);
                    $gs->execute([$it['product_id']]);
                    $p = $gs->fetch();
                    $aud->execute([$it['product_id'],$p['name'],'Sale',-$it['qty'],max(0,(int)$p['stock']),'System',"Order $orderId confirmed",$now]);
                }
            }
            $db->commit();
            $_SESSION['cart'] = [];
            flash('success', "Order $orderId placed successfully!");
            header('Location: account.php?ordered='.urlencode($orderId));
            exit;
        } catch (Exception $ex) {
            $db->rollBack();
            $error = 'Order failed. Please try again.';
        }
    }
}

require 'includes/header.php';
?>
<div class="container" style="max-width:960px;">
  <div class="checkout-steps">
    <span class="done">1 Bag</span>
    <span class="active">2 Shipping & Payment</span>
    <span>3 Confirmation</span>
  </div>
  <h1 style="font-size:28px;margin-bottom:20px;">Checkout</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

  <form method="post">
    <div class="grid-2">
      <div>
        <div class="card">
          <h3 style="margin-bottom:14px;">Shipping address</h3>
          <div class="form-group"><label>Full name</label><input class="form-control" name="full_name" required value="<?= e($user['name']) ?>"></div>
          <div class="form-group"><label>Email</label><input type="email" class="form-control" name="email" required value="<?= e($user['email']) ?>"></div>
          <div class="form-group"><label>Phone</label><input class="form-control" name="phone" required placeholder="09xxxxxxxxx"></div>
          <div class="form-group"><label>Street address</label><input class="form-control" name="street" required placeholder="House no., street"></div>
          <div class="form-group"><label>City / Province / ZIP</label><input class="form-control" name="city" required placeholder="City, Province, ZIP"></div>
        </div>
        <div class="card">
          <h3 style="margin-bottom:14px;">Shipping method</h3>
          <label class="payment-option"><input type="radio" name="shipping" value="Standard" checked> <div><strong>Standard</strong><div style="font-size:13px;color:var(--muted);">3–5 days · Free over ₱100, else ₱50</div></div></label>
          <label class="payment-option"><input type="radio" name="shipping" value="Express"> <div><strong>Express</strong><div style="font-size:13px;color:var(--muted);">1–2 days · ₱12.00</div></div></label>
        </div>
        <div class="card">
          <h3 style="margin-bottom:14px;">Payment method</h3>
          <label class="payment-option"><input type="radio" name="payment" value="Card" checked> <div><strong>Credit / Debit Card</strong><div style="font-size:13px;color:var(--muted);">Visa, Mastercard</div></div></label>
          <div id="card-fields" style="padding:0 8px 12px;">
            <div class="form-group"><label>Card number</label><input class="form-control" name="card_number" placeholder="4111 1111 1111 1111"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <div class="form-group"><label>Expiry</label><input class="form-control" name="expiry" placeholder="MM/YY"></div>
              <div class="form-group"><label>CVV</label><input class="form-control" name="cvv" placeholder="123" maxlength="4"></div>
            </div>
          </div>
          <label class="payment-option"><input type="radio" name="payment" value="GCash"> <div><strong>GCash</strong><div style="font-size:13px;color:var(--muted);">Pay via GCash (demo — auto-confirmed)</div></div></label>
          <label class="payment-option"><input type="radio" name="payment" value="COD"> <div><strong>Cash on Delivery</strong><div style="font-size:13px;color:var(--muted);">Pay when you receive the order</div></div></label>
        </div>
      </div>
      <div>
        <div class="card" style="position:sticky;top:80px;">
          <h3 style="margin-bottom:12px;">Order summary</h3>
          <?php foreach ($_SESSION['cart'] as $it): ?>
            <div style="display:flex;justify-content:space-between;font-size:14px;padding:6px 0;">
              <span><?= e($it['name']) ?><?= !empty($it['variant']) ? ' · '.e($it['variant']) : '' ?> ×<?= $it['qty'] ?></span><span><?= money($it['price']*$it['qty']) ?></span>
            </div>
          <?php endforeach; ?>
          <hr style="border:none;border-top:1px solid var(--border);margin:12px 0;">
          <div style="display:flex;justify-content:space-between;margin-bottom:6px;"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
          <div class="form-group" style="margin-top:12px;"><label>Promo code</label><input class="form-control" name="promo" placeholder="WELCOME10"></div>
          <p style="font-size:12px;color:var(--muted);margin:12px 0;">Tax 8% applied at confirmation. Stock reserved after paid orders.</p>
          <button type="submit" name="place_order" class="btn btn-primary btn-block btn-lg">Place order</button>
        </div>
      </div>
    </div>
  </form>
</div>
<script>
document.querySelectorAll('input[name=payment]').forEach(r=>{
  r.addEventListener('change',()=>{
    document.getElementById('card-fields').style.display = r.value==='Card' && r.checked ? 'block' : (document.querySelector('input[name=payment][value=Card]').checked?'block':'none');
  });
});
</script>
<?php require 'includes/footer.php'; ?>
