<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('mahasiswa');
$title = 'Informasi Akademik';
$rows = $pdo->query("SELECT i.*,u.nama FROM informasi_akademik i JOIN users u ON u.id=i.dibuat_oleh WHERE i.status='terbit' ORDER BY i.id DESC")->fetchAll();
include __DIR__ . '/../../includes/header.php'; ?><div class="panel"><?php foreach ($rows as $r): ?><h6><?= e($r['judul']) ?></h6>
        <p><?= nl2br(e($r['isi'])) ?></p><small><?= e($r['nama']) ?></small>
        <hr><?php endforeach; ?>
</div><?php include __DIR__ . '/../../includes/footer.php';
