<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('dosen');

$title = 'Bobot Penilaian';
$dosenQuery = $pdo->prepare('SELECT id FROM dosen WHERE user_id = ?');
$dosenQuery->execute([me()['id']]);
$dosenId = (int) $dosenQuery->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pengampuId = (int) ($_POST['pengampu_id'] ?? 0);
    $weights = $_POST['bobot'] ?? [];
    $allowedKeys = ['tugas', 'uts', 'uas', 'kehadiran', 'sikap'];
    $total = 0;
    $valid = is_array($weights) && count($weights) === 5;

    foreach ($allowedKeys as $key) {
        $value = $weights[$key] ?? null;
        if ($value === null || !is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
            $valid = false;
            break;
        }
        $total += (float) $value;
    }

    $owner = $pdo->prepare(
        'SELECT id FROM pengampu_matakuliah WHERE id = ? AND dosen_id = ?'
    );
    $owner->execute([$pengampuId, $dosenId]);

    if (!$owner->fetchColumn() || !$valid || abs($total - 100) > 0.001) {
        notice('Permintaan tidak valid. Pastikan mata kuliah milik Anda dan total bobot tepat 100%.');
    } else {
        $pending = $pdo->prepare(
            "SELECT id FROM izin_perubahan_bobot WHERE pengampu_id = ? AND status = 'menunggu' LIMIT 1"
        );
        $pending->execute([$pengampuId]);

        if ($pending->fetchColumn()) {
            notice('Masih ada permintaan perubahan bobot yang menunggu persetujuan Admin.');
        } else {
            $payload = json_encode(
                array_map('floatval', $weights),
                JSON_THROW_ON_ERROR
            );
            $insert = $pdo->prepare(
                "INSERT INTO izin_perubahan_bobot
                    (pengampu_id, dosen_user_id, bobot_usulan, alasan, status)
                 VALUES (?, ?, ?, ?, 'menunggu')"
            );
            $insert->execute([
                $pengampuId,
                me()['id'],
                $payload,
                trim($_POST['alasan'] ?? 'Penyesuaian bobot penilaian'),
            ]);
            audit('Mengajukan perubahan bobot penilaian', 'izin_perubahan_bobot', (int) $pdo->lastInsertId());
            notice('Permintaan perubahan bobot berhasil dikirim ke Admin. Bobot aktif belum berubah.');
        }
    }

    go('dosen/bobot.php');
}

$courseQuery = $pdo->prepare(
    'SELECT p.id, m.nama_mk, pa.tahun_akademik, pa.semester
     FROM pengampu_matakuliah p
     JOIN mata_kuliah m ON m.id = p.mata_kuliah_id
     JOIN periode_akademik pa ON pa.id = p.periode_id
     WHERE p.dosen_id = ?
     ORDER BY pa.id DESC, m.nama_mk'
);
$courseQuery->execute([$dosenId]);
$courses = $courseQuery->fetchAll();

$componentQuery = $pdo->prepare(
    'SELECT * FROM komponen_nilai WHERE pengampu_id = ? ORDER BY urutan'
);
$requestQuery = $pdo->prepare(
    'SELECT status, alasan, created_at
     FROM izin_perubahan_bobot
     WHERE pengampu_id = ?
     ORDER BY id DESC
     LIMIT 1'
);

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-intro">
    <div>
        <span class="eyebrow">PENGATURAN PENILAIAN</span>
        <h2>Bobot Penilaian</h2>
        <p>Perubahan bobot hanya berlaku setelah disetujui Admin.</p>
    </div>
</div>

<?php foreach ($courses as $course): ?>
    <?php
    $componentQuery->execute([$course['id']]);
    $components = $componentQuery->fetchAll();
    $requestQuery->execute([$course['id']]);
    $latestRequest = $requestQuery->fetch();
    ?>
    <section class="panel mb-3">
        <div class="panel-heading">
            <div>
                <h3><?= e($course['nama_mk']) ?></h3>
                <p><?= e($course['tahun_akademik'] . ' · ' . $course['semester']) ?></p>
            </div>
            <?php if ($latestRequest): ?>
                <?php
                $statusColor = match ($latestRequest['status']) {
                    'menunggu' => 'warning',
                    'disetujui' => 'success',
                    default => 'danger',
                };
                ?>
                <span class="badge text-bg-<?= $statusColor ?>">
                    <?= e(ucfirst($latestRequest['status'])) ?>
                </span>
            <?php else: ?>
                <span class="badge text-bg-secondary">Bobot aktif</span>
            <?php endif; ?>
        </div>

        <form method="post" class="row g-3">
            <?= csrf() ?>
            <input type="hidden" name="pengampu_id" value="<?= (int) $course['id'] ?>">
            <?php foreach ($components as $component): ?>
                <div class="col-md-4 col-lg-2">
                    <label class="form-label">
                        <?= e($component['nama_komponen']) ?> (%)
                    </label>
                    <input
                        class="form-control"
                        type="number"
                        name="bobot[<?= e($component['kode_komponen']) ?>]"
                        min="0"
                        max="100"
                        step="0.01"
                        value="<?= e($component['bobot']) ?>"
                        required
                    >
                </div>
            <?php endforeach; ?>
            <div class="col-md-6">
                <label class="form-label">Alasan perubahan</label>
                <input
                    class="form-control"
                    name="alasan"
                    maxlength="500"
                    placeholder="Jelaskan alasan perubahan bobot"
                    required
                >
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">
                    Ajukan Perubahan Bobot
                </button>
            </div>
        </form>
        <p class="text-secondary small mt-3 mb-0">
            Total bobot harus 100%. Pengajuan tidak langsung mengubah bobot aktif.
        </p>
    </section>
<?php endforeach; ?>

<?php if (!$courses): ?>
    <div class="panel empty-state">Belum ada mata kuliah yang ditugaskan kepada Anda.</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
