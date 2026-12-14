<?php
require_once 'includes/config.php';
requireCustomer();
$pageTitle = 'My Orders';
$user = currentUser();
$db = getDB();

// Customer cancel order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $oid = $_POST['cancel_order'];
    $ord = $db->prepare("SELECT * FROM orders WHERE id=? AND customer_id=?");
    $ord->execute([$oid, $user['id']]);
    $order = $ord->fetch();
    if (!$order) {
        flash('error', 'Order not found.');
    } elseif (in_array($order['status'], ['Cancelled', 'Shipped', 'Completed', 'Delivered'])) {
        flash('error', 'This order can no longer be cancelled.');
    } else {
        try {
            $db->beginTransaction();
            // Restore stock for each item
            $items = $db->prepare("SELECT * FROM order_items WHERE order_id=?");
            $items->execute([$oid]);
            foreach ($items->fetchAll() as $it) {
                $pr = $db->prepare("SELECT * FROM products WHERE id=?");
                $pr->execute([$it['product_id']]);
                $p = $pr->fetch();
                if ($p) {
                    $newStock = (int)$p['stock'] + (int)$it['qty'];
                    $db->prepare("UPDATE products SET stock=? WHERE id=?")->execute([$newStock, $p['id']]);
                    try {
                        $db->prepare("INSERT INTO inventory_audit (product_id,product_name,type,qty_change,stock_after,user_name,reason,created_at) VALUES (?,?,?,?,?,?,?,?)")
                            ->execute([$p['id'], $p['name'], 'Restore', (int)$it['qty'], $newStock, $user['name'], "Customer cancelled order $oid", date('Y-m-d H:i:s')]);
                    } catch (Exception $e) {}
                }
            }
            // Remove order from system after stock restore
            $db->prepare("DELETE FROM order_items WHERE order_id=?")->execute([$oid]);
            $db->prepare("DELETE FROM orders WHERE id=?")->execute([$oid]);
            $db->commit();
            flash('success', "Order $oid cancelled and removed. Stock restored.");
        } catch (Exception $e) {
            $db->rollBack();
            flash('error', 'Could not cancel order.');
        }
    }
    header('Location: account.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM orders WHERE customer_id=? ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$allOrders = $stmt->fetchAll();
// Cancelled orders are removed from customer view
$orders = array_values(array_filter($allOrders, fn($o) => ($o['status'] ?? '') !== 'Cancelled'));
require 'includes/header.php';
?>
<div class="container" style="max-width:960px;">
  <h1 style="font-size:26px;margin-bottom:8px;">Hello, <?= e(explode(' ',$user['name'])[0]) ?></h1>
  <p style="color:var(--muted);margin-bottom:24px;">Your orders — you can cancel while not yet shipped.</p>
  <?php if (isset($_GET['ordered'])): ?>
    <div class="alert alert-success">Order <strong><?= e($_GET['ordered']) ?></strong> placed. Thank you!</div>
  <?php endif; ?>
  <div class="card">
    <h3 style="margin-bottom:12px;">Order history</h3>
    <?php if (!$orders): ?>
      <p style="color:var(--muted);">No orders yet. <a href="index.php">Start shopping</a></p>
    <?php else: ?>
      <table>
        <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o):
          $canCancel = !in_array($o['status'], ['Cancelled','Shipped','Completed','Delivered']);
        ?>
          <tr>
            <td><strong><?= e($o['id']) ?></strong></td>
            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
            <td><?= money($o['total']) ?></td>
            <td>
              <span class="badge <?= $o['payment_status']==='Paid'?'badge-success':($o['payment_status']==='Voided'?'badge-neutral':'badge-warning') ?>"><?= e($o['payment_status']) ?></span>
              <div style="font-size:11px;color:var(--muted);"><?= e($o['payment_method']??'') ?></div>
            </td>
            <td>
              <span class="badge <?= $o['status']==='Cancelled'?'badge-danger':'badge-info' ?>"><?= e($o['status']) ?></span>
            </td>
            <td>
              <?php if ($canCancel): ?>
                <form method="post" style="margin:0;" onsubmit="return confirm('Cancel order <?= e($o['id']) ?>? Stock will be restored.');">
                  <button type="submit" name="cancel_order" value="<?= e($o['id']) ?>" class="btn btn-outline btn-sm" style="color:#b91c1c;border-color:#fecaca;">Cancel</button>
                </form>
              <?php else: ?>
                <span style="font-size:12px;color:var(--muted);">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
