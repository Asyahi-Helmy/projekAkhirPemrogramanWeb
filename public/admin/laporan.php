<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');

$title = 'Laporan Akademik';
$periodeId = (int) ($_GET['periode'] ?? 0);
$search = trim($_GET['q'] ?? '');

$periods = $pdo->query(
    'SELECT id, tahun_akademik, semester
     FROM periode_akademik
     ORDER BY id DESC'
)->fetchAll();

$sql = '
    SELECT
        pa.tahun_akademik,
        pa.semester,
        mk.kode_mk,
        mk.nama_mk,
        u.nama AS nama_mahasiswa,
        m.nim,
        nilai.nilai_akhir,
        nilai.grade,
        nilai.status_nilai,
        COUNT(DISTINCT pr.id) AS total_pertemuan,
        COUNT(DISTINCT CASE WHEN pr.status = "hadir" THEN pr.id END) AS total_hadir
    FROM peserta_matakuliah pm
    JOIN mahasiswa m ON m.id = pm.mahasiswa_id
    JOIN users u ON u.id = m.user_id
    JOIN pengampu_matakuliah p ON p.id = pm.pengampu_id
    JOIN periode_akademik pa ON pa.id = p.periode_id
    JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
    LEFT JOIN nilai ON nilai.peserta_id = pm.id
    LEFT JOIN presensi pr ON pr.peserta_id = pm.id
    WHERE pm.status = "aktif"
';
$params = [];

if ($periodeId > 0) {
    $sql .= ' AND pa.id = ?';
    $params[] = $periodeId;
}

if ($search !== '') {
    $sql .= ' AND (u.nama LIKE ? OR m.nim LIKE ? OR mk.kode_mk LIKE ? OR mk.nama_mk LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= '
    GROUP BY
        pm.id,
        pa.tahun_akademik,
        pa.semester,
        mk.kode_mk,
        mk.nama_mk,
        u.nama,
        m.nim,
        nilai.nilai_akhir,
        nilai.grade,
        nilai.status_nilai
    ORDER BY pa.id DESC, mk.kode_mk, u.nama
';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-akademik.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, [
        'Tahun Akademik',
        'Semester',
        'Kode MK',
        'Mata Kuliah',
        'NIM',
        'Nama Mahasiswa',
        'Nilai Akhir',
        'Grade',
        'Status Nilai',
        'Total Pertemuan',
        'Hadir',
        'Persentase Kehadiran'
    ], ';');

    foreach ($rows as $row) {
        $attendancePercent = (int) $row['total_pertemuan'] > 0
            ? round(((int) $row['total_hadir'] / (int) $row['total_pertemuan']) * 100, 2)
            : 0;

        fputcsv($output, [
            $row['tahun_akademik'],
            $row['semester'],
            $row['kode_mk'],
            $row['nama_mk'],
            $row['nim'],
            $row['nama_mahasiswa'],
            $row['nilai_akhir'],
            $row['grade'],
            $row['status_nilai'],
            $row['total_pertemuan'],
            $row['total_hadir'],
            $attendancePercent . '%'
        ], ';');
    }

    fclose($output);
    exit;
}

$totalStudents = count($rows);
$gradedCount = count(array_filter($rows, static fn ($row) => $row['nilai_akhir'] !== null));
$averageGrade = null;
if ($gradedCount > 0) {
    $sum = array_sum(array_map(
        static fn ($row) => $row['nilai_akhir'] === null ? 0 : (float) $row['nilai_akhir'],
        $rows
    ));
    $averageGrade = $sum / $gradedCount;
}

include __DIR__ . '/../../includes/header.php';
?>
<section class="panel mb-3">
    <div class="panel-heading">
        <div>
            <h3>Filter laporan</h3>
            <p>Rekap nilai akhir dan kehadiran mahasiswa berdasarkan periode akademik.</p>
        </div>
    </div>
    <form method="get" class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="periode">Periode akademik</label>
            <select class="form-select" name="periode" id="periode">
                <option value="0">Semua periode</option>
                <?php foreach ($periods as $period): ?>
                    <option value="<?= (int) $period['id'] ?>" <?= $periodeId === (int) $period['id'] ? 'selected' : '' ?>>
                        <?= e($period['tahun_akademik'] . ' · ' . $period['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="q">Pencarian</label>
            <input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="Nama, NIM, kode, atau mata kuliah">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit">Tampilkan</button>
        </div>
    </form>
</section>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="panel"><small>Data peserta</small><div class="stat"><?= $totalStudents ?></div></div></div>
    <div class="col-md-4"><div class="panel"><small>Sudah memiliki nilai</small><div class="stat"><?= $gradedCount ?></div></div></div>
    <div class="col-md-4"><div class="panel"><small>Rata-rata nilai akhir</small><div class="stat"><?= $averageGrade === null ? '-' : number_format($averageGrade, 2) ?></div></div></div>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Rekap nilai dan kehadiran</h3>
            <p><?= count($rows) ?> baris laporan</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-success" href="?<?= e(http_build_query(['periode' => $periodeId, 'q' => $search, 'export' => 'csv'])) ?>">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor CSV
            </a>
            <button class="btn btn-outline-secondary" type="button" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Cetak
            </button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Mahasiswa</th>
                    <th>Mata Kuliah</th>
                    <th>Nilai</th>
                    <th>Grade</th>
                    <th>Status</th>
                    <th>Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $attendancePercent = (int) $row['total_pertemuan'] > 0
                        ? ((int) $row['total_hadir'] / (int) $row['total_pertemuan']) * 100
                        : 0;
                    ?>
                    <tr>
                        <td><?= e($row['tahun_akademik'] . ' ' . $row['semester']) ?></td>
                        <td><?= e($row['nama_mahasiswa']) ?><br><small class="text-secondary"><?= e($row['nim']) ?></small></td>
                        <td><?= e($row['kode_mk'] . ' · ' . $row['nama_mk']) ?></td>
                        <td><?= $row['nilai_akhir'] === null ? '-' : number_format((float) $row['nilai_akhir'], 2) ?></td>
                        <td><?= e($row['grade'] ?: '-') ?></td>
                        <td><?= e($row['status_nilai'] ?: 'Belum dinilai') ?></td>
                        <td><?= (int) $row['total_hadir'] ?>/<?= (int) $row['total_pertemuan'] ?> (<?= number_format($attendancePercent, 1) ?>%)</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="text-center text-secondary">Belum ada data untuk filter tersebut.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="small text-secondary mb-0">Persentase kehadiran dihitung dari jumlah status Hadir dibandingkan total catatan presensi. Izin, sakit, dan alpa tidak dihitung sebagai hadir.</p>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
