<?php
require_once __DIR__ . '/../../includes/auth.php';
if (is_logged_in()) redirect('modules/dashboard/');

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $err = 'Invalid session token. Please retry.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = (string)($_POST['password'] ?? '');
        $stmt = db()->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if ($u && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
            redirect('modules/dashboard/');
        }
        $err = 'Invalid email or password.';
    }
}
$token = csrf_token();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head><body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="brand">
      <div class="brand-mark">IQ</div>
      <div><div class="brand-name" style="color:#fff"><?= e(APP_NAME) ?></div><div class="brand-tag"><?= e(APP_TAGLINE) ?></div></div>
    </div>
    <h2>Welcome back</h2>
    <p class="sub">Sign in to your inventory intelligence workspace.</p>
    <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($token) ?>">
      <div class="mb-3"><label>Email</label><input class="form-control" type="email" name="email" required value="admin@inveniq.local"></div>
      <div class="mb-3"><label>Password</label><input class="form-control" type="password" name="password" required value="admin123"></div>
      <button class="btn btn-grad">Sign in</button>
    </form>
    <div class="hint">Demo · admin@inveniq.local / admin123</div>
  </div>
</div>
</body></html>
