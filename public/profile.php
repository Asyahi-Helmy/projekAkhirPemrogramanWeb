<?php
require_once __DIR__ . '/../includes/functions.php';
login_required();

$title = 'Profil Saya';
$user = me();
$details = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $phone = trim($_POST['no_hp'] ?? '');
    if (strlen($phone) > 25) {
        notice('Nomor HP maksimal 25 karakter.');
    } elseif ($user['role'] === 'dosen') {
        $updatePhone = $pdo->prepare('UPDATE dosen SET no_hp = ? WHERE user_id = ?');
        $updatePhone->execute([$phone !== '' ? $phone : null, $user['id']]);
        audit('Memperbarui nomor HP profil', 'dosen', $user['id']);
        notice('Nomor HP berhasil diperbarui.');
    } elseif ($user['role'] === 'mahasiswa') {
        $updatePhone = $pdo->prepare('UPDATE mahasiswa SET no_hp = ? WHERE user_id = ?');
        $updatePhone->execute([$phone !== '' ? $phone : null, $user['id']]);
        audit('Memperbarui nomor HP profil', 'mahasiswa', $user['id']);
        notice('Nomor HP berhasil diperbarui.');
    } else {
        notice('Profil Admin dikelola melalui menu Pengguna.');
    }
    go('profile.php');
}

if ($user['role'] === 'dosen') {
    $stmt = $pdo->prepare('SELECT nidn, program_studi, no_hp FROM dosen WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $details = $stmt->fetch() ?: [];
} elseif ($user['role'] === 'mahasiswa') {
    $stmt = $pdo->prepare('SELECT nim, program_studi, fakultas, angkatan, no_hp FROM mahasiswa WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $details = $stmt->fetch() ?: [];
}

include __DIR__ . '/../includes/header.php';
?>
<div class="panel profile-panel">
    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="soft-icon profile-avatar"><i class="bi bi-person-fill"></i></div>
        <div>
            <h2 class="h4 mb-1"><?= e($user['nama']) ?></h2>
            <span class="role-pill"><?= e(ucfirst($user['role'])) ?></span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="profile-field"><small>Nama Lengkap</small><strong><?= e($user['nama']) ?></strong></div>
        </div>
        <div class="col-md-6">
            <div class="profile-field"><small>Email</small><strong><?= e($user['email']) ?></strong></div>
        </div>
        <div class="col-md-6">
            <div class="profile-field"><small>Role Akun</small><strong><?= e(ucfirst($user['role'])) ?></strong></div>
        </div>
        <?php if ($user['role'] === 'dosen'): ?>
            <div class="col-md-6"><div class="profile-field"><small>NIDN</small><strong><?= e($details['nidn'] ?? '-') ?></strong></div></div>
            <div class="col-md-6"><div class="profile-field"><small>Program Studi</small><strong><?= e($details['program_studi'] ?? '-') ?></strong></div></div>
            <div class="col-md-6"><div class="profile-field"><small>Nomor HP</small><strong><?= e($details['no_hp'] ?? '-') ?></strong></div></div>
        <?php elseif ($user['role'] === 'mahasiswa'): ?>
            <div class="col-md-6"><div class="profile-field"><small>NIM</small><strong><?= e($details['nim'] ?? '-') ?></strong></div></div>
            <div class="col-md-6"><div class="profile-field"><small>Program Studi</small><strong><?= e($details['program_studi'] ?? '-') ?></strong></div></div>
            <div class="col-md-6"><div class="profile-field"><small>Fakultas</small><strong><?= e($details['fakultas'] ?? '-') ?></strong></div></div>
            <div class="col-md-6"><div class="profile-field"><small>Angkatan</small><strong><?= e($details['angkatan'] ?? '-') ?></strong></div></div>
            <div class="col-md-6"><div class="profile-field"><small>Nomor HP</small><strong><?= e($details['no_hp'] ?? '-') ?></strong></div></div>
        <?php else: ?>
            <div class="col-md-6"><div class="profile-field"><small>Status Akun</small><strong><?= e($user['status'] ?? 'aktif') ?></strong></div></div>
        <?php endif; ?>
    </div>
    <?php if (in_array($user['role'], ['dosen', 'mahasiswa'], true)): ?>
        <form method="post" class="mt-4">
            <?= csrf() ?>
            <label class="form-label" for="phoneInput">Ubah Nomor HP</label>
            <div class="d-flex gap-2">
                <input
                    class="form-control"
                    id="phoneInput"
                    name="no_hp"
                    value="<?= e($details['no_hp'] ?? '') ?>"
                    maxlength="25"
                    placeholder="Masukkan nomor HP"
                >
                <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
        </form>
    <?php endif; ?>
    <p class="text-secondary small mt-3 mb-0">Password hanya dapat diubah atau direset oleh Admin melalui menu Pengguna.</p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
