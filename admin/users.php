<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = db();
$me = getCurrentUser();

// Activate / deactivate (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === $me['id']) {
        flash('error', 'You cannot deactivate your own account.');
    } else {
        $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
        $stmt->execute([$id]);
        $s = $pdo->prepare('SELECT full_name, status FROM users WHERE id = ?');
        $s->execute([$id]);
        if ($row = $s->fetch()) {
            flash('success', $row['full_name'] . ' is now ' . $row['status'] . '.');
        }
    }
    redirect('admin/users.php' . (isset($_GET['role']) ? '?role=' . urlencode($_GET['role']) : ''));
}

$role = input('role', 'GET');
$validRoles = ['admin', 'examiner', 'candidate'];
if (!in_array($role, $validRoles, true)) $role = '';

if ($role) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE role = ? ORDER BY role, full_name');
    $stmt->execute([$role]);
} else {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY FIELD(role,'admin','examiner','candidate'), full_name");
}
$users = $stmt->fetchAll();
$counts = $pdo->query('SELECT role, COUNT(*) FROM users GROUP BY role')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Users';
$pageSubtitle = 'Everyone who can sign in to the system.';
$activeNav = 'users';
$pageActions = '<a class="btn btn-primary" href="' . e(url('admin/create-user.php')) . '">' . icon('plus') . 'Create user</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="stats stats-filter">
  <?php foreach (['' => 'All', 'admin' => 'Admins', 'examiner' => 'Examiners', 'candidate' => 'Candidates'] as $k => $label): ?>
    <a class="stat stat-link<?= $role === $k ? ' is-active' : '' ?>" href="<?= e(url('admin/users.php' . ($k ? '?role=' . $k : ''))) ?>">
      <div class="stat-label"><?= $label ?></div>
      <div class="stat-value"><?= $k ? (int) ($counts[$k] ?? 0) : array_sum($counts) ?></div>
    </a>
  <?php endforeach; ?>
</div>

<div class="toolbar">
  <form method="get">
    <label class="chip-select">Role
      <select name="role" data-autosubmit>
        <option value="">All roles</option>
        <?php foreach ($validRoles as $r): ?>
          <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button class="btn btn-secondary btn-sm">Filter</button></noscript>
  </form>
  <span class="count"><?= count($users) ?> user<?= count($users) === 1 ? '' : 's' ?></span>
</div>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th class="sn">S/N</th><th>Full name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th class="num">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $i => $u): ?>
      <tr>
        <td class="sn"><?= $i + 1 ?></td>
        <td class="strong"><?= e($u['full_name']) ?><?= $u['id'] == $me['id'] ? ' <span class="muted small">(you)</span>' : '' ?></td>
        <td><?= e($u['username']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><span class="role-badge role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
        <td>
          <?php if ($u['status'] === 'active'): ?>
            <span class="pill pill-success"><?= icon('check', 12) ?>Active</span>
          <?php else: ?>
            <span class="pill pill-neutral">Inactive</span>
          <?php endif; ?>
        </td>
        <td>
          <div class="row-actions">
            <a href="<?= e(url('admin/edit-user.php?id=' . $u['id'])) ?>">Edit</a>
            <?php if ($u['id'] != $me['id']): ?>
              <form method="post" data-confirm="<?= e(($u['status'] === 'active' ? 'Deactivate ' : 'Activate ') . $u['full_name'] . '?' . ($u['status'] === 'active' ? ' They will no longer be able to sign in.' : '')) ?>" data-confirm-ok="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>" data-confirm-danger="<?= $u['status'] === 'active' ? '1' : '0' ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button type="submit" class="link-btn<?= $u['status'] === 'active' ? ' danger' : '' ?>"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
              </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$users): ?><div class="empty"><strong>No users found</strong>Try a different role filter.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
