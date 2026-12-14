<?php
require_once 'includes/config.php';
if (isLoggedIn() && currentUser()['role']==='Customer') { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $email = trim($_POST['email']??'');
    $pass = $_POST['password']??'';
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role='Customer' LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && $u['password'] === $pass) {
        $_SESSION['user'] = ['id'=>$u['id'],'email'=>$u['email'],'name'=>$u['name'],'role'=>$u['role']];
        $redir = $_SESSION['redirect_after_login'] ?? 'index.php';
        unset($_SESSION['redirect_after_login']);
        header('Location: '.$redir);
        exit;
    }
    $error = 'Invalid email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Login — ClickMart</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left">
    <div class="auth-left-bg">
      <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?w=900&h=1400&fit=crop" alt="" style="width:100%;height:100%;object-fit:cover;">
    </div>
    <div class="auth-left-shade"></div>
    <div class="auth-left-inner" style="padding:48px;">
      <div class="logo" style="color:#fff;margin-bottom:40px;">ClickMart</div>
      <h1 style="font-size:32px;margin-bottom:12px;">Welcome to ClickMart</h1>
      <p style="opacity:.9;max-width:340px;line-height:1.65;">Sign in to shop, manage your bag, and track every order — fast and simple.</p>
      <div style="margin-top:40px;display:flex;gap:16px;flex-wrap:wrap;">
        <div style="background:rgba(255,255,255,.12);padding:12px 16px;border-radius:10px;font-size:13px;">
          <div style="opacity:.7;">Secure checkout</div>
          <strong>Card · GCash · COD</strong>
        </div>
        <div style="background:rgba(255,255,255,.12);padding:12px 16px;border-radius:10px;font-size:13px;">
          <div style="opacity:.7;">Free shipping</div>
          <strong>Orders ₱100+</strong>
        </div>
      </div>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <div class="auth-tabs">
        <a href="login-customer.php" class="active">Customer</a>
        <a href="login-staff.php">Staff</a>
      </div>
      <h2>Customer Login</h2>
      <p class="sub">Email and password to continue shopping</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required placeholder="maya@email.com" value="<?= e($_POST['email']??'') ?>"></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required placeholder="••••••••"></div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Sign in</button>
      </form>
      <p style="margin-top:20px;font-size:13px;color:var(--muted);text-align:center;">
        No account? <a href="register.php">Create customer account</a><br>
        <a href="index.php" style="display:inline-block;margin-top:12px;">← Back to shop</a>
      </p>
      <div style="margin-top:20px;padding:12px;background:#f7f5f0;border-radius:8px;font-size:12px;color:var(--muted);">
        <strong>Demo:</strong> maya@email.com / customer123
      </div>
    </div>
  </div>
</div>
</body>
</html>
