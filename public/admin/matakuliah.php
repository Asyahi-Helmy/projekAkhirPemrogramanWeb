<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');

$title = 'Mata Kuliah';
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $kode = strtoupper(trim($_POST['kode'] ?? ''));
    $nama = trim($_POST['nama'] ?? '');
    $sks = (int) ($_POST['sks'] ?? 0);
    $prodi = trim($_POST['prodi'] ?? '');

    if ($kode === '' || $nama === '' || $sks < 1 || $sks > 6) {
        notice('Data mata kuliah belum valid.');
        go('admin/matakuliah.php');
    }

    try {
        if ($action === 'update') {
            $stmt = $pdo->prepare(
                'UPDATE mata_kuliah
                 SET kode_mk = ?, nama_mk = ?, sks = ?, program_studi = ?
                 WHERE id = ?'
            );
            $stmt->execute([$kode, $nama, $sks, $prodi ?: null, $id]);
            audit('Mengubah data mata kuliah', 'mata_kuliah', $id);
            notice('Data mata kuliah berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, program_studi)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$kode, $nama, $sks, $prodi ?: null]);
            audit('Menambahkan mata kuliah', 'mata_kuliah', (int) $pdo->lastInsertId());
            notice('Mata kuliah berhasil ditambahkan.');
        }
    } catch (PDOException $error) {
        notice('Gagal menyimpan. Pastikan kode mata kuliah belum digunakan.');
    }

    go('admin/matakuliah.php');
}

if (isset($_GET['del'])) {
    $id = (int) $_GET['del'];

    try {
        $stmt = $pdo->prepare('DELETE FROM mata_kuliah WHERE id = ?');
        $stmt->execute([$id]);
        audit('Menghapus mata kuliah', 'mata_kuliah', $id);
        notice('Mata kuliah berhasil dihapus.');
    } catch (PDOException $error) {
        notice('Mata kuliah tidak dapat dihapus karena sudah digunakan dalam penugasan dosen.');
    }

    go('admin/matakuliah.php');
}

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE id = ?');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch() ?: null;
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM mata_kuliah';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE kode_mk LIKE ? OR nama_mk LIKE ? OR program_studi LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY kode_mk';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<section class="panel mb-3">
    <div class="panel-heading">
        <div>
            <h3><?= $editRow ? 'Edit mata kuliah' : 'Tambah mata kuliah' ?></h3>
            <p>Kelola data mata kuliah yang tersedia di SIAKAD.</p>
        </div>
    </div>
    <form method="post" class="row g-3">
        <?= csrf() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editRow['id'] ?? 0) ?>">
        <div class="col-md-2">
            <label class="form-label" for="kode">Kode MK</label>
            <input class="form-control" id="kode" name="kode" value="<?= e($editRow['kode_mk'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="nama">Nama mata kuliah</label>
            <input class="form-control" id="nama" name="nama" value="<?= e($editRow['nama_mk'] ?? '') ?>" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="sks">SKS</label>
            <input class="form-control" type="number" min="1" max="6" id="sks" name="sks" value="<?= e($editRow['sks'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="prodi">Program studi</label>
            <input class="form-control" id="prodi" name="prodi" value="<?= e($editRow['program_studi'] ?? '') ?>">
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit"><?= $editRow ? 'Simpan' : 'Tambah' ?></button>
        </div>
        <?php if ($editRow): ?>
            <div class="col-12"><a href="<?= BASE_URL ?>/admin/matakuliah.php">Batal edit</a></div>
        <?php endif; ?>
    </form>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar mata kuliah</h3>
            <p><?= count($rows) ?> data ditampilkan</p>
        </div>
    </div>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-10">
            <input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari kode, nama mata kuliah, atau program studi">
        </div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Kode</th><th>Nama</th><th>SKS</th><th>Program Studi</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['kode_mk']) ?></td>
                    <td><?= e($row['nama_mk']) ?></td>
                    <td><?= (int) $row['sks'] ?></td>
                    <td><?= e($row['program_studi'] ?: '-') ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $row['id'] ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-danger" data-confirm="Hapus mata kuliah ini?" href="?del=<?= (int) $row['id'] ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-center text-secondary">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
