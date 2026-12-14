<?php
require_once '../includes/config.php';
requireStaff();
$user = currentUser();
$role = $user['role'];
$db = getDB();
$uid = (int)$user['id'];
$pageTitle = 'Messages';

try {
    $db->exec("CREATE TABLE IF NOT EXISTS messages (
      id INT AUTO_INCREMENT PRIMARY KEY,
      sender_id INT NOT NULL,
      receiver_id INT NOT NULL,
      body TEXT NOT NULL,
      is_read TINYINT(1) DEFAULT 0,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      INDEX (sender_id), INDEX (receiver_id)
    )");
} catch (Exception $e) {}

// Send only to a customer (private thread with this staff)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_staff_msg'])) {
    $to = (int)($_POST['receiver_id'] ?? 0);
    $body = trim($_POST['body'] ?? '');
    $check = $db->prepare("SELECT id FROM users WHERE id=? AND role='Customer'");
    $check->execute([$to]);
    if ($check->fetch() && $body !== '') {
        $db->prepare("INSERT INTO messages (sender_id, receiver_id, body, is_read, created_at) VALUES (?,?,?,0,NOW())")
            ->execute([$uid, $to, $body]);
        flash('success', 'Message sent.');
    } else {
        flash('error', 'Could not send message.');
    }
    header('Location: messages.php?with=' . $to);
    exit;
}

$with = isset($_GET['with']) ? (int)$_GET['with'] : 0;

// Mark as read only messages sent TO this staff FROM this customer
if ($with) {
    $db->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0")
        ->execute([$with, $uid]);
}

$customers = $db->query("SELECT id, name, email FROM users WHERE role='Customer' ORDER BY name")->fetchAll();

// PRIVATE inbox: only conversations between THIS staff and a customer
$conversations = $db->prepare("
  SELECT u.id, u.name, u.email,
    (SELECT body FROM messages m2
      WHERE (m2.sender_id=u.id AND m2.receiver_id=?) OR (m2.sender_id=? AND m2.receiver_id=u.id)
      ORDER BY m2.created_at DESC LIMIT 1) AS last_body,
    (SELECT created_at FROM messages m2
      WHERE (m2.sender_id=u.id AND m2.receiver_id=?) OR (m2.sender_id=? AND m2.receiver_id=u.id)
      ORDER BY m2.created_at DESC LIMIT 1) AS last_at,
    (SELECT COUNT(*) FROM messages m3
      WHERE m3.sender_id=u.id AND m3.receiver_id=? AND m3.is_read=0) AS unread
  FROM users u
  WHERE u.role='Customer'
    AND EXISTS (
      SELECT 1 FROM messages m
      WHERE (m.sender_id=u.id AND m.receiver_id=?)
         OR (m.sender_id=? AND m.receiver_id=u.id)
    )
  ORDER BY last_at DESC
");
$conversations->execute([$uid, $uid, $uid, $uid, $uid, $uid, $uid]);
$conversations = $conversations->fetchAll();

$partner = null;
$thread = [];
if ($with) {
    $pp = $db->prepare("SELECT id, name, email FROM users WHERE id=? AND role='Customer'");
    $pp->execute([$with]);
    $partner = $pp->fetch();
    if ($partner) {
        // PRIVATE thread: only messages between this staff and this customer
        $th = $db->prepare("
          SELECT m.*, s.name AS sender_name, s.role AS sender_role
          FROM messages m
          JOIN users s ON s.id = m.sender_id
          WHERE (m.sender_id=? AND m.receiver_id=?)
             OR (m.sender_id=? AND m.receiver_id=?)
          ORDER BY m.created_at ASC
        ");
        $th->execute([$uid, $with, $with, $uid]);
        $thread = $th->fetchAll();
    }
}

$unreadStaff = 0;
try {
    $st = $db->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0");
    $st->execute([$uid]);
    $unreadStaff = (int)$st->fetchColumn();
} catch (Exception $e) {}

function staffNavLinks($role) {
    if ($role === 'Seller') {
        $links = ['dashboard.php'=>'Overview','dashboard.php?view=orders'=>'Orders','dashboard.php?view=products'=>'Products','dashboard.php?view=inventory'=>'Inventory','dashboard.php?view=promos'=>'Promotions','messages.php'=>'Messages'];
    } elseif ($role === 'Warehouse Staff') {
        $links = ['dashboard.php'=>'Fulfillment','dashboard.php?view=orders'=>'Orders','dashboard.php?view=inventory'=>'Stock','messages.php'=>'Messages'];
    } elseif ($role === 'Customer Service') {
        $links = ['dashboard.php'=>'Support','dashboard.php?view=orders'=>'Orders','dashboard.php?view=complaints'=>'Complaints','dashboard.php?view=returns'=>'Returns','messages.php'=>'Messages'];
    } elseif ($role === 'Finance') {
        $links = ['dashboard.php'=>'Finance','dashboard.php?view=orders'=>'Paid orders','dashboard.php?view=returns'=>'Refunds','messages.php'=>'Messages'];
    } else {
        $links = ['dashboard.php'=>'Overview','dashboard.php?view=orders'=>'Orders','dashboard.php?view=products'=>'Products','dashboard.php?view=inventory'=>'Inventory','dashboard.php?view=returns'=>'Returns','dashboard.php?view=complaints'=>'Complaints','dashboard.php?view=reports'=>'Reports','dashboard.php?view=users'=>'Users','dashboard.php?view=shipping'=>'Shipping','messages.php'=>'Messages'];
    }
    $html = '';
    foreach ($links as $href => $label) {
        $cls = (strpos($href, 'messages') !== false) ? 'active' : '';
        $html .= '<a href="'.$href.'" class="'.$cls.'">'.$label.'</a>';
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Messages — ClickMart Staff</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="staff-layout">
  <aside class="staff-side">
    <div class="brand"><div class="brand-icon">C</div><span>ClickMart</span></div>
    <?= staffNavLinks($role) ?>
    <div class="side-foot">
      <?= e($user['name']) ?><br><?= e($role) ?><br>
      <a href="../logout.php" style="color:#fff;margin-top:8px;display:inline-block;">Logout</a>
    </div>
  </aside>
  <div class="staff-main">
    <div class="staff-top">
      <strong><?= e($role) ?> · Messages</strong>
      <a href="../index.php" class="btn btn-outline btn-sm">View store</a>
    </div>
    <div class="staff-content">
      <?php if ($f = getFlash()): ?>
        <div class="alert alert-<?= $f['type']==='error'?'error':'success' ?>"><?= e($f['msg']) ?></div>
      <?php endif; ?>

      <div class="role-banner">
        <h2>Messages <?php if ($unreadStaff): ?><span class="badge badge-cart"><?= $unreadStaff ?> new</span><?php endif; ?></h2>
        <p>Private chats only — you only see messages sent to you, and replies you send to that customer.</p>
      </div>

      <div style="display:grid;grid-template-columns:280px 1fr;gap:16px;">
        <div class="card" style="padding:0;">
          <div style="padding:12px 14px;font-weight:700;border-bottom:1px solid var(--border);font-size:13px;">Your inbox</div>
          <?php if (!$conversations): ?>
            <p style="padding:16px;color:var(--muted);font-size:13px;">No private messages yet. When a customer messages <strong>you</strong>, it appears here.</p>
          <?php endif; ?>
          <?php foreach ($conversations as $c): ?>
            <a href="messages.php?with=<?= (int)$c['id'] ?>" style="display:block;padding:12px 14px;border-bottom:1px solid var(--border);text-decoration:none;color:inherit;<?= $with===(int)$c['id']?'background:#e8f5f0;':'' ?>">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:13px;"><?= e($c['name']) ?></strong>
                <?php if ((int)$c['unread'] > 0): ?><span class="badge badge-cart"><?= (int)$c['unread'] ?></span><?php endif; ?>
              </div>
              <div style="font-size:11px;color:var(--muted);"><?= e($c['email']) ?></div>
              <div style="font-size:12px;color:var(--muted);margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e(mb_strimwidth($c['last_body'] ?? '', 0, 40, '…')) ?></div>
            </a>
          <?php endforeach; ?>
          <div style="padding:12px 14px;border-top:1px solid var(--border);">
            <form method="get" action="messages.php">
              <select name="with" class="form-control" style="font-size:12px;" onchange="this.form.submit()">
                <option value="">Message a customer…</option>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= $with===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?> — <?= e($c['email']) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>
        </div>

        <div class="card" style="padding:0;display:flex;flex-direction:column;min-height:440px;">
          <?php if (!$partner): ?>
            <div style="flex:1;display:flex;align-items:center;justify-content:center;color:var(--muted);padding:32px;text-align:center;">
              Select a conversation. Only chats between you and that customer are shown.
            </div>
          <?php else: ?>
            <div style="padding:12px 16px;border-bottom:1px solid var(--border);">
              <strong><?= e($partner['name']) ?></strong>
              <span style="font-size:12px;color:var(--muted);margin-left:8px;"><?= e($partner['email']) ?></span>
            </div>
            <div style="flex:1;overflow-y:auto;padding:16px;background:#faf9f6;max-height:340px;display:flex;flex-direction:column;gap:10px;">
              <?php if (!$thread): ?>
                <p style="text-align:center;color:var(--muted);font-size:13px;">No messages yet between you and this customer.</p>
              <?php endif; ?>
              <?php foreach ($thread as $m):
                $mine = (int)$m['sender_id'] === $uid;
              ?>
                <div style="align-self:<?= $mine?'flex-end':'flex-start' ?>;max-width:78%;">
                  <div style="background:<?= $mine?'#0f3d32':'#fff' ?>;color:<?= $mine?'#fff':'#111' ?>;padding:10px 14px;border-radius:14px;font-size:13px;line-height:1.45;border:1px solid <?= $mine?'transparent':'var(--border)' ?>;">
                    <?= nl2br(e($m['body'])) ?>
                  </div>
                  <div style="font-size:10px;color:var(--muted);margin-top:3px;text-align:<?= $mine?'right':'left' ?>;">
                    <?= date('M j, Y g:i A', strtotime($m['created_at'])) ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <form method="post" style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:10px;">
              <input type="hidden" name="receiver_id" value="<?= (int)$partner['id'] ?>">
              <textarea name="body" class="form-control" rows="2" required placeholder="Reply privately…" style="resize:none;flex:1;"></textarea>
              <button type="submit" name="send_staff_msg" value="1" class="btn btn-primary">Send</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
