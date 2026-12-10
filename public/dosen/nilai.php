<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('dosen');
$title = 'Input Nilai Mahasiswa';

$dosenQuery = $pdo->prepare('SELECT id FROM dosen WHERE user_id = ?');
$dosenQuery->execute([me()['id']]);
$dosenId = (int) $dosenQuery->fetchColumn();

$courseQuery = $pdo->prepare(
    'SELECT p.id, m.kode_mk, m.nama_mk, pa.tahun_akademik, pa.semester
     FROM pengampu_matakuliah p
     JOIN mata_kuliah m ON m.id = p.mata_kuliah_id
     JOIN periode_akademik pa ON pa.id = p.periode_id
     WHERE p.dosen_id = ?
     ORDER BY pa.tahun_akademik DESC, pa.semester, m.nama_mk'
);
$courseQuery->execute([$dosenId]);
$courses = $courseQuery->fetchAll();

$courseId = (int) ($_GET['pengampu'] ?? $_POST['pengampu'] ?? 0);
$students = [];
$components = [];

if ($courseId > 0) {
    $owner = $pdo->prepare('SELECT id FROM pengampu_matakuliah WHERE id = ? AND dosen_id = ?');
    $owner->execute([$courseId, $dosenId]);
    if (!$owner->fetch()) {
        http_response_code(403);
        exit('Akses mata kuliah ditolak.');
    }

    $componentQuery = $pdo->prepare('SELECT * FROM komponen_nilai WHERE pengampu_id = ? ORDER BY urutan');
    $componentQuery->execute([$courseId]);
    foreach ($componentQuery->fetchAll() as $component) {
        $components[$component['kode_komponen']] = $component;
    }

    $studentQuery = $pdo->prepare(
        'SELECT pm.id AS peserta_id, m.nim, u.nama,
                n.id AS nilai_id, n.nilai_akhir, n.grade, n.status_nilai,
                n.finalized_at
         FROM peserta_matakuliah pm
         JOIN mahasiswa m ON m.id = pm.mahasiswa_id
         JOIN users u ON u.id = m.user_id
         LEFT JOIN nilai n ON n.peserta_id = pm.id
         WHERE pm.pengampu_id = ? AND pm.status = "aktif"
         ORDER BY u.nama'
    );
    $studentQuery->execute([$courseId]);
    $students = $studentQuery->fetchAll();

    $detailQuery = $pdo->prepare(
        'SELECT dn.komponen_id, dn.skor, kn.kode_komponen
         FROM detail_nilai dn
         JOIN komponen_nilai kn ON kn.id = dn.komponen_id
         WHERE dn.nilai_id = ?'
    );
    foreach ($students as &$student) {
        $student['scores'] = [];
        if ($student['nilai_id']) {
            $detailQuery->execute([$student['nilai_id']]);
            foreach ($detailQuery->fetchAll() as $detail) {
                $student['scores'][$detail['kode_komponen']] = $detail['skor'];
            }
        }

        $attendanceQuery = $pdo->prepare(
            'SELECT COUNT(pr.id) AS total, SUM(pr.status = "hadir") AS hadir
             FROM pertemuan pe
             LEFT JOIN presensi pr ON pr.pertemuan_id = pe.id AND pr.peserta_id = ?
             WHERE pe.pengampu_id = ?'
        );
        $attendanceQuery->execute([$student['peserta_id'], $courseId]);
        $attendance = $attendanceQuery->fetch();
        $student['attendance_score'] = (int) $attendance['total'] > 0
            ? ((float) $attendance['hadir'] / (int) $attendance['total']) * 100
            : 0;

        $pendingQuery = $pdo->prepare("SELECT id FROM izin_edit_nilai WHERE nilai_id = ? AND status = 'menunggu' LIMIT 1");
        $pendingQuery->execute([$student['nilai_id']]);
        $student['pending_request'] = (bool) $pendingQuery->fetchColumn();
    }
    unset($student);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $participantId = (int) ($_POST['peserta_id'] ?? 0);
    $participantQuery = $pdo->prepare(
        'SELECT pm.id, n.id AS nilai_id, n.status_nilai
         FROM peserta_matakuliah pm
         JOIN pengampu_matakuliah p ON p.id = pm.pengampu_id
         LEFT JOIN nilai n ON n.peserta_id = pm.id
         WHERE pm.id = ? AND p.dosen_id = ? AND p.id = ? AND pm.status = "aktif"'
    );
    $participantQuery->execute([$participantId, $dosenId, $courseId]);
    $participant = $participantQuery->fetch();

    if (!$participant) {
        http_response_code(403);
        exit('Peserta tidak berada pada mata kuliah Anda.');
    }

    if (isset($_POST['request_edit'])) {
        $reason = trim($_POST['alasan'] ?? '');
        if (!$participant['nilai_id'] || $participant['status_nilai'] !== 'final') {
            notice('Izin edit hanya diperlukan untuk nilai yang sudah final dan terkunci.');
        } elseif (mb_strlen($reason) < 10) {
            notice('Alasan pengajuan minimal 10 karakter.');
        } else {
            $pending = $pdo->prepare("SELECT id FROM izin_edit_nilai WHERE nilai_id = ? AND status = 'menunggu' LIMIT 1");
            $pending->execute([$participant['nilai_id']]);
            if ($pending->fetchColumn()) {
                notice('Permintaan izin untuk nilai ini masih menunggu persetujuan Admin.');
            } else {
                $insert = $pdo->prepare("INSERT INTO izin_edit_nilai (nilai_id, dosen_id, alasan, status) VALUES (?, ?, ?, 'menunggu')");
                $insert->execute([$participant['nilai_id'], me()['id'], $reason]);
                audit('Mengajukan izin edit nilai', 'izin_edit_nilai', (int) $pdo->lastInsertId());
                notice('Permintaan izin edit nilai berhasil dikirim ke Admin.');
            }
        }
        go('dosen/nilai.php?pengampu=' . $courseId);
    }

    if (isset($_POST['save_grade']) || isset($_POST['finalize'])) {
        $shouldFinalize = isset($_POST['finalize']);
        if ($participant['status_nilai'] === 'final') {
            notice('Nilai sudah final dan terkunci. Ajukan izin edit kepada Admin terlebih dahulu.');
            go('dosen/nilai.php?pengampu=' . $courseId);
        }

        $weightQuery = $pdo->prepare('SELECT * FROM komponen_nilai WHERE pengampu_id = ?');
        $weightQuery->execute([$courseId]);
        $weightRows = $weightQuery->fetchAll();
        $weightMap = [];
        foreach ($weightRows as $weightRow) {
            $weightMap[$weightRow['kode_komponen']] = $weightRow;
        }

        $scores = [];
        foreach (['tugas', 'uts', 'uas', 'sikap'] as $key) {
            $raw = $_POST[$key] ?? null;
            if ($raw === null || $raw === '') {
                notice('Semua komponen nilai harus diisi sebelum disimpan.');
                go('dosen/nilai.php?pengampu=' . $courseId);
            }
            $score = filter_var($raw, FILTER_VALIDATE_FLOAT);
            if ($score === false || $score < 0 || $score > 100) {
                notice('Nilai komponen harus antara 0 sampai 100.');
                go('dosen/nilai.php?pengampu=' . $courseId);
            }
            $scores[$key] = (float) $score;
        }

        $attendanceQuery = $pdo->prepare(
            'SELECT COUNT(pr.id) AS total, SUM(pr.status = "hadir") AS hadir
             FROM pertemuan pe
             LEFT JOIN presensi pr ON pr.pertemuan_id = pe.id AND pr.peserta_id = ?
             WHERE pe.pengampu_id = ?'
        );
        $attendanceQuery->execute([$participantId, $courseId]);
        $attendance = $attendanceQuery->fetch();
        $scores['kehadiran'] = (int) $attendance['total'] > 0
            ? ((float) $attendance['hadir'] / (int) $attendance['total']) * 100
            : 0;

        $weightTotal = array_sum(array_map(static fn($item) => (float) $item['bobot'], $weightRows));
        if (count($weightRows) !== 5 || abs($weightTotal - 100) > 0.001) {
            notice('Bobot penilaian belum lengkap atau totalnya bukan 100%. Periksa menu Bobot Penilaian.');
            go('dosen/nilai.php?pengampu=' . $courseId);
        }

        $pdo->beginTransaction();
        try {
            if ($participant['nilai_id']) {
                $gradeId = (int) $participant['nilai_id'];
            } else {
                $insertGrade = $pdo->prepare("INSERT INTO nilai (peserta_id, status_nilai) VALUES (?, 'draft')");
                $insertGrade->execute([$participantId]);
                $gradeId = (int) $pdo->lastInsertId();
            }

            $saveDetail = $pdo->prepare(
                'INSERT INTO detail_nilai (nilai_id, komponen_id, skor)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE skor = VALUES(skor)'
            );
            $finalScore = 0;
            foreach ($weightRows as $weightRow) {
                $key = $weightRow['kode_komponen'];
                $score = $scores[$key];
                $saveDetail->execute([$gradeId, $weightRow['id'], $score]);
                $finalScore += $score * (float) $weightRow['bobot'] / 100;
            }

            $grade = $finalScore >= 85 ? 'A' : ($finalScore >= 75 ? 'B' : ($finalScore >= 65 ? 'C' : ($finalScore >= 50 ? 'D' : 'E')));
            $updateGrade = $pdo->prepare(
                "UPDATE nilai SET nilai_akhir = ?, grade = ?, status_nilai = 'draft', finalized_at = NULL WHERE id = ?"
            );
            $updateGrade->execute([round($finalScore, 2), $grade, $gradeId]);

            if ($shouldFinalize) {
                if (count($weightRows) !== 5) {
                    throw new RuntimeException('Finalisasi ditolak karena komponen nilai belum lengkap.');
                }
                $finalize = $pdo->prepare(
                    "UPDATE nilai SET status_nilai = 'final', finalized_at = NOW() WHERE id = ? AND status_nilai = 'draft'"
                );
                $finalize->execute([$gradeId]);
                if ($finalize->rowCount() !== 1) {
                    throw new RuntimeException('Nilai tidak dapat difinalisasi.');
                }
            }

            $pdo->commit();
            audit(
                $shouldFinalize ? 'Menyimpan dan memfinalisasi nilai' : 'Menyimpan nilai draft',
                'nilai',
                $gradeId
            );
            notice(
                $shouldFinalize
                    ? 'Nilai terbaru berhasil disimpan, difinalisasi, dan dikunci.'
                    : 'Nilai berhasil disimpan sebagai draft. Periksa hasilnya sebelum finalisasi.'
            );
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        go('dosen/nilai.php?pengampu=' . $courseId);
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="panel mb-3">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-9">
            <label class="form-label">Mata Kuliah</label>
            <select class="form-select" name="pengampu" required>
                <option value="">Pilih mata kuliah</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= $courseId === (int) $course['id'] ? 'selected' : '' ?>>
                        <?= e($course['kode_mk'] . ' - ' . $course['nama_mk'] . ' · ' . $course['tahun_akademik'] . ' ' . $course['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100">Tampilkan Peserta</button>
        </div>
    </form>
    <small class="text-secondary">Nilai kehadiran dihitung dari presensi berstatus hadir dibandingkan seluruh pertemuan yang dibuat untuk mata kuliah ini.</small>
</div>

<?php if ($courseId > 0): ?>
    <div class="panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar nilai mahasiswa</h3>
                <p>Nilai harus disimpan sebagai draft sebelum dapat difinalisasi.</p>
            </div>
        </div>
        <?php if (!$students): ?>
            <div class="empty-state"><i class="bi bi-people"></i><strong>Belum ada peserta mata kuliah</strong></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Nilai Tugas</th>
                            <th>UTS</th>
                            <th>UAS</th>
                            <th>Sikap</th>
                            <th>Nilai Akhir</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= e(($student['nim'] ?: '-') . ' · ' . $student['nama']) ?></td>
                                <td colspan="7">
                                    <?php if ($student['status_nilai'] === 'final'): ?>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="badge text-bg-success">Final · <?= e($student['nilai_akhir']) ?> (<?= e($student['grade']) ?>)</span>
                                            <?php if ($student['pending_request']): ?>
                                                <span class="badge text-bg-warning">Izin menunggu Admin</span>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#request-<?= (int) $student['peserta_id'] ?>">Ajukan izin edit</button>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!$student['pending_request']): ?>
                                            <div class="collapse mt-2" id="request-<?= (int) $student['peserta_id'] ?>">
                                                <form method="post" class="row g-2">
                                                    <?= csrf() ?>
                                                    <input type="hidden" name="pengampu" value="<?= $courseId ?>">
                                                    <input type="hidden" name="peserta_id" value="<?= (int) $student['peserta_id'] ?>">
                                                    <div class="col-md-9"><textarea class="form-control" name="alasan" rows="2" minlength="10" placeholder="Jelaskan alasan perubahan nilai (minimal 10 karakter)" required></textarea></div>
                                                    <div class="col-md-3"><button class="btn btn-sm btn-primary w-100" name="request_edit" value="1">Kirim permintaan</button></div>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="post" class="row g-2 align-items-end">
                                            <?= csrf() ?>
                                            <input type="hidden" name="pengampu" value="<?= $courseId ?>">
                                            <input type="hidden" name="peserta_id" value="<?= (int) $student['peserta_id'] ?>">
                                            <?php foreach (['tugas' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS', 'sikap' => 'Sikap'] as $key => $label): ?>
                                                <div class="col">
                                                    <label class="form-label"><?= e($label) ?></label>
                                                    <input class="form-control" type="number" min="0" max="100" step="0.01" name="<?= e($key) ?>" value="<?= e($student['scores'][$key] ?? '') ?>" placeholder="0-100" required>
                                                </div>
                                            <?php endforeach; ?>
                                            <div class="col-auto">
                                                <button class="btn btn-sm btn-primary" name="save_grade" value="1">Simpan</button>
                                            </div>
                                            <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                                                <small class="text-secondary">Kehadiran: <?= number_format($student['attendance_score'], 2) ?>%</small>
                                                <?php if ($student['nilai_akhir'] !== null): ?>
                                                    <span class="badge text-bg-info">Draft: <?= e($student['nilai_akhir']) ?> (<?= e($student['grade']) ?>)</span>
                                                <?php endif; ?>
                                                <?php if (in_array($student['status_nilai'], ['draft', 'dibuka'], true)): ?>
                                                    <button class="btn btn-sm btn-outline-success" name="finalize" value="1" onclick="return confirm('Simpan nilai yang sedang diisi, lalu finalisasi dan kunci?')">Simpan, Finalisasi &amp; Kunci</button>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>