<?php
declare(strict_types=1);
/** @var string $viewFile */
/** @var string $pageTitle */
?><!doctype html>
<html lang="tr" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="dark light">
  <title><?= htmlspecialchars(($pageTitle ?? 'Panel') . ' · KRAL', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="/assets/vendor/tabler/css/tabler.min.css">
  <link rel="stylesheet" href="/assets/css/kral.css">
</head>
<body>
<div class="page">
  <header class="navbar navbar-expand-md navbar-dark d-print-none kral-topbar">
    <div class="container-xl">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#kral-navbar" aria-controls="kral-navbar" aria-expanded="false" aria-label="Menüyü aç"><span class="navbar-toggler-icon"></span></button>
      <a class="navbar-brand navbar-brand-autodark" href="/">KRAL <span class="kral-brand-mark">AI VIDEO</span></a>
      <div class="navbar-nav flex-row order-md-last align-items-center">
        <a class="nav-link px-2" href="/login">Giriş</a>
        <a class="btn btn-primary btn-sm ms-2" href="/register">Hesap oluştur</a>
      </div>
      <div class="collapse navbar-collapse" id="kral-navbar">
        <div class="navbar-nav">
          <a class="nav-link" href="/studio"><span class="nav-link-title">Video stüdyosu</span></a>
          <a class="nav-link" href="/models"><span class="nav-link-title">Modeller</span></a>
          <a class="nav-link" href="/roadmap"><span class="nav-link-title">Geliştirme planı</span></a>
        </div>
      </div>
    </div>
  </header>
  <div class="page-wrapper">
    <div class="page-header d-print-none"><div class="container-xl"><div class="row g-2 align-items-center"><div class="col"><div class="page-pretitle">KRAL / Bağımsız AI video platformu</div><h1 class="page-title"><?= htmlspecialchars($pageTitle ?? 'Panel', ENT_QUOTES, 'UTF-8') ?></h1></div></div></div></div>
    <div class="page-body"><div class="container-xl"><?php require $viewFile; ?></div></div>
    <footer class="footer footer-transparent d-print-none"><div class="container-xl"><div class="text-secondary text-center">KRAL · Bağımsız proje · Video üretimi henüz devre dışı</div></div></footer>
  </div>
</div>
<script src="/assets/vendor/tabler/js/tabler.min.js" defer></script>
<script src="/assets/js/kral.js" defer></script>
</body>
</html>
