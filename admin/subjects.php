<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = db();
$errors = [];
$old = ['code' => '', 'name' => ''];
$editId = (int) ($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $old = ['code' => strtoupper(input('code')), 'name' => input('name')];
        if (!preg_match('/^[A-Z0-9 ]{2,20}$/', $old['code'])) $errors['code'] = 'Code must be 2–20 letters or numbers.';
        if ($old['name'] === '' || mb_strlen($old['name']) > 100) $errors['name'] = 'Name is required (max 100 characters).';
        if (!$errors) {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE code = ? AND id <> ?');
            $dup->execute([$old['code'], $id]);
            if ($dup->fetchColumn()) $errors['code'] = 'A subject with this code already exists.';
        }
        if (!$errors) {
            if ($action === 'add') {
                $pdo->prepare('INSERT INTO subjects (code, name, created_by) VALUES (?, ?, ?)')
                    ->execute([$old['code'], $old['name'], getCurrentUser()['id']]);
                flash('success', $old['code'] . ' was added.');
            } else {
                $pdo->prepare('UPDATE subjects SET code = ?, name = ? WHERE id = ?')->execute([$old['code'], $old['name'], $id]);
                flash('success', $old['code'] . ' was updated.');
            }
            redirect('admin/subjects.php');
        }
        if ($action === 'update') $editId = $id;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $check = $pdo->prepare('SELECT (SELECT COUNT(*) FROM questions WHERE subject_id = ?) + (SELECT COUNT(*) FROM examinations WHERE subject_id = ?)');
        $check->execute([$id, $id]);
        if ($check->fetchColumn() > 0) {
            flash('error', 'This subject has questions or examinations linked to it and cannot be deleted.');
        } else {
            $pdo->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
            flash('success', 'Subject deleted.');
        }
        redirect('admin/subjects.php');
    }
}

$subjects = $pdo->query(
    'SELECT s.*, u.full_name AS creator,
            (SELECT COUNT(*) FROM questions q WHERE q.subject_id = s.id) AS q_count,
            (SELECT COUNT(*) FROM examinations x WHERE x.subject_id = s.id) AS x_count
       FROM subjects s LEFT JOIN users u ON u.id = s.created_by
      ORDER BY s.code'
)->fetchAll();

$err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';

$pageTitle = 'Subjects';
$pageSubtitle = 'Courses that questions and examinations belong to.';
$activeNav = 'subjects';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="card" style="margin-bottom:24px" novalidate>
  <?= csrfField() ?>
  <input type="hidden" name="action" value="add">
  <div class="card-title">Add a subject</div>
  <div class="inline-form">
    <div class="field narrow">
      <label for="code">Code</label>
      <input class="input<?= isset($errors['code']) && !$editId ? ' has-error' : '' ?>" id="code" name="code" placeholder="CSC501" value="<?= $editId ? '' : e($old['code']) ?>" maxlength="20" required>
    </div>
    <div class="field">
      <label for="name">Name</label>
      <input class="input<?= isset($errors['name']) && !$editId ? ' has-error' : '' ?>" id="name" name="name" placeholder="Operating Systems" value="<?= $editId ? '' : e($old['name']) ?>" maxlength="100" required>
    </div>
    <button type="submit" class="btn btn-primary"><?= icon('plus') ?>Add</button>
  </div>
  <?php if ($errors && !$editId): ?><div style="margin-top:8px"><?= $err('code') ?> <?= $err('name') ?></div><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>Code</th><th>Name</th><th class="num">Questions</th><th class="num">Exams</th><th>Created by</th><th class="num">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($subjects as $s): ?>
      <?php if ($editId === (int) $s['id']): ?>
        <tr>
          <td colspan="6">
            <form method="post" class="inline-form" novalidate>
              <?= csrfField() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
              <div class="field narrow"><label for="e-code">Code</label><input class="input<?= isset($errors['code']) ? ' has-error' : '' ?>" id="e-code" name="code" value="<?= e($errors ? $old['code'] : $s['code']) ?>" maxlength="20" autofocus></div>
              <div class="field"><label for="e-name">Name</label><input class="input<?= isset($errors['name']) ? ' has-error' : '' ?>" id="e-name" name="name" value="<?= e($errors ? $old['name'] : $s['name']) ?>" maxlength="100"></div>
              <a class="btn btn-secondary" href="<?= e(url('admin/subjects.php')) ?>">Cancel</a>
              <button class="btn btn-primary" type="submit">Save</button>
            </form>
            <?php if ($errors): ?><div style="margin-top:8px"><?= $err('code') ?> <?= $err('name') ?></div><?php endif; ?>
          </td>
        </tr>
      <?php else: ?>
        <tr>
          <td><span class="pill pill-neutral pill-mono"><?= e($s['code']) ?></span></td>
          <td class="strong"><?= e($s['name']) ?></td>
          <td class="num"><?= (int) $s['q_count'] ?></td>
          <td class="num"><?= (int) $s['x_count'] ?></td>
          <td><?= e($s['creator'] ?? '—') ?></td>
          <td>
            <div class="row-actions">
              <a href="<?= e(url('admin/subjects.php?edit=' . $s['id'])) ?>">Edit</a>
              <?php if ($s['q_count'] + $s['x_count'] === 0): ?>
                <form method="post" data-confirm="Delete <?= e($s['code']) ?> — <?= e($s['name']) ?>? This cannot be undone." data-confirm-ok="Delete" data-confirm-danger="1">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                  <button type="submit" class="link-btn danger">Delete</button>
                </form>
              <?php else: ?>
                <span class="muted small" title="Linked to questions or exams">In use</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$subjects): ?><div class="empty"><strong>No subjects yet</strong>Add your first subject above.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
