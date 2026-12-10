<?php require_once __DIR__ . '/../../includes/functions.php';
role_required('mahasiswa');
$title = 'Mata Kuliah Saya';
$s = $pdo->prepare('SELECT id FROM mahasiswa WHERE user_id=?');
$s->execute([me()['id']]);
$mid = $s->fetchColumn();
$q = $pdo->prepare('SELECT m.kode_mk,m.nama_mk,m.sks,u.nama dosen FROM peserta_matakuliah pm JOIN pengampu_matakuliah p ON p.id=pm.pengampu_id JOIN mata_kuliah m ON m.id=p.mata_kuliah_id JOIN dosen d ON d.id=p.dosen_id JOIN users u ON u.id=d.user_id WHERE pm.mahasiswa_id=?');
$q->execute([$mid]);
$rows = $q->fetchAll();
include __DIR__ . '/../../includes/header.php'; ?><div class="panel">
    <table class="table">
        <tr>
            <th>Kode</th>
            <th>Mata Kuliah</th>
            <th>SKS</th>
            <th>Dosen</th>
        </tr><?php foreach ($rows as $r): ?><tr>
                <td><?= e($r['kode_mk']) ?></td>
                <td><?= e($r['nama_mk']) ?></td>
                <td><?= $r['sks'] ?></td>
                <td><?= e($r['dosen']) ?></td>
            </tr><?php endforeach; ?>
    </table>
</div><?php include __DIR__ . '/../../includes/footer.php';
