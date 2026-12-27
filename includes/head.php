<?php
/** head.php — <head> + pembuka <body>. Variabel: $pageTitle, $bodyClass. */
$pageTitle = $pageTitle ?? 'CampRent';
$bodyClass = $bodyClass ?? 'bg-surface font-body-md text-on-surface';
if (empty($noTheme)) { $bodyClass .= ' camp-bg'; } // latar bertema gunung (lihat assets/css/app.css)
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<title><?= e($pageTitle) ?> — CampRent</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,600;1,6..72,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<!-- Tailwind via CDN (tanpa build step). Token warna/spasi/font ada di assets/js/tailwind-config.js -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="<?= asset('js/tailwind-config.js') ?>?v=<?= filemtime(__DIR__ . '/../assets/js/tailwind-config.js') ?>"></script>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/app.css') ?>"/>
</head>
<body class="<?= e($bodyClass) ?>">
<script>try { if ((localStorage.getItem('camp-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}</script>
<button type="button" id="theme-btn" aria-label="Ganti mode terang atau gelap" title="Mode terang/gelap" class="fixed right-4 bottom-20 z-50 w-11 h-11 flex items-center justify-center rounded-full bg-primary text-on-primary shadow-lg" onclick="var d = document.documentElement.classList.toggle('dark'); try { localStorage.setItem('camp-theme', d ? 'dark' : 'light'); } catch (e) {}"><span class="material-symbols-outlined">contrast</span></button>
