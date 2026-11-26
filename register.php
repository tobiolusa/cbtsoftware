<?php
/**
 * Public self-registration. Always creates a candidate account.
 * Administrators create examiner/admin accounts from admin/create-user.php.
 */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(dashboardPath($_SESSION['user']['role']));
}

$errors = [];
$old = ['full_name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    foreach ($old as $k => $_) {
        $old[$k] = input($k);
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if ($old['full_name'] === '') $errors['full_name'] = 'Full name is required.';
    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $old['username'])) $errors['username'] = 'Use 3–50 letters, numbers, dots or underscores.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (strlen($password) < 6) $errors['password'] = 'Password must be at least 6 characters.';
    elseif ($password !== $confirm) $errors['password_confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$old['username'], $old['email']]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp($row['username'], $old['username']) === 0) $errors['username'] = 'That username is taken.';
            if (strcasecmp($row['email'], $old['email']) === 0) $errors['email'] = 'That email is already registered.';
        }
    }

    if (!$errors) {
        db()->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, 'candidate')")
            ->execute([$old['full_name'], $old['username'], $old['email'], password_hash($password, PASSWORD_BCRYPT)]);
        flash('success', 'Account created. You can now sign in.');
        redirect('index.php');
    }
}

function fieldErr(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/auth-layout.php';
?>
    <h1>Create account</h1>
    <p class="page-sub">Register as a candidate to take examinations.</p>
    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="field">
        <label for="full_name">Full name</label>
        <input class="input<?= isset($errors['full_name']) ? ' has-error' : '' ?>" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required autofocus>
        <?= fieldErr($errors, 'full_name') ?>
      </div>
      <div class="field">
        <label for="username">Username</label>
        <input class="input<?= isset($errors['username']) ? ' has-error' : '' ?>" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username" required>
        <?= fieldErr($errors, 'username') ?>
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input class="input<?= isset($errors['email']) ? ' has-error' : '' ?>" id="email" type="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
        <?= fieldErr($errors, 'email') ?>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input class="input<?= isset($errors['password']) ? ' has-error' : '' ?>" id="password" type="password" name="password" autocomplete="new-password" required>
        <?= fieldErr($errors, 'password') ?: '<span class="hint">At least 6 characters.</span>' ?>
      </div>
      <div class="field">
        <label for="password_confirm">Confirm password</label>
        <input class="input<?= isset($errors['password_confirm']) ? ' has-error' : '' ?>" id="password_confirm" type="password" name="password_confirm" autocomplete="new-password" required>
        <?= fieldErr($errors, 'password_confirm') ?>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Create account</button>
    </form>
    <p class="auth-foot">Already registered? <a href="<?= e(url('index.php')) ?>">Sign in</a></p>
  </div>
</div>
</body>
</html>
