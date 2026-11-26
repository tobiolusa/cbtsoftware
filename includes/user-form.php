<?php
/**
 * Shared user form + validation for admin create/edit.
 */

/**
 * Validate user input. $id is the user being edited (null when creating).
 * Returns [errors, data].
 */
function validateUserForm(?int $id, bool $canChangeRole): array
{
    $data = [
        'full_name' => input('full_name'),
        'username'  => input('username'),
        'email'     => input('email'),
        'role'      => input('role'),
        'password'  => $_POST['password'] ?? '',
    ];
    $errors = [];
    if ($data['full_name'] === '') $errors['full_name'] = 'Full name is required.';
    if ($data['username'] === '') $errors['username'] = 'Username is required.';
    elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $data['username'])) $errors['username'] = 'Use 3–50 letters, numbers, dots or underscores.';
    if ($data['email'] === '') $errors['email'] = 'Email is required.';
    elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if ($canChangeRole && !in_array($data['role'], ['admin', 'examiner', 'candidate'], true)) $errors['role'] = 'Choose a role.';

    if ($id === null) {
        if ($data['password'] === '') $errors['password'] = 'Password is required.';
        elseif (strlen($data['password']) < 6) $errors['password'] = 'Password must be at least 6 characters.';
    } elseif ($data['password'] !== '' && strlen($data['password']) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    if (!isset($errors['username']) || !isset($errors['email'])) {
        $stmt = db()->prepare('SELECT id, username, email FROM users WHERE (username = ? OR email = ?) AND id <> ?');
        $stmt->execute([$data['username'], $data['email'], $id ?? 0]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp($row['username'], $data['username']) === 0) $errors['username'] = 'That username is already taken.';
            if (strcasecmp($row['email'], $data['email']) === 0) $errors['email'] = 'That email is already in use.';
        }
    }
    return [$errors, $data];
}

function renderUserForm(array $data, array $errors, bool $isEdit, bool $canChangeRole, string $cancelUrl): void
{
    $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
    $cls = fn($k) => isset($errors[$k]) ? ' has-error' : '';
    ?>
    <form method="post" class="card form-card" novalidate>
      <?= csrfField() ?>
      <div class="form-grid">
        <div class="field span-2">
          <label for="full_name">Full name</label>
          <input class="input<?= $cls('full_name') ?>" id="full_name" name="full_name" value="<?= e($data['full_name']) ?>" required>
          <?= $err('full_name') ?>
        </div>
        <div class="field">
          <label for="username">Username</label>
          <input class="input<?= $cls('username') ?>" id="username" name="username" value="<?= e($data['username']) ?>" autocomplete="off" required>
          <?= $err('username') ?>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input class="input<?= $cls('email') ?>" id="email" type="email" name="email" value="<?= e($data['email']) ?>" autocomplete="off" required>
          <?= $err('email') ?>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="input<?= $cls('password') ?>" id="password" type="password" name="password" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
          <?= $err('password') ?: '<span class="hint">' . ($isEdit ? 'Leave blank to keep the current password.' : 'At least 6 characters.') . '</span>' ?>
        </div>
        <div class="field">
          <label for="role">Role</label>
          <select class="select<?= $cls('role') ?>" id="role" name="role" <?= $canChangeRole ? '' : 'disabled' ?>>
            <?php foreach (['candidate' => 'Candidate', 'examiner' => 'Examiner', 'admin' => 'Administrator'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= $data['role'] === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('role') ?: ($canChangeRole ? '' : '<span class="hint">You cannot change your own role.</span>') ?>
        </div>
      </div>
      <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
      </div>
    </form>
    <?php
}
