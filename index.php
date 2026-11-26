<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(dashboardPath($_SESSION['user']['role']));
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = input('username');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrf()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Incorrect username or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'This account has been deactivated. Contact the administrator.';
        } else {
            loginUser($user);
            redirect(dashboardPath($user['role']));
        }
    }
}

if (isset($_GET['inactive'])) {
    $error = 'Your account is no longer active. Contact the administrator.';
}

$pageTitle = 'Sign in';
require __DIR__ . '/includes/auth-layout.php';
?>
    <h1>Sign in</h1>
    <p class="page-sub">Use the credentials issued by your institution.</p>

    <?php foreach (takeFlashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="field">
        <label for="username">Username or email</label>
        <input class="input<?= $error ? ' has-error' : '' ?>" id="username" name="username" autocomplete="username" value="<?= e($username) ?>" autofocus required>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input class="input<?= $error ? ' has-error' : '' ?>" id="password" type="password" name="password" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
      <?php if ($error): ?>
        <p class="auth-error" role="alert"><?= icon('info', 14) ?><?= e($error) ?></p>
      <?php endif; ?>
    </form>

    <p class="auth-foot">New candidate? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>

    <div class="demo-creds">
      <strong>Demo accounts</strong> — click to fill
      <table>
        <tr><td>Administrator</td><td><button type="button" data-fill-login="admin|admin123"><code>admin</code> / <code>admin123</code></button></td></tr>
        <tr><td>Examiner</td><td><button type="button" data-fill-login="examiner1|exam123"><code>examiner1</code> / <code>exam123</code></button></td></tr>
        <tr><td>Candidate</td><td><button type="button" data-fill-login="student1|student123"><code>student1</code> / <code>student123</code></button></td></tr>
      </table>
    </div>
  </div>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
