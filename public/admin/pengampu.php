<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');

$title = 'Dosen Pengampu';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'create';
    $assignmentId = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $participantCheck = $pdo->prepare('SELECT COUNT(*) FROM peserta_matakuliah WHERE pengampu_id = ?');
        $participantCheck->execute([$assignmentId]);
        if ((int) $participantCheck->fetchColumn() > 0) {
            notice('Penugasan tidak dapat dihapus karena masih memiliki peserta. Keluarkan peserta terlebih dahulu.');
        } else {
            $pdo->prepare('DELETE FROM pengampu_matakuliah WHERE id = ?')->execute([$assignmentId]);
            audit('Menghapus penugasan dosen', 'pengampu_matakuliah', $assignmentId);
            notice('Penugasan dosen berhasil dihapus.');
        }
        go('admin/pengampu.php');
    }

    $mataKuliahId = (int) ($_POST['mk'] ?? 0);
    $dosenId = (int) ($_POST['dosen'] ?? 0);
    $periodeId = (int) ($_POST['periode'] ?? 0);

    try {
        $pdo->beginTransaction();

        $checkDosen = $pdo->prepare(
            'SELECT COUNT(*) FROM dosen WHERE id = ? AND nidn IS NOT NULL AND nidn <> ""'
        );
        $checkDosen->execute([$dosenId]);

        if (!$checkDosen->fetchColumn()) {
            throw new RuntimeException('NIDN dosen belum dilengkapi.');
        }

        if ($action === 'update') {
            $updateAssignment = $pdo->prepare(
                'UPDATE pengampu_matakuliah
                 SET mata_kuliah_id = ?, dosen_id = ?, periode_id = ?
                 WHERE id = ?'
            );
            $updateAssignment->execute([$mataKuliahId, $dosenId, $periodeId, $assignmentId]);
            $pengampuId = $assignmentId;
            $pdo->commit();
            audit('Mengubah penugasan dosen', 'pengampu_matakuliah', $pengampuId);
            notice('Penugasan dosen berhasil diperbarui. Bobot yang sudah ada tetap dipertahankan.');
            go('admin/pengampu.php');
        }

        $insertPengampu = $pdo->prepare(
            'INSERT INTO pengampu_matakuliah (mata_kuliah_id, dosen_id, periode_id)
             VALUES (?, ?, ?)'
        );
        $insertPengampu->execute([$mataKuliahId, $dosenId, $periodeId]);

        $pengampuId = (int) $pdo->lastInsertId();
        $defaultComponents = [
            ['tugas', 'Tugas', 20, 1],
            ['uts', 'UTS', 25, 2],
            ['uas', 'UAS', 30, 3],
            ['kehadiran', 'Kehadiran', 15, 4],
            ['sikap', 'Sikap', 10, 5],
        ];

        $insertComponent = $pdo->prepare(
            'INSERT INTO komponen_nilai
                (pengampu_id, kode_komponen, nama_komponen, bobot, urutan)
             VALUES (?, ?, ?, ?, ?)'
        );

        foreach ($defaultComponents as $component) {
            $insertComponent->execute([
                $pengampuId,
                $component[0],
                $component[1],
                $component[2],
                $component[3],
            ]);
        }

        $pdo->commit();
        notice('Dosen pengampu berhasil ditetapkan. Bobot default penilaian telah dibuat.');
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        notice('Penetapan gagal. Periksa kelengkapan data dan pastikan mata kuliah belum memiliki dosen pada periode tersebut.');
    }

    go('admin/pengampu.php');
}

$mataKuliah = $pdo->query(
    'SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY kode_mk'
)->fetchAll();

$dosen = $pdo->query(
    'SELECT d.id, u.nama, d.nidn
     FROM dosen d
     JOIN users u ON u.id = d.user_id
     WHERE u.status = "aktif"
       AND d.nidn IS NOT NULL
       AND d.nidn <> ""
     ORDER BY u.nama'
)->fetchAll();

$periode = $pdo->query(
    'SELECT id, tahun_akademik, semester
     FROM periode_akademik
     ORDER BY id DESC'
)->fetchAll();

$rows = $pdo->query(
    'SELECT
        x.id,
        mk.kode_mk,
        mk.nama_mk,
        u.nama,
        d.nidn,
        pa.tahun_akademik,
        pa.semester
     FROM pengampu_matakuliah x
     JOIN mata_kuliah mk ON mk.id = x.mata_kuliah_id
     JOIN dosen d ON d.id = x.dosen_id
     JOIN users u ON u.id = d.user_id
     JOIN periode_akademik pa ON pa.id = x.periode_id
     ORDER BY x.id DESC'
)->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editAssignment = null;
if ($editId > 0) {
    $editQuery = $pdo->prepare('SELECT * FROM pengampu_matakuliah WHERE id = ?');
    $editQuery->execute([$editId]);
    $editAssignment = $editQuery->fetch() ?: null;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-intro">
    <div>
        <span class="eyebrow">PENUGASAN PENGAJAR</span>
        <h2>Atur dosen pengampu mata kuliah</h2>
        <p>
            Setiap mata kuliah hanya memiliki satu dosen pengampu dalam satu periode akademik.
            Penugasan dilakukan oleh Admin, bukan oleh dosen.
        </p>
    </div>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Form penetapan dosen</h3>
            <p>Pilih mata kuliah, dosen dengan NIDN, dan periode akademik.</p>
        </div>
        <span class="soft-icon">
            <i class="bi bi-person-workspace"></i>
        </span>
    </div>

    <?php if (!$mataKuliah || !$dosen || !$periode): ?>
        <div class="empty-notice">
            <i class="bi bi-clipboard2-check"></i>
            <div>
                <b>Lengkapi data sebelum membuat penugasan</b>
                <p>Form penetapan akan aktif setelah tiga data berikut tersedia:</p>
                <ol>
                    <?php if (!$mataKuliah): ?>
                        <li><strong>Mata kuliah:</strong> tambahkan data melalui menu Mata Kuliah.</li>
                    <?php endif; ?>
                    <?php if (!$dosen): ?>
                        <li><strong>Akun dosen:</strong> buat akun dengan role Dosen dan isi NIDN pada menu Pengguna.</li>
                    <?php endif; ?>
                    <?php if (!$periode): ?>
                        <li><strong>Periode akademik:</strong> buat tahun akademik dan semester melalui menu Periode Akademik.</li>
                    <?php endif; ?>
                </ol>
            </div>
        </div>
    <?php else: ?>
        <form method="post" class="row g-3">
            <?= csrf() ?>
            <input type="hidden" name="action" value="<?= $editAssignment ? 'update' : 'create' ?>">
            <input type="hidden" name="id" value="<?= (int) ($editAssignment['id'] ?? 0) ?>">

            <div class="col-lg-5">
                <label class="form-label" for="mataKuliah">Mata kuliah</label>
                <select class="form-select" id="mataKuliah" name="mk" required>
                    <option value="">Pilih mata kuliah</option>
                    <?php foreach ($mataKuliah as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (int) ($editAssignment['mata_kuliah_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['kode_mk'] . ' · ' . $item['nama_mk']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-4">
                <label class="form-label" for="dosen">Dosen pengampu</label>
                <select class="form-select" id="dosen" name="dosen" required>
                    <option value="">Pilih dosen</option>
                    <?php foreach ($dosen as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (int) ($editAssignment['dosen_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['nama'] . ' · NIDN ' . $item['nidn']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3">
                <label class="form-label" for="periode">Periode akademik</label>
                <select class="form-select" id="periode" name="periode" required>
                    <option value="">Pilih periode</option>
                    <?php foreach ($periode as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (int) ($editAssignment['periode_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['tahun_akademik'] . ' · ' . $item['semester']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-primary px-4" type="submit">
                    <i class="bi bi-check2-circle me-1"></i>
                    <?= $editAssignment ? 'Simpan Perubahan' : 'Tetapkan dosen' ?>
                </button>
                <?php if ($editAssignment): ?>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/pengampu.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar dosen pengampu</h3>
            <p><?= count($rows) ?> penugasan tercatat</p>
        </div>
        <span class="soft-icon">
            <i class="bi bi-journal-check"></i>
        </span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Kode MK</th>
                    <th>Mata Kuliah</th>
                    <th>Dosen Pengampu</th>
                    <th>NIDN</th>
                    <th>Periode Akademik</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <span class="code-pill"><?= e($row['kode_mk']) ?></span>
                        </td>
                        <td class="fw-semibold"><?= e($row['nama_mk']) ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['nidn'] ?: '-') ?></td>
                        <td><?= e($row['tahun_akademik'] . ' · ' . $row['semester']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $row['id'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus penugasan dosen ini?')">
                                <?= csrf() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            Belum ada dosen pengampu. Tetapkan dosen menggunakan formulir di atas.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>