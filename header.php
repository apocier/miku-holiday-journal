<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a1730">
    <title><?= escapeHtml($pageTitle ?? 'Holiday Journal') ?></title>
    <link rel="icon" type="image/png" href="assets/miku-avatar.png">
    <link rel="shortcut icon" type="image/png" href="assets/miku-avatar.png">
    <link rel="apple-touch-icon" href="assets/miku-avatar.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <nav class="navbar navbar-expand site-nav container">
            <a class="navbar-brand brand-mark" href="index.php" aria-label="Miku's Holiday Journal home">
                <span class="brand-icon"><img src="assets/miku-avatar.png" alt=""></span> ALDRICH'S HOLIDAYS <span class="brand-light">WINTER MEMORY MIX</span>
            </a>
            <div class="nav-actions">
                <a class="nav-link-journal" href="#journal">Journal <span aria-hidden="true">↘</span></a>
                <a class="nav-link-add" href="#new-entry">＋ Add entry</a>
            </div>
        </nav>
    </header>
    <div class="container page-shell">
