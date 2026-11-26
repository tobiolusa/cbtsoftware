<?php
/** Minimal header for the signed-out pages (login, register). Expects $pageTitle. */
require_once __DIR__ . '/icons.php';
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
</head>
<body class="auth-body">
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-brand">
      <img class="brand-logo brand-logo-lg" src="<?= e(url('assets/img/logo.png')) ?>" alt="Lead City University logo">
      <span class="brand-text"><strong>CBT System</strong><small>Lead City University, Ibadan</small></span>
    </div>
