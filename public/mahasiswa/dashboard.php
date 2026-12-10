<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('mahasiswa');
$title = 'Dashboard Mahasiswa';
$s = $pdo->prepare('SELECT id FROM mahasiswa WHERE user_id=?');
$s->execute([me()['id']]);
$mid = $s->fetchColumn();
$n = 0;
if ($mid) {
    $q = $pdo->prepare('SELECT COUNT(*) FROM peserta_matakuliah WHERE mahasiswa_id=?');
    $q->execute([$mid]);
    $n = $q->fetchColumn();
}
include __DIR__ . '/../../includes/header.php'; ?><div class="panel"><small>Mata kuliah yang diikuti</small>
    <div class="stat"><?= $n ?></div>
    <p class="text-secondary">Anda hanya dapat melihat data akademik milik akun sendiri.</p>
</div><?php include __DIR__ . '/../../includes/footer.php';
