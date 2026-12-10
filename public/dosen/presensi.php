<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('dosen');
$title = 'Presensi Perkuliahan';
$d = $pdo->prepare('SELECT id FROM dosen WHERE user_id=?');
$d->execute([me()['id']]);
$did = (int)$d->fetchColumn();
$c = $pdo->prepare('SELECT p.id,m.kode_mk,m.nama_mk FROM pengampu_matakuliah p JOIN mata_kuliah m ON m.id=p.mata_kuliah_id WHERE p.dosen_id=?');
$c->execute([$did]);
$courses = $c->fetchAll();
$pid = (int)($_GET['pengampu'] ?? $_POST['pengampu'] ?? 0);
$meetNo = (int)($_GET['pertemuan'] ?? $_POST['pertemuan'] ?? 1);
$students = [];
$savedStatuses = [];
$savedDate = date('Y-m-d');
if ($pid) {
    $own = $pdo->prepare('SELECT id FROM pengampu_matakuliah WHERE id=? AND dosen_id=?');
    $own->execute([$pid, $did]);
    if (!$own->fetch()) {
        http_response_code(403);
        exit('Bukan mata kuliah yang Anda ampu.');
    }
    $q = $pdo->prepare('SELECT pm.id peserta_id,m.nim,u.nama FROM peserta_matakuliah pm JOIN mahasiswa m ON m.id=pm.mahasiswa_id JOIN users u ON u.id=m.user_id WHERE pm.pengampu_id=? AND pm.status="aktif" ORDER BY u.nama');
    $q->execute([$pid]);
    $students = $q->fetchAll();

    $savedMeetingQuery = $pdo->prepare(
        'SELECT id, tanggal FROM pertemuan WHERE pengampu_id = ? AND nomor_pertemuan = ?'
    );
    $savedMeetingQuery->execute([$pid, $meetNo]);
    $savedMeeting = $savedMeetingQuery->fetch();
    if ($savedMeeting) {
        $savedDate = $savedMeeting['tanggal'];
        $savedAttendanceQuery = $pdo->prepare(
            'SELECT peserta_id, status FROM presensi WHERE pertemuan_id = ?'
        );
        $savedAttendanceQuery->execute([$savedMeeting['id']]);
        foreach ($savedAttendanceQuery->fetchAll() as $savedRow) {
            $savedStatuses[(int) $savedRow['peserta_id']] = $savedRow['status'];
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    check_csrf();
    $date = $_POST['tanggal'];
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO pertemuan(pengampu_id,nomor_pertemuan,tanggal) VALUES(?,?,?) ON DUPLICATE KEY UPDATE tanggal=VALUES(tanggal)')->execute([$pid, $meetNo, $date]);
    $q = $pdo->prepare('SELECT id FROM pertemuan WHERE pengampu_id=? AND nomor_pertemuan=?');
    $q->execute([$pid, $meetNo]);
    $meeting = (int)$q->fetchColumn();
    $up = $pdo->prepare('INSERT INTO presensi(pertemuan_id,peserta_id,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)');
    foreach ($students as $st) {
        $status = $_POST['status'][$st['peserta_id']] ?? 'alpa';
        if (!in_array($status, ['hadir', 'izin', 'sakit', 'alpa'], true)) $status = 'alpa';
        $up->execute([$meeting, $st['peserta_id'], $status]);
    }
    $pdo->commit();
    notice('Presensi pertemuan berhasil disimpan.');
    go('dosen/presensi.php?pengampu=' . $pid . '&pertemuan=' . $meetNo);
}
include __DIR__ . '/../../includes/header.php'; ?>
<div class="panel mb-3">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-6"><label class="form-label">Mata Kuliah</label><select class="form-select" name="pengampu" required><?php foreach ($courses as $x): ?><option value="<?= $x['id'] ?>" <?= $pid === $x['id'] ? 'selected' : '' ?>><?= e($x['kode_mk'] . ' - ' . $x['nama_mk']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Pertemuan</label><input class="form-control" type="number" name="pertemuan" min="1" max="30" value="<?= $meetNo ?>"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Tampilkan Peserta</button></div>
    </form>
</div>
<?php if ($pid): ?><div class="panel">
        <form method="post"><?= csrf() ?><input type="hidden" name="pengampu" value="<?= $pid ?>"><input type="hidden" name="pertemuan" value="<?= $meetNo ?>">
            <div class="mb-3"><label class="form-label">Tanggal Pertemuan</label><input class="form-control" type="date" name="tanggal" value="<?= e($savedDate) ?>" required></div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($students as $st): ?><tr>
                                <td><?= e($st['nim'] ?? '-') ?></td>
                                <td><?= e($st['nama']) ?></td>
                                <td><select class="form-select" name="status[<?= $st['peserta_id'] ?>]">
                                        <option value="hadir" <?= ($savedStatuses[$st['peserta_id']] ?? 'hadir') === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                                        <option value="izin" <?= ($savedStatuses[$st['peserta_id']] ?? '') === 'izin' ? 'selected' : '' ?>>Izin</option>
                                        <option value="sakit" <?= ($savedStatuses[$st['peserta_id']] ?? '') === 'sakit' ? 'selected' : '' ?>>Sakit</option>
                                        <option value="alpa" <?= ($savedStatuses[$st['peserta_id']] ?? '') === 'alpa' ? 'selected' : '' ?>>Alpa</option>
                                    </select></td>
                            </tr><?php endforeach; ?></tbody>
                </table>
            </div><button class="btn btn-primary" name="save_attendance" value="1">Simpan Presensi</button>
        </form>
    </div><?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php';
