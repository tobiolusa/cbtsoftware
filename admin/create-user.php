<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user-form.php';
requireRole('admin');

$errors = [];
$data = ['full_name' => '', 'username' => '', 'email' => '', 'role' => 'candidate'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    [$errors, $data] = validateUserForm(null, true);
    if (!$errors) {
        db()->prepare('INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)')
            ->execute([$data['full_name'], $data['username'], $data['email'], password_hash($data['password'], PASSWORD_BCRYPT), $data['role']]);
        flash('success', $data['full_name'] . ' was created as ' . $data['role'] . '.');
        redirect('admin/users.php');
    }
}

$pageTitle = 'Create user';
$pageSubtitle = 'Add an administrator, examiner or candidate account.';
$activeNav = 'users';
require __DIR__ . '/../includes/header.php';
renderUserForm($data, $errors, false, true, url('admin/users.php'));
require __DIR__ . '/../includes/footer.php';
