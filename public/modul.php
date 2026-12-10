<?php
require_once __DIR__ . '/../includes/functions.php';
login_required();

$user = me();
$roleLabels = [
    'admin' => 'Administrator',
    'dosen' => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
];
$roleLabel = $roleLabels[$user['role']] ?? 'Pengguna';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (($_POST['module'] ?? '') === 'siakad') {
        go(home());
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Modul | SIAKAD</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >
    <link
        href="<?= BASE_URL ?>/assets/app.css?v=20261203-glass3"
        rel="stylesheet"
    >
</head>
<body class="module-page">
    <div class="module-glow"></div>

    <main class="module-wrap">
        <header class="module-top">
            <a class="brand-dark" href="<?= BASE_URL ?>/modul.php">
                <span class="brand-mark">
                    <i class="bi bi-mortarboard-fill"></i>
                </span>
                <span>
                    <b>SIAKAD</b>
                    <small>Academic Portal</small>
                </span>
            </a>

            <div class="account-chip">
                <span class="avatar">
                    <?= e(strtoupper(substr($user['nama'], 0, 1))) ?>
                </span>
                <span>
                    <b><?= e($user['nama']) ?></b>
                    <small><?= e($user['email']) ?></small>
                </span>
                <a href="<?= BASE_URL ?>/logout.php" title="Keluar" aria-label="Keluar">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </header>

        <section class="module-heading">
            <span class="eyebrow">PORTAL KAMPUS</span>
            <h1>
                Pilih modul untuk<br>
                <em>melanjutkan aktivitas.</em>
            </h1>
            <p>Silakan pilih modul yang tersedia pada akun Anda.</p>
        </section>

        <div class="module-grid">
            <form method="post" class="module-card-form">
                <?= csrf() ?>
                <input type="hidden" name="module" value="siakad">

                <button class="module-card" type="submit">
                    <span class="module-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </span>
                    <span class="module-card-copy">
                        <b>SIM Akademik</b>
                        <small>Sistem Informasi Akademik</small>
                    </span>
                    <span class="module-arrow">
                        <i class="bi bi-arrow-up-right"></i>
                    </span>
                </button>
            </form>

            <div class="role-card">
                <span class="role-icon">
                    <i class="bi bi-person-badge"></i>
                </span>
                <div>
                    <small>ROLE AKUN ANDA</small>
                    <b><?= e($roleLabel) ?></b>
                    <span><?= e(ucfirst($user['role'])) ?> · Akses tunggal</span>
                </div>
                <span class="role-check">
                    <i class="bi bi-check-circle-fill"></i>
                </span>
            </div>
        </div>

        <footer class="module-footer">
            <span>© <?= date('Y') ?> Sistem Informasi Akademik</span>
            <span>
                <i class="bi bi-shield-lock"></i>
                Sesi terlindungi
            </span>
        </footer>
    </main>
</body>
</html>
