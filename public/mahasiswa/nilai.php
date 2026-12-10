<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('mahasiswa');
$title = 'Nilai Saya';
$s = $pdo->prepare('SELECT id FROM mahasiswa WHERE user_id=?');
$s->execute([me()['id']]);
$mid = $s->fetchColumn();
$q = $pdo->prepare('SELECT m.kode_mk,m.nama_mk,n.nilai_akhir,n.grade,n.status_nilai FROM nilai n JOIN peserta_matakuliah pm ON pm.id=n.peserta_id JOIN pengampu_matakuliah p ON p.id=pm.pengampu_id JOIN mata_kuliah m ON m.id=p.mata_kuliah_id WHERE pm.mahasiswa_id=?');
$q->execute([$mid]);
$rows = $q->fetchAll();
include __DIR__ . '/../../includes/header.php'; ?><div class="panel">
    <table class="table">
        <tr>
            <th>Kode</th>
            <th>Mata Kuliah</th>
            <th>Nilai Akhir</th>
            <th>Grade</th>
            <th>Status</th>
        </tr><?php foreach ($rows as $r): ?><tr>
                <td><?= e($r['kode_mk']) ?></td>
                <td><?= e($r['nama_mk']) ?></td>
                <td><?= e($r['nilai_akhir'] ?? '-') ?></td>
                <td><?= e($r['grade'] ?? '-') ?></td>
                <td><?= e($r['status_nilai']) ?></td>
            </tr><?php endforeach; ?>
    </table>
</div><?php include __DIR__ . '/../../includes/footer.php';
