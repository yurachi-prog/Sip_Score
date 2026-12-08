<?php
/**
 * User Login Page (Minimalist Black & Off-White Editorial UI)
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Please enter both your email address and password.';
        } else {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare('SELECT id, username, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['username'] . '.');
                header('Location: index.php');
                exit;
            }
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign In — Sip Score';
$activeNav = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-card">
  <h1 style="font-size:1.65rem;text-transform:uppercase;margin-bottom:0.3rem;">Sign In</h1>
  <p class="muted-text" style="margin-top:0;margin-bottom:1.35rem;font-size:0.88rem;">
    Sign in as a customer to rate shops &amp; food, or as an owner to manage listings.
  </p>

  <?php if ($error !== ''): ?>
    <div class="flash-banner is-error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div>
      <label class="form-label" for="login-email">Email Address</label>
      <input class="input-field" id="login-email" type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required>
    </div>

    <div>
      <label class="form-label" for="login-password">Password</label>
      <input class="input-field" id="login-password" type="password" name="password" placeholder="Enter your password" required>
    </div>

    <button class="btn btn-black" type="submit" style="width:100%;">Sign In</button>
  </form>

  <div class="demo-box">
    <strong>Demo Accounts (Password: <code class="mono">password</code>)</strong>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.55rem;">
      <button type="button" class="btn btn-outline btn-sm" data-demo-email="alex@sipscore.local">Customer (alex)</button>
      <button type="button" class="btn btn-outline btn-sm" data-demo-email="owner@sipscore.local">Owner (maya_roasts)</button>
    </div>
  </div>

  <p class="muted-text" style="margin:1.15rem 0 0;text-align:center;font-size:0.86rem;">
    New here? <a href="register.php" style="font-weight:700;text-decoration:underline;">Create an account</a>
  </p>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
