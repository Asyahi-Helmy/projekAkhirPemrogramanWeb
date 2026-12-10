<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');
$title = 'Izin Edit Nilai';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $requestId = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (str_starts_with($action, 'weight_')) {
        if (!in_array($action, ['weight_approve', 'weight_reject'], true)) {
            notice('Tindakan perubahan bobot tidak valid.');
            go('admin/izin.php');
        }
        $weightAction = $action === 'weight_approve' ? 'disetujui' : 'ditolak';
        $weightQuery = $pdo->prepare("SELECT * FROM izin_perubahan_bobot WHERE id = ? AND status = 'menunggu' FOR UPDATE");
        $pdo->beginTransaction();
        try {
            $weightQuery->execute([$requestId]);
            $weightRequest = $weightQuery->fetch();
            if (!$weightRequest) {
                throw new RuntimeException('Permintaan bobot tidak ditemukan atau sudah diproses.');
            }
            if ($weightAction === 'disetujui') {
                $proposed = json_decode($weightRequest['bobot_usulan'], true, 512, JSON_THROW_ON_ERROR);
                $expected = ['tugas', 'uts', 'uas', 'kehadiran', 'sikap'];
                if (!is_array($proposed) || count($proposed) !== 5 || abs(array_sum($proposed) - 100) > 0.001) {
                    throw new RuntimeException('Data bobot usulan tidak valid.');
                }
                $updateWeight = $pdo->prepare('UPDATE komponen_nilai SET bobot = ? WHERE pengampu_id = ? AND kode_komponen = ?');
                foreach ($expected as $key) {
                    if (!isset($proposed[$key])) {
                        throw new RuntimeException('Komponen bobot tidak lengkap.');
                    }
                    $updateWeight->execute([(float) $proposed[$key], $weightRequest['pengampu_id'], $key]);
                }

                $draftGrades = $pdo->prepare(
                    "SELECT n.id, COALESCE(SUM(dn.skor * kn.bobot / 100), 0) AS nilai_akhir
                     FROM nilai n
                     JOIN peserta_matakuliah pm ON pm.id = n.peserta_id
                     LEFT JOIN detail_nilai dn ON dn.nilai_id = n.id
                     LEFT JOIN komponen_nilai kn ON kn.id = dn.komponen_id
                     WHERE pm.pengampu_id = ? AND n.status_nilai = 'draft'
                     GROUP BY n.id"
                );
                $draftGrades->execute([$weightRequest['pengampu_id']]);
                $saveDraftGrade = $pdo->prepare(
                    "UPDATE nilai SET nilai_akhir = ?, grade = ? WHERE id = ? AND status_nilai = 'draft'"
                );
                foreach ($draftGrades->fetchAll() as $draftGrade) {
                    $finalScore = round((float) $draftGrade['nilai_akhir'], 2);
                    $grade = $finalScore >= 85 ? 'A' : ($finalScore >= 75 ? 'B' : ($finalScore >= 65 ? 'C' : ($finalScore >= 50 ? 'D' : 'E')));
                    $saveDraftGrade->execute([$finalScore, $grade, $draftGrade['id']]);
                }
            }
            $saveWeightRequest = $pdo->prepare('UPDATE izin_perubahan_bobot SET status = ?, diproses_oleh = ?, diproses_at = NOW() WHERE id = ?');
            $saveWeightRequest->execute([$weightAction, me()['id'], $requestId]);
            audit($weightAction === 'disetujui' ? 'Menyetujui perubahan bobot' : 'Menolak perubahan bobot', 'izin_perubahan_bobot', $requestId);
            $pdo->commit();
            notice($weightAction === 'disetujui' ? 'Perubahan bobot disetujui dan diterapkan.' : 'Permintaan perubahan bobot ditolak.');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            notice($error->getMessage());
        }
        go('admin/izin.php');
    }

    if (!in_array($action, ['approve', 'reject'], true)) {
        notice('Tindakan tidak valid.');
        go('admin/izin.php');
    }

    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare("SELECT id, nilai_id FROM izin_edit_nilai WHERE id = ? AND status = 'menunggu' FOR UPDATE");
        $find->execute([$requestId]);
        $request = $find->fetch();

        if (!$request) {
            $pdo->rollBack();
            notice('Permintaan tidak ditemukan atau sudah diproses.');
            go('admin/izin.php');
        }

        if ($action === 'approve') {
            $updateRequest = $pdo->prepare("UPDATE izin_edit_nilai SET status = 'disetujui', disetujui_oleh = ?, disetujui_at = NOW() WHERE id = ?");
            $updateRequest->execute([me()['id'], $requestId]);
            $updateGrade = $pdo->prepare("UPDATE nilai SET status_nilai = 'dibuka', finalized_at = NULL WHERE id = ? AND status_nilai = 'final'");
            $updateGrade->execute([$request['nilai_id']]);
            audit('Menyetujui izin edit nilai', 'izin_edit_nilai', $requestId);
            notice('Izin edit nilai disetujui. Dosen dapat memperbarui nilai tersebut.');
        } else {
            $updateRequest = $pdo->prepare("UPDATE izin_edit_nilai SET status = 'ditolak', disetujui_oleh = ?, disetujui_at = NOW() WHERE id = ?");
            $updateRequest->execute([me()['id'], $requestId]);
            audit('Menolak izin edit nilai', 'izin_edit_nilai', $requestId);
            notice('Permintaan izin edit nilai ditolak.');
        }

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    go('admin/izin.php');
}

$rows = $pdo->query(
    'SELECT i.*, u.nama AS nama_dosen, n.nilai_akhir, n.grade,
            m.kode_mk, m.nama_mk, pmhs.nim, umhs.nama AS nama_mahasiswa,
            p.tahun_akademik, p.semester
     FROM izin_edit_nilai i
     JOIN users u ON u.id = i.dosen_id
     JOIN nilai n ON n.id = i.nilai_id
     JOIN peserta_matakuliah ps ON ps.id = n.peserta_id
     JOIN mahasiswa pmhs ON pmhs.id = ps.mahasiswa_id
     JOIN users umhs ON umhs.id = pmhs.user_id
     JOIN pengampu_matakuliah pa ON pa.id = ps.pengampu_id
     JOIN mata_kuliah m ON m.id = pa.mata_kuliah_id
     JOIN periode_akademik p ON p.id = pa.periode_id
     ORDER BY FIELD(i.status, "menunggu", "disetujui", "ditolak"), i.created_at DESC'
)->fetchAll();

$pendingCount = count(array_filter($rows, static fn($row) => $row['status'] === 'menunggu'));
$weightRows = $pdo->query(
    'SELECT ib.*, u.nama AS nama_dosen, mk.kode_mk, mk.nama_mk, pa.tahun_akademik, pa.semester
     FROM izin_perubahan_bobot ib
     JOIN users u ON u.id = ib.dosen_user_id
     JOIN pengampu_matakuliah p ON p.id = ib.pengampu_id
     JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
     JOIN periode_akademik pa ON pa.id = p.periode_id
     ORDER BY FIELD(ib.status, "menunggu", "disetujui", "ditolak"), ib.created_at DESC'
)->fetchAll();
$pendingWeightCount = count(array_filter($weightRows, static fn($row) => $row['status'] === 'menunggu'));
include __DIR__ . '/../../includes/header.php';
?>
<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Permintaan perubahan nilai</h3>
            <p>Periksa alasan dosen sebelum membuka kembali nilai yang sudah final.</p>
        </div>
        <span class="badge text-bg-<?= $pendingCount > 0 ? 'warning' : 'success' ?>">
            <?= $pendingCount ?> menunggu
        </span>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <strong>Belum ada permintaan izin edit nilai</strong>
            <span>Permintaan dari dosen akan muncul di halaman ini.</span>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Dosen</th>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>Nilai Saat Ini</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['nama_dosen']) ?></td>
                            <td><?= e(($row['nim'] ?: '-') . ' · ' . $row['nama_mahasiswa']) ?></td>
                            <td>
                                <?= e($row['kode_mk'] . ' · ' . $row['nama_mk']) ?>
                                <small class="d-block text-secondary"><?= e($row['tahun_akademik'] . ' ' . $row['semester']) ?></small>
                            </td>
                            <td><?= e($row['nilai_akhir'] ?? '-') ?> (<?= e($row['grade'] ?? '-') ?>)</td>
                            <td class="reason-cell"><?= nl2br(e($row['alasan'])) ?></td>
                            <td>
                                <?php
                                $statusClass = match ($row['status']) {
                                    'menunggu' => 'warning',
                                    'disetujui' => 'success',
                                    default => 'secondary',
                                };
                                ?>
                                <span class="badge text-bg-<?= $statusClass ?>"><?= e(ucfirst($row['status'])) ?></span>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'menunggu'): ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <form method="post" onsubmit="return confirm('Setujui izin edit nilai ini?')">
                                            <?= csrf() ?>
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button class="btn btn-sm btn-success">Setujui</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Tolak permintaan izin edit nilai ini?')">
                                            <?= csrf() ?>
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button class="btn btn-sm btn-outline-danger">Tolak</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <small class="text-secondary"><?= e($row['disetujui_at'] ?? '-') ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<div class="panel mt-4">
    <div class="panel-heading">
        <div>
            <h3>Permintaan perubahan bobot</h3>
            <p>Bobot baru hanya diterapkan setelah persetujuan Admin.</p>
        </div>
        <span class="badge text-bg-<?= $pendingWeightCount > 0 ? 'warning' : 'success' ?>">
            <?= $pendingWeightCount ?> menunggu
        </span>
    </div>
    <?php if (!$weightRows): ?>
        <div class="empty-state">Belum ada permintaan perubahan bobot.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Dosen</th>
                        <th>Mata Kuliah</th>
                        <th>Usulan Bobot</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($weightRows as $weightRow): ?>
                        <?php $proposedWeights = json_decode($weightRow['bobot_usulan'], true) ?: []; ?>
                        <tr>
                            <td><?= e($weightRow['nama_dosen']) ?></td>
                            <td>
                                <?= e($weightRow['kode_mk'] . ' · ' . $weightRow['nama_mk']) ?>
                                <small class="d-block text-secondary"><?= e($weightRow['tahun_akademik'] . ' ' . $weightRow['semester']) ?></small>
                            </td>
                            <td>
                                <?php foreach ($proposedWeights as $key => $value): ?>
                                    <span class="d-block small"><?= e(ucfirst($key)) ?>: <?= e($value) ?>%</span>
                                <?php endforeach; ?>
                            </td>
                            <td><?= e($weightRow['alasan']) ?></td>
                            <td><?= e(ucfirst($weightRow['status'])) ?></td>
                            <td>
                                <?php if ($weightRow['status'] === 'menunggu'): ?>
                                    <div class="d-flex gap-1">
                                        <form method="post" onsubmit="return confirm('Setujui perubahan bobot ini?')">
                                            <?= csrf() ?>
                                            <input type="hidden" name="id" value="<?= (int) $weightRow['id'] ?>">
                                            <input type="hidden" name="action" value="weight_approve">
                                            <button class="btn btn-sm btn-success" type="submit">Setujui</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Tolak perubahan bobot ini?')">
                                            <?= csrf() ?>
                                            <input type="hidden" name="id" value="<?= (int) $weightRow['id'] ?>">
                                            <input type="hidden" name="action" value="weight_reject">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <small class="text-secondary"><?= e($weightRow['diproses_at'] ?? '-') ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>