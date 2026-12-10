<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');

$title = 'Periode Akademik';
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $tahun = trim($_POST['tahun'] ?? '');
    $semester = $_POST['semester'] ?? '';
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    if (!preg_match('/^\d{4}\/\d{4}$/', $tahun) || !in_array($semester, ['Ganjil', 'Genap', 'Pendek'], true)) {
        notice('Tahun akademik atau semester tidak valid.');
        go('admin/periode.php');
    }

    try {
        $pdo->beginTransaction();

        if ($aktif === 1) {
            $pdo->exec('UPDATE periode_akademik SET is_active = 0');
        }

        if ($action === 'update') {
            $stmt = $pdo->prepare(
                'UPDATE periode_akademik
                 SET tahun_akademik = ?, semester = ?, is_active = ?
                 WHERE id = ?'
            );
            $stmt->execute([$tahun, $semester, $aktif, $id]);
            audit('Mengubah periode akademik', 'periode_akademik', $id);
            notice('Periode akademik berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO periode_akademik (tahun_akademik, semester, is_active)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$tahun, $semester, $aktif]);
            $newId = (int) $pdo->lastInsertId();
            audit('Menambahkan periode akademik', 'periode_akademik', $newId);
            notice('Periode akademik berhasil ditambahkan.');
        }

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        notice('Gagal menyimpan periode. Periksa kemungkinan tahun dan semester sudah terdaftar.');
    }

    go('admin/periode.php');
}

if (isset($_GET['del'])) {
    $id = (int) $_GET['del'];

    try {
        $stmt = $pdo->prepare('DELETE FROM periode_akademik WHERE id = ?');
        $stmt->execute([$id]);
        audit('Menghapus periode akademik', 'periode_akademik', $id);
        notice('Periode akademik berhasil dihapus.');
    } catch (PDOException $error) {
        notice('Periode tidak dapat dihapus karena sudah digunakan dalam penugasan dosen.');
    }

    go('admin/periode.php');
}

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM periode_akademik WHERE id = ?');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch() ?: null;
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM periode_akademik';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE tahun_akademik LIKE ? OR semester LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like];
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<section class="panel mb-3">
    <div class="panel-heading">
        <div>
            <h3><?= $editRow ? 'Edit periode akademik' : 'Tambah periode akademik' ?></h3>
            <p>Hanya satu periode yang dapat berstatus aktif pada satu waktu.</p>
        </div>
    </div>
    <form method="post" class="row g-3">
        <?= csrf() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editRow['id'] ?? 0) ?>">
        <div class="col-md-4">
            <label class="form-label" for="tahun">Tahun akademik</label>
            <input class="form-control" id="tahun" name="tahun" placeholder="2026/2027" value="<?= e($editRow['tahun_akademik'] ?? '') ?>" pattern="[0-9]{4}/[0-9]{4}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="semester">Semester</label>
            <select class="form-select" id="semester" name="semester" required>
                <?php foreach (['Ganjil', 'Genap', 'Pendek'] as $option): ?>
                    <option value="<?= e($option) ?>" <?= ($editRow['semester'] ?? 'Ganjil') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="aktif" id="aktif" <?= !empty($editRow['is_active']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="aktif">Jadikan periode aktif</label>
            </div>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit"><?= $editRow ? 'Simpan' : 'Tambah' ?></button>
        </div>
        <?php if ($editRow): ?>
            <div class="col-12"><a href="<?= BASE_URL ?>/admin/periode.php">Batal edit</a></div>
        <?php endif; ?>
    </form>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar periode akademik</h3>
            <p><?= count($rows) ?> data ditampilkan</p>
        </div>
    </div>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-10"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari tahun akademik atau semester"></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Tahun</th><th>Semester</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['tahun_akademik']) ?></td>
                    <td><?= e($row['semester']) ?></td>
                    <td><?= $row['is_active'] ? '<span class="badge text-bg-success">Aktif</span>' : 'Arsip' ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $row['id'] ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-danger" data-confirm="Hapus periode ini?" href="?del=<?= (int) $row['id'] ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="4" class="text-center text-secondary">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
