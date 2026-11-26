<?php
/**
 * App shell header. Set before including:
 *   $pageTitle  (string)  page heading
 *   $activeNav  (string)  key of the active nav item
 *   $pageHeading  (optional string) H1 text if different from $pageTitle
 *   $pageSubtitle (optional string)
 *   $pageActions  (optional HTML string) buttons shown beside the title
 *   $bodyClass  (optional string)
 */
require_once __DIR__ . '/icons.php';

$user = getCurrentUser();
$pageTitle = $pageTitle ?? 'CBT System';
$activeNav = $activeNav ?? '';

$nav = match ($user['role'] ?? '') {
    'admin' => [
        ['Overview', null, [
            ['home', 'Dashboard', 'dashboard/admin.php', 'dashboard'],
        ]],
        ['Manage', null, [
            ['users', 'Users', 'admin/users.php', 'users'],
            ['book', 'Subjects', 'admin/subjects.php', 'subjects'],
            ['chart', 'Reports', 'admin/reports.php', 'reports'],
        ]],
        ['Assessment', null, [
            ['list', 'Question bank', 'examiner/questions.php', 'questions'],
            ['upload', 'Bulk upload', 'examiner/import-questions.php', 'import'],
            ['clipboard', 'Examinations', 'examiner/exams.php', 'exams'],
        ]],
    ],
    'examiner' => [
        ['Overview', null, [
            ['home', 'Dashboard', 'dashboard/examiner.php', 'dashboard'],
        ]],
        ['Assessment', null, [
            ['list', 'Question bank', 'examiner/questions.php', 'questions'],
            ['plus', 'Add question', 'examiner/add-question.php', 'add-question'],
            ['upload', 'Bulk upload', 'examiner/import-questions.php', 'import'],
            ['clipboard', 'Examinations', 'examiner/exams.php', 'exams'],
        ]],
    ],
    default => [
        ['Overview', null, [
            ['home', 'Dashboard', 'dashboard/candidate.php', 'dashboard'],
        ]],
        ['Exams', null, [
            ['play', 'Available exams', 'candidate/available-exams.php', 'available'],
            ['award', 'My results', 'candidate/my-results.php', 'results'],
        ]],
    ],
};
$initials = implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', $user['full_name'] ?? 'U'), 0, 2)));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · CBT System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url(dashboardPath($user['role']))) ?>">
      <img class="brand-logo " src="<?= e(url('assets/img/logo.png')) ?>" alt="Lead City University logo">
      <span class="brand-text">
        <strong>CBT System</strong>
        <small><?= e(ucfirst($user['role'])) ?> workspace</small>
      </span>
    </a>
    <nav class="nav">
      <?php foreach ($nav as [$section, , $items]): ?>
        <div class="nav-section">
          <?php if ($section !== 'Overview'): ?><div class="nav-label"><?= e($section) ?></div><?php endif; ?>
          <?php foreach ($items as [$ic, $label, $href, $key]): ?>
            <a href="<?= e(url($href)) ?>" class="nav-link<?= $activeNav === $key ? ' is-active' : '' ?>">
              <?= icon($ic, 18) ?><span><?= e($label) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrfField() ?>
        <button type="submit" class="nav-link nav-logout"><?= icon('logout', 18) ?><span>Log out</span></button>
      </form>
    </div>
  </aside>
  <div class="sidebar-scrim" data-close-sidebar></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" type="button" data-open-sidebar aria-label="Open menu"><?= icon('menu', 20) ?></button>
      <div class="topbar-crumb"><?= e($pageTitle) ?></div>
      <div class="topbar-right">
        <div class="user-chip">
          <span class="avatar"><?= e(strtoupper($initials)) ?></span>
          <span class="user-meta">
            <strong><?= e($user['full_name']) ?></strong>
            <span class="role-badge role-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span>
          </span>
        </div>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="topbar-logout">
          <?= csrfField() ?>
          <button type="submit" class="btn btn-ghost btn-sm"><?= icon('logout', 16) ?><span>Log out</span></button>
        </form>
      </div>
    </header>

    <main class="content">
      <div class="page-head">
        <div>
          <h1><?= e($pageHeading ?? $pageTitle) ?></h1>
          <?php if (!empty($pageSubtitle)): ?><p class="page-sub"><?= e($pageSubtitle) ?></p><?php endif; ?>
        </div>
        <?php if (!empty($pageActions)): ?><div class="page-actions"><?= $pageActions ?></div><?php endif; ?>
      </div>
      <?php foreach (takeFlashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="status">
          <?= icon($f['type'] === 'success' ? 'check' : 'info', 16) ?><span><?= e($f['message']) ?></span>
          <button type="button" class="alert-close" data-dismiss aria-label="Dismiss"><?= icon('x', 14) ?></button>
        </div>
      <?php endforeach; ?>
