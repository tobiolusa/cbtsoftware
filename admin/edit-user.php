<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user-form.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    flash('error', 'User not found.');
    redirect('admin/users.php');
}

$isSelf = $id === getCurrentUser()['id'];
$errors = [];
$data = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    [$errors, $data] = validateUserForm($id, !$isSelf);
    if ($isSelf) {
        $data['role'] = $user['role']; // Cannot edit own role.
    }
    if (!$errors) {
        $pdo = db();
        $pdo->prepare('UPDATE users SET full_name = ?, username = ?, email = ?, role = ? WHERE id = ?')
            ->execute([$data['full_name'], $data['username'], $data['email'], $data['role'], $id]);
        if ($data['password'] !== '') {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($data['password'], PASSWORD_BCRYPT), $id]);
        }
        if ($isSelf) {
            $_SESSION['user']['full_name'] = $data['full_name'];
            $_SESSION['user']['username'] = $data['username'];
        }
        flash('success', 'Changes to ' . $data['full_name'] . ' were saved.');
        redirect('admin/users.php');
    }
}

$pageTitle = 'Edit user';
$pageSubtitle = 'Update ' . $user['full_name'] . '\'s account details.';
$activeNav = 'users';
require __DIR__ . '/../includes/header.php';
renderUserForm($data, $errors, true, !$isSelf, url('admin/users.php'));
require __DIR__ . '/../includes/footer.php';
