<?php
require_once 'includes/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name = trim($_POST['name']??'');
    $email = trim($_POST['email']??'');
    $pass = $_POST['password']??'';
    $pass2 = $_POST['password2']??'';
    if ($name===''||$email===''||strlen($pass)<6) $error = 'Fill all fields. Password min 6 characters.';
    elseif ($pass !== $pass2) $error = 'Passwords do not match.';
    else {
        $db = getDB();
        try {
            $db->prepare("INSERT INTO users (email,password,name,role) VALUES (?,?,?,'Customer')")->execute([$email,$pass,$name]);
            $id = $db->lastInsertId();
            $_SESSION['user'] = ['id'=>$id,'email'=>$email,'name'=>$name,'role'=>'Customer'];
            flash('success','Account created. Welcome!');
            header('Location: index.php'); exit;
        } catch (PDOException $ex) {
            $error = 'Email already registered.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register — ClickMart</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left">
    <div class="auth-left-bg">
      <img src="https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?w=900&h=1400&fit=crop" alt="" style="width:100%;height:100%;object-fit:cover;">
    </div>
    <div class="auth-left-shade"></div>
    <div class="auth-left-inner" style="padding:48px;">
      <div class="logo" style="color:#fff;margin-bottom:40px;">clickmart</div>
      <h1 style="font-size:32px;margin-bottom:12px;">Join ClickMart</h1>
      <p style="opacity:.9;max-width:340px;line-height:1.65;">Create a customer account to order outdoor essentials and track shipments.</p>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <h2>Create account</h2>
      <p class="sub">Customer registration only</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <div class="form-group"><label>Full name</label><input name="name" class="form-control" required value="<?= e($_POST['name']??'') ?>"></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required value="<?= e($_POST['email']??'') ?>"></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required minlength="6"></div>
        <div class="form-group"><label>Confirm password</label><input type="password" name="password2" class="form-control" required></div>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Create account</button>
      </form>
      <p style="margin-top:16px;text-align:center;font-size:13px;"><a href="login-customer.php">Already have an account? Sign in</a></p>
    </div>
  </div>
</div>
</body>
</html>
