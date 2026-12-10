<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');

$title = 'Informasi Akademik';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $delete = $pdo->prepare('DELETE FROM informasi_akademik WHERE id = ?');
        $delete->execute([$id]);
        audit('Menghapus informasi akademik', 'informasi_akademik', $id);
        notice('Informasi berhasil dihapus.');
    } else {
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $kategori = $_POST['kategori'] ?? 'umum';
        $status = $_POST['status'] ?? 'terbit';
        $allowedCategories = ['umum', 'akademik', 'jadwal'];
        $allowedStatuses = ['draft', 'terbit', 'arsip'];

        if ($judul === '' || $isi === '' || !in_array($kategori, $allowedCategories, true) || !in_array($status, $allowedStatuses, true)) {
            notice('Lengkapi informasi dengan data yang valid.');
        } elseif ($action === 'update' && $id > 0) {
            $update = $pdo->prepare(
                'UPDATE informasi_akademik
                 SET judul = ?, isi = ?, kategori = ?, status = ?
                 WHERE id = ?'
            );
            $update->execute([$judul, $isi, $kategori, $status, $id]);
            audit('Mengubah informasi akademik', 'informasi_akademik', $id);
            notice('Informasi berhasil diperbarui.');
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO informasi_akademik
                    (judul, isi, kategori, dibuat_oleh, status)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$judul, $isi, $kategori, me()['id'], $status]);
            audit('Membuat informasi akademik', 'informasi_akademik', (int) $pdo->lastInsertId());
            notice('Informasi berhasil disimpan.');
        }
    }

    go('admin/informasi.php');
}

$editId = (int) ($_GET['edit'] ?? 0);
$editItem = null;
if ($editId > 0) {
    $editQuery = $pdo->prepare('SELECT * FROM informasi_akademik WHERE id = ?');
    $editQuery->execute([$editId]);
    $editItem = $editQuery->fetch() ?: null;
}

$rows = $pdo->query(
    'SELECT i.*, u.nama
     FROM informasi_akademik i
     JOIN users u ON u.id = i.dibuat_oleh
     ORDER BY i.id DESC'
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-intro">
    <div>
        <span class="eyebrow">PENGELOLAAN PENGUMUMAN</span>
        <h2>Informasi Akademik</h2>
        <p>Buat, perbarui, terbitkan, atau arsipkan informasi kampus.</p>
    </div>
</div>

<section class="panel mb-3">
    <div class="panel-heading">
        <div>
            <h3><?= $editItem ? 'Edit Informasi' : 'Buat Informasi' ?></h3>
            <p>Informasi berstatus draft dan arsip tidak ditampilkan sebagai pengumuman aktif.</p>
        </div>
    </div>
    <form method="post" class="row g-3">
        <?= csrf() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editItem['id'] ?? 0) ?>">
        <div class="col-md-8">
            <label class="form-label">Judul</label>
            <input class="form-control" name="judul" value="<?= e($editItem['judul'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Kategori</label>
            <select class="form-select" name="kategori">
                <?php foreach (['umum' => 'Umum', 'akademik' => 'Akademik', 'jadwal' => 'Jadwal'] as $key => $label): ?>
                    <option value="<?= $key ?>" <?= ($editItem['kategori'] ?? 'umum') === $key ? 'selected' : '' ?>>
                        <?= $label ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label">Isi informasi</label>
            <textarea class="form-control" name="isi" rows="5" required><?= e($editItem['isi'] ?? '') ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <?php foreach (['draft' => 'Draft', 'terbit' => 'Terbit', 'arsip' => 'Diarsipkan'] as $key => $label): ?>
                    <option value="<?= $key ?>" <?= ($editItem['status'] ?? 'terbit') === $key ? 'selected' : '' ?>>
                        <?= $label ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" type="submit">
                <?= $editItem ? 'Simpan Perubahan' : 'Simpan Informasi' ?>
            </button>
            <?php if ($editItem): ?>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/informasi.php">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar Informasi</h3>
            <p><?= count($rows) ?> informasi tercatat</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Dibuat oleh</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['judul']) ?></strong>
                            <div class="small text-secondary"><?= nl2br(e($row['isi'])) ?></div>
                        </td>
                        <td><?= e(ucfirst($row['kategori'])) ?></td>
                        <td><?= e(ucfirst($row['status'])) ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $row['id'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus informasi ini?')">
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
                        <td colspan="5" class="empty-state">Belum ada informasi akademik.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
