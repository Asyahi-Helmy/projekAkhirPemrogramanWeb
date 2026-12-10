<?php
require_once __DIR__ . '/functions.php';
login_required();

$title = $title ?? 'Dashboard';
$user = me();
$noticeMessage = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);

$menus = match ($user['role']) {
    'admin' => [
        'dashboard.php' => 'Dashboard',
        'users.php' => 'Pengguna',
        'matakuliah.php' => 'Mata Kuliah',
        'laporan.php' => 'Laporan Akademik',
        'periode.php' => 'Periode Akademik',
        'pengampu.php' => 'Dosen Pengampu',
        'peserta.php' => 'Peserta Mata Kuliah',
        'informasi.php' => 'Informasi',
        'izin.php' => 'Izin Edit Nilai',
        'audit.php' => 'Audit Log',
    ],
    'dosen' => [
        'dashboard.php' => 'Dashboard',
        'matakuliah.php' => 'Mata Kuliah Saya',
        'bobot.php' => 'Bobot Penilaian',
        'nilai.php' => 'Input Nilai',
        'presensi.php' => 'Presensi',
        'informasi.php' => 'Informasi',
    ],
    'mahasiswa' => [
        'dashboard.php' => 'Dashboard',
        'matakuliah.php' => 'Mata Kuliah',
        'nilai.php' => 'Nilai Saya',
        'presensi.php' => 'Kehadiran',
        'informasi.php' => 'Informasi',
    ],
};

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | SIAKAD</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >
    <link
        href="<?= BASE_URL ?>/assets/app.css?v=20261210-responsive"
        rel="stylesheet"
    >
</head>
<body>
    <div class="layout">
        <button
            class="sidebar-backdrop"
            type="button"
            aria-label="Tutup navigasi"
            data-sidebar-close
        ></button>

        <aside
            class="sidebar glass"
            id="mainSidebar"
            aria-label="Menu utama"
        >
            <button
                class="sidebar-close"
                type="button"
                aria-label="Tutup menu"
                data-sidebar-close
            >
                <i class="bi bi-x-lg"></i>
            </button>
            <a class="brand" href="<?= BASE_URL ?>/<?= home() ?>">
                <i class="bi bi-mortarboard-fill"></i>
                <span>
                    <b>SIAKAD</b>
                    <small>Academic Portal</small>
                </span>
            </a>

            <nav aria-label="Navigasi utama">
                <?php foreach ($menus as $file => $label): ?>
                    <a
                        href="<?= BASE_URL ?>/<?= e($user['role']) ?>/<?= e($file) ?>"
                        class="<?= $currentPage === $file ? 'active' : '' ?>"
                    >
                        <i class="bi bi-chevron-right"></i>
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="mt-auto small border-top">
                <b><?= e($user['nama']) ?></b>
                <div class="text-secondary">
                    <?= e($user['email']) ?> · <?= e($user['role']) ?>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a
                        class="btn btn-sm btn-outline-primary"
                        href="<?= BASE_URL ?>/profile.php"
                    >
                        <i class="bi bi-person-circle me-1"></i>
                        Profil
                    </a>
                    <a
                        class="btn btn-sm btn-outline-secondary"
                        href="<?= BASE_URL ?>/logout.php"
                    >
                    <i class="bi bi-box-arrow-right me-1"></i>
                        Keluar
                    </a>
                </div>
            </div>
        </aside>

        <main>
            <header class="glass top">
                <div class="top-heading">
                    <button
                        class="sidebar-toggle"
                        type="button"
                        aria-label="Buka menu navigasi"
                        aria-controls="mainSidebar"
                        aria-expanded="false"
                        data-sidebar-toggle
                    >
                        <i class="bi bi-list"></i>
                    </button>

                    <div>
                        <small>SISTEM INFORMASI AKADEMIK</small>
                        <h1><?= e($title) ?></h1>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="d-none d-md-inline"><?= e($user['email']) ?></span>
                    <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/profile.php" aria-label="Lihat profil">
                        <i class="bi bi-person-circle me-1"></i> Profil
                    </a>
                </div>
            </header>

            <?php if ($noticeMessage): ?>
                <div class="alert alert-info mt-3" role="status">
                    <?= e($noticeMessage) ?>
                </div>
            <?php endif; ?>

            <section class="content">
