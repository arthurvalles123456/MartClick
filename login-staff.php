<?php
require_once 'includes/config.php';
if (isLoggedIn() && isStaff()) { header('Location: staff/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $email = trim($_POST['email']??'');
    $pass = $_POST['password']??'';
    $auth = trim($_POST['auth_code']??'');
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role != 'Customer' LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || $u['password'] !== $pass) {
        $error = 'Invalid email or password.';
    } else {
        $expected = STAFF_AUTH_CODES[$u['role']] ?? '';
        if (strtoupper($auth) !== strtoupper($expected)) {
            $error = 'Invalid staff authentication code.';
        } else {
            $_SESSION['user'] = ['id'=>$u['id'],'email'=>$u['email'],'name'=>$u['name'],'role'=>$u['role']];
            header('Location: staff/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Login — ClickMart</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left">
    <div class="auth-left-bg">
      <img src="https://images.unsplash.com/photo-1556740738-b6a63e27c4df?w=900&h=1400&fit=crop" alt="" style="width:100%;height:100%;object-fit:cover;">
    </div>
    <div class="auth-left-shade"></div>
    <div class="auth-left-inner" style="padding:48px;">
      <div class="logo" style="color:#fff;margin-bottom:40px;">ClickMart</div>
      <h1 style="font-size:32px;margin-bottom:12px;">Staff operations</h1>
      <p style="opacity:.9;max-width:340px;line-height:1.65;">Inventory, fulfillment, support, and finance — secured with an authentication code.</p>
      <div style="margin-top:36px;font-size:13px;opacity:.85;">
        <div style="margin-bottom:8px;">● Seller · products & sales</div>
        <div style="margin-bottom:8px;">● Warehouse · pick & ship</div>
        <div style="margin-bottom:8px;">● Support · complaints & returns</div>
        <div style="margin-bottom:8px;">● Finance · refunds</div>
        <div>● Admin · full control</div>
      </div>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <div class="auth-tabs">
        <a href="login-customer.php">Customer</a>
        <a href="login-staff.php" class="active">Staff</a>
      </div>
      <h2>Staff Login</h2>
      <p class="sub">Email, password, and authentication code</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <div class="form-group"><label>Work email</label><input type="email" name="email" class="form-control" required placeholder="seller@ClickMart.com"></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <div class="form-group">
          <label>Authentication code</label>
          <input type="text" name="auth_code" class="form-control" required placeholder="e.g. SELL-4921" style="letter-spacing:.06em;font-weight:600;">
          <small style="color:var(--muted);font-size:12px;">Required — keeps customer accounts out of staff tools</small>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Access staff portal</button>
      </form>
      <p style="margin-top:16px;text-align:center;"><a href="index.php">← Back to shop</a></p>
    </div>
  </div>
</div>
</body>
</html>
