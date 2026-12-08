<?php
/**
 * User Registration Page (Minimalist Black & Off-White Editorial UI)
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$errors   = [];
$username = '';
$email    = '';
$role     = 'customer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token mismatch. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $role     = ($_POST['role'] ?? 'customer') === 'owner' ? 'owner' : 'customer';

        if (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $pdo   = get_pdo();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
            $check->execute([':email' => $email, ':username' => $username]);

            if ($check->fetch()) {
                $errors[] = 'That email or username is already registered.';
            } else {
                $hash   = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, :role)'
                );
                $insert->execute([
                    ':username'      => $username,
                    ':email'         => $email,
                    ':password_hash' => $hash,
                    ':role'          => $role,
                ]);

                $newId = (int) $pdo->lastInsertId();
                login_user([
                    'id'       => $newId,
                    'username' => $username,
                    'email'    => $email,
                    'role'     => $role,
                ]);

                set_flash('success', 'Account created. Welcome to Sip Score, ' . $username . '.');
                header('Location: index.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Create Account — Sip Score';
$activeNav = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-card">
  <h1 style="font-size:1.65rem;text-transform:uppercase;margin-bottom:0.3rem;">Create Account</h1>
  <p class="muted-text" style="margin-top:0;margin-bottom:1.35rem;font-size:0.88rem;">
    Customers can rate coffee shops and food. Owners manage shops and reply to reviews without rating bias.
  </p>

  <?php if (!empty($errors)): ?>
    <div class="flash-banner is-error">
      <?php foreach ($errors as $err): ?>
        <div>&bull; <?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="post" action="register.php" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div>
      <label class="form-label" for="reg-username">Username</label>
      <input class="input-field" id="reg-username" type="text" name="username" value="<?= e($username) ?>" placeholder="e.g. coffee_reviewer" minlength="3" maxlength="50" required>
    </div>

    <div>
      <label class="form-label" for="reg-email">Email Address</label>
      <input class="input-field" id="reg-email" type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required>
    </div>

    <div>
      <label class="form-label" for="reg-role">Account Role</label>
      <select class="select-field" id="reg-role" name="role">
        <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer (Rate Shops &amp; Food)</option>
        <option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>Business Owner (Manage Shops, No Rating)</option>
      </select>
    </div>

    <div>
      <label class="form-label" for="reg-password">Password</label>
      <input class="input-field" id="reg-password" type="password" name="password" placeholder="Minimum 6 characters" minlength="6" required>
    </div>

    <div>
      <label class="form-label" for="reg-confirm">Confirm Password</label>
      <input class="input-field" id="reg-confirm" type="password" name="confirm_password" placeholder="Re-enter password" minlength="6" required>
    </div>

    <button class="btn btn-black" type="submit" style="width:100%;">Create Account</button>
  </form>

  <p class="muted-text" style="margin:1.15rem 0 0;text-align:center;font-size:0.86rem;">
    Already registered? <a href="login.php" style="font-weight:700;text-decoration:underline;">Sign in</a>
  </p>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
