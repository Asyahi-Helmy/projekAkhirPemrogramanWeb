<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('dosen');
$title = 'Mata Kuliah Saya';
$s = $pdo->prepare('SELECT m.kode_mk,m.nama_mk,m.sks,pa.tahun_akademik,pa.semester FROM pengampu_matakuliah p JOIN dosen d ON d.id=p.dosen_id JOIN mata_kuliah m ON m.id=p.mata_kuliah_id JOIN periode_akademik pa ON pa.id=p.periode_id WHERE d.user_id=?');
$s->execute([me()['id']]);
$rows = $s->fetchAll();
include __DIR__ . '/../../includes/header.php'; ?><div class="panel">
    <table class="table">
        <tr>
            <th>Kode</th>
            <th>Mata Kuliah</th>
            <th>SKS</th>
            <th>Periode</th>
        </tr><?php foreach ($rows as $r): ?><tr>
                <td><?= e($r['kode_mk']) ?></td>
                <td><?= e($r['nama_mk']) ?></td>
                <td><?= $r['sks'] ?></td>
                <td><?= e($r['tahun_akademik'] . ' ' . $r['semester']) ?></td>
            </tr><?php endforeach; ?>
    </table>
</div><?php include __DIR__ . '/../../includes/footer.php';
