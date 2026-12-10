<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('dosen');
$title = 'Dashboard Dosen';
$s = $pdo->prepare('SELECT COUNT(*) FROM pengampu_matakuliah p JOIN dosen d ON d.id=p.dosen_id WHERE d.user_id=?');
$s->execute([me()['id']]);
$n = $s->fetchColumn();
include __DIR__ . '/../../includes/header.php'; ?><div class="panel"><small>Mata kuliah yang diampu</small>
    <div class="stat"><?= $n ?></div>
    <p class="text-secondary">Kelola bobot nilai dan data akademik mata kuliah yang ditugaskan kepada Anda.</p>
</div><?php include __DIR__ . '/../../includes/footer.php';
