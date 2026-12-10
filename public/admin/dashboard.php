<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');
$title = 'Dashboard Admin';

$data = [];
foreach (
    [
        'users' => 'Pengguna',
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'mata_kuliah' => 'Mata Kuliah',
    ] as $table => $label
) {
    $data[] = [$label, (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn()];
}

$pendingGradeRequests = (int) $pdo->query("SELECT COUNT(*) FROM izin_edit_nilai WHERE status = 'menunggu'")->fetchColumn();
$pendingWeightRequests = (int) $pdo->query("SELECT COUNT(*) FROM izin_perubahan_bobot WHERE status = 'menunggu'")->fetchColumn();
$pendingRequests = $pendingGradeRequests + $pendingWeightRequests;
include __DIR__ . '/../../includes/header.php';
?>
<div class="row g-3">
    <?php foreach ($data as [$label, $count]): ?>
        <div class="col-md-3">
            <div class="panel">
                <small><?= e($label) ?></small>
                <div class="stat"><?= $count ?></div>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3">
        <a class="panel dashboard-action" href="<?= BASE_URL ?>/admin/izin.php">
            <small>Permintaan Izin Akademik</small>
            <div class="stat"><?= $pendingRequests ?></div>
            <span class="small text-primary">Tinjau permintaan nilai dan bobot <i class="bi bi-arrow-right"></i></span>
            <?php if ($pendingRequests > 0): ?>
                <span class="badge text-bg-warning mt-2">Perlu ditinjau</span>
            <?php else: ?>
                <span class="badge text-bg-success mt-2">Tidak ada antrean</span>
            <?php endif; ?>
        </a>
    </div>
</div>
<div class="panel mt-3">
    <h5>Selamat datang, <?= e(me()['nama']) ?></h5>
    <p class="text-secondary mb-0">Gunakan menu untuk mengelola seluruh data akademik dan meninjau permintaan perubahan nilai.</p>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>