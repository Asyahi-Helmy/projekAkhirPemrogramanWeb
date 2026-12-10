
<?php

require_once __DIR__ . '/../../includes/functions.php';

role_required('admin');

$title = 'Audit Log';

// Tampilkan 30 aktivitas setiap penambahan.
$jumlah_per_halaman = 30;

$jumlah = isset($_GET['jumlah'])
    ? (int) $_GET['jumlah']
    : $jumlah_per_halaman;

// Batasi agar parameter tidak bernilai kurang dari 30.
$jumlah = max($jumlah_per_halaman, $jumlah);

// Ambil aktivitas berdasarkan jumlah yang diminta.
$stmt = $pdo->prepare(
    'SELECT
        a.*,
        u.nama
    FROM audit_log a
    LEFT JOIN users u ON u.id = a.user_id
    ORDER BY a.id DESC
    LIMIT :jumlah'
);

$stmt->bindValue(':jumlah', $jumlah, PDO::PARAM_INT);
$stmt->execute();

$rows = $stmt->fetchAll();

// Hitung total aktivitas.
$total_aktivitas = (int) $pdo
    ->query('SELECT COUNT(*) FROM audit_log')
    ->fetchColumn();

$masih_ada = $jumlah < $total_aktivitas;

include __DIR__ . '/../../includes/header.php';

?>

<div class="panel">

    <div class="panel-heading">
        <div>
            <h3>Riwayat Aktivitas</h3>

            <p>
                Menampilkan <?= count($rows) ?>
                dari <?= $total_aktivitas ?>
                aktivitas.
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aktivitas</th>
                    <th>Tabel</th>
                    <th>IP</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($rows as $r): ?>

                    <tr>
                        <td>
                            <?= e($r['created_at']) ?>
                        </td>

                        <td>
                            <?= e($r['nama'] ?? '-') ?>
                        </td>

                        <td>
                            <?= e($r['aktivitas']) ?>
                        </td>

                        <td>
                            <?= e($r['tabel_referensi'] ?? '-') ?>
                        </td>

                        <td>
                            <?= e($r['ip_address'] ?? '-') ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($rows)): ?>

                    <tr>
                        <td colspan="5" class="text-center py-4">
                            Belum ada aktivitas.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

    <?php if ($masih_ada): ?>

        <div class="text-center mt-4">

            <a
                href="?jumlah=<?= $jumlah + $jumlah_per_halaman ?>"
                class="btn btn-outline-primary"
            >
                Lihat Selengkapnya
            </a>

        </div>

    <?php else: ?>

        <div class="text-center mt-4 text-secondary">
            <small>Semua riwayat aktivitas sudah ditampilkan.</small>
        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
