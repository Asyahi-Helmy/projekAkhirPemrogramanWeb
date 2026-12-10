<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('mahasiswa');
$title = 'Kehadiran Saya';
$s = $pdo->prepare('SELECT id FROM mahasiswa WHERE user_id=?');
$s->execute([me()['id']]);
$mid = $s->fetchColumn();
$q = $pdo->prepare("SELECT m.nama_mk,COUNT(pr.id) total,SUM(pr.status='hadir') hadir,SUM(pr.status='izin') izin,SUM(pr.status='sakit') sakit,SUM(pr.status='alpa') alpa FROM peserta_matakuliah pm JOIN pengampu_matakuliah p ON p.id=pm.pengampu_id JOIN mata_kuliah m ON m.id=p.mata_kuliah_id LEFT JOIN presensi pr ON pr.peserta_id=pm.id WHERE pm.mahasiswa_id=? GROUP BY pm.id");
$q->execute([$mid]);
$rows = $q->fetchAll();
include __DIR__ . '/../../includes/header.php'; ?><div class="panel">
    <table class="table">
        <tr>
            <th>Mata Kuliah</th>
            <th>Total</th>
            <th>Hadir</th>
            <th>Izin</th>
            <th>Sakit</th>
            <th>Alpa</th>
            <th>% Hadir</th>
        </tr><?php foreach ($rows as $r): ?><tr>
                <td><?= e($r['nama_mk']) ?></td>
                <td><?= $r['total'] ?></td>
                <td><?= $r['hadir'] ?? 0 ?></td>
                <td><?= $r['izin'] ?? 0 ?></td>
                <td><?= $r['sakit'] ?? 0 ?></td>
                <td><?= $r['alpa'] ?? 0 ?></td>
                <td><?= $r['total'] ? round($r['hadir'] / $r['total'] * 100, 2) : 0 ?>%</td>
            </tr><?php endforeach; ?>
    </table>
</div><?php include __DIR__ . '/../../includes/footer.php';
