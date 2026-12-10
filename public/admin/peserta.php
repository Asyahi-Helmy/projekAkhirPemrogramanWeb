<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');

$title = 'Peserta Mata Kuliah';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'create';
    $participantId = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $cancel = $pdo->prepare("UPDATE peserta_matakuliah SET status = 'batal' WHERE id = ? AND status = 'aktif'");
        $cancel->execute([$participantId]);
        audit('Membatalkan pendaftaran peserta mata kuliah', 'peserta_matakuliah', $participantId);
        notice('Pendaftaran peserta dinonaktifkan. Riwayat nilai dan presensi tetap dipertahankan.');
        go('admin/peserta.php');
    }

    $pengampuId = (int) ($_POST['pengampu'] ?? 0);
    $mahasiswaId = (int) ($_POST['mhs'] ?? 0);

    try {
        $checkMahasiswa = $pdo->prepare(
            'SELECT COUNT(*)
             FROM mahasiswa
             WHERE id = ? AND nim IS NOT NULL AND nim <> ""'
        );
        $checkMahasiswa->execute([$mahasiswaId]);

        if (!$checkMahasiswa->fetchColumn()) {
            throw new RuntimeException('NIM mahasiswa belum dilengkapi.');
        }

        if ($action === 'update') {
            $updateParticipant = $pdo->prepare(
                "UPDATE peserta_matakuliah SET pengampu_id = ?, mahasiswa_id = ?, status = 'aktif' WHERE id = ?"
            );
            $updateParticipant->execute([$pengampuId, $mahasiswaId, $participantId]);
            audit('Mengubah pendaftaran peserta mata kuliah', 'peserta_matakuliah', $participantId);
            notice('Pendaftaran peserta berhasil diperbarui.');
        } else {
            $insertParticipant = $pdo->prepare(
                'INSERT INTO peserta_matakuliah (pengampu_id, mahasiswa_id)
                 VALUES (?, ?)'
            );
            $insertParticipant->execute([$pengampuId, $mahasiswaId]);
            audit('Mendaftarkan peserta mata kuliah', 'peserta_matakuliah', (int) $pdo->lastInsertId());
            notice('Mahasiswa berhasil didaftarkan ke mata kuliah.');
        }
    } catch (Throwable $error) {
        notice('Pendaftaran gagal. Periksa pilihan, NIM mahasiswa, atau kemungkinan sudah terdaftar.');
    }

    go('admin/peserta.php');
}

$pengampu = $pdo->query(
    'SELECT
        x.id,
        m.kode_mk,
        m.nama_mk,
        u.nama AS dosen,
        pa.tahun_akademik,
        pa.semester
     FROM pengampu_matakuliah x
     JOIN mata_kuliah m ON m.id = x.mata_kuliah_id
     JOIN dosen d ON d.id = x.dosen_id
     JOIN users u ON u.id = d.user_id
     JOIN periode_akademik pa ON pa.id = x.periode_id
     ORDER BY pa.id DESC, m.kode_mk'
)->fetchAll();

$mahasiswa = $pdo->query(
    'SELECT m.id, m.nim, u.nama
     FROM mahasiswa m
     JOIN users u ON u.id = m.user_id
     WHERE u.status = "aktif"
       AND m.nim IS NOT NULL
       AND m.nim <> ""
     ORDER BY u.nama'
)->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editParticipant = null;
if ($editId > 0) {
    $editQuery = $pdo->prepare(
        'SELECT id, pengampu_id, mahasiswa_id
         FROM peserta_matakuliah
         WHERE id = ? AND status = "aktif"'
    );
    $editQuery->execute([$editId]);
    $editParticipant = $editQuery->fetch() ?: null;
}

$search = trim($_GET['q'] ?? '');
$participantSql =
    'SELECT
        pm.id AS peserta_id,
        m.nim,
        u.nama,
        mk.kode_mk,
        mk.nama_mk,
        pa.tahun_akademik,
        pa.semester
     FROM peserta_matakuliah pm
     JOIN mahasiswa m ON m.id = pm.mahasiswa_id
     JOIN users u ON u.id = m.user_id
     JOIN pengampu_matakuliah x ON x.id = pm.pengampu_id
     JOIN mata_kuliah mk ON mk.id = x.mata_kuliah_id
     JOIN periode_akademik pa ON pa.id = x.periode_id
     WHERE pm.status = "aktif"';
$participantParams = [];

if ($search !== '') {
    $participantSql .=
        ' AND (m.nim LIKE ? OR u.nama LIKE ? OR mk.kode_mk LIKE ?
'
        . ' OR mk.nama_mk LIKE ? OR pa.tahun_akademik LIKE ?)';
    $like = '%' . $search . '%';
    $participantParams = [$like, $like, $like, $like, $like];
}

$participantSql .= ' ORDER BY mk.kode_mk, u.nama';
$participantQuery = $pdo->prepare($participantSql);
$participantQuery->execute($participantParams);
$rows = $participantQuery->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-intro">
    <div>
        <span class="eyebrow">REGISTRASI PERKULIAHAN</span>
        <h2>Daftarkan mahasiswa ke mata kuliah</h2>
        <p>
            Admin menentukan mata kuliah yang diikuti setiap mahasiswa.
            Mahasiswa hanya dapat melihat mata kuliah dan nilai miliknya sendiri.
        </p>
    </div>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Form pendaftaran peserta</h3>
            <p>Pilihan mata kuliah menampilkan dosen dan periode agar tidak tertukar.</p>
        </div>
        <span class="soft-icon">
            <i class="bi bi-person-plus"></i>
        </span>
    </div>

    <?php if (!$pengampu || !$mahasiswa): ?>
        <div class="empty-notice">
            <i class="bi bi-clipboard2-check"></i>
            <div>
                <b>Lengkapi data sebelum mendaftarkan peserta</b>
                <p>Form pendaftaran membutuhkan dua data berikut:</p>
                <ol>
                    <?php if (!$pengampu): ?>
                        <li><strong>Penugasan dosen:</strong> tetapkan dosen pengampu pada menu Dosen Pengampu.</li>
                    <?php endif; ?>
                    <?php if (!$mahasiswa): ?>
                        <li><strong>Akun mahasiswa:</strong> buat akun dengan role Mahasiswa dan isi NIM pada menu Pengguna.</li>
                    <?php endif; ?>
                </ol>
            </div>
        </div>
    <?php else: ?>
        <form method="post" class="row g-3">
            <?= csrf() ?>
            <input type="hidden" name="action" value="<?= $editParticipant ? 'update' : 'create' ?>">
            <input type="hidden" name="id" value="<?= (int) ($editParticipant['id'] ?? 0) ?>">

            <div class="col-lg-7">
                <label class="form-label" for="pengampu">Mata kuliah dan periode</label>
                <select class="form-select" id="pengampu" name="pengampu" required>
                    <option value="">Pilih mata kuliah</option>
                    <?php foreach ($pengampu as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (int) ($editParticipant['pengampu_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= e(
                                $item['kode_mk'] . ' · ' . $item['nama_mk']
                                    . ' | ' . $item['dosen']
                                    . ' | ' . $item['tahun_akademik'] . ' ' . $item['semester']
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3">
                <label class="form-label" for="mahasiswa">Mahasiswa</label>
                <select class="form-select" id="mahasiswa" name="mhs" required>
                    <option value="">Pilih mahasiswa</option>
                    <?php foreach ($mahasiswa as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (int) ($editParticipant['mahasiswa_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['nim'] . ' · ' . $item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-plus-lg me-1"></i>
                    <?= $editParticipant ? 'Simpan Perubahan' : 'Daftarkan' ?>
                </button>
                <?php if ($editParticipant): ?>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/peserta.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar peserta mata kuliah</h3>
            <p><?= count($rows) ?> pendaftaran aktif</p>
        </div>
        <span class="soft-icon">
            <i class="bi bi-people"></i>
        </span>
    </div>

    <form method="get" class="row g-2 mb-3">
        <div class="col-md-10">
            <input
                class="form-control"
                name="q"
                value="<?= e($search) ?>"
                placeholder="Cari NIM, nama mahasiswa, kode/nama mata kuliah, atau tahun akademik"
            >
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-primary w-100" type="submit">Cari</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Kode MK</th>
                    <th>Mata Kuliah</th>
                    <th>Periode</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <span class="code-pill"><?= e($row['nim'] ?: '-') ?></span>
                        </td>
                        <td class="fw-semibold"><?= e($row['nama']) ?></td>
                        <td><?= e($row['kode_mk']) ?></td>
                        <td><?= e($row['nama_mk']) ?></td>
                        <td><?= e($row['tahun_akademik'] . ' · ' . $row['semester']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $row['peserta_id'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Keluarkan mahasiswa dari mata kuliah ini?')">
                                <?= csrf() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['peserta_id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Keluarkan</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            Belum ada mahasiswa yang didaftarkan ke mata kuliah.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>