<?php
require_once __DIR__ . '/../../includes/functions.php';
role_required('admin');
$title = 'Manajemen Pengguna';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'create';
    if ($action === 'reset_password') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';
        if (strlen($newPassword) < 8) {
            notice('Password baru minimal 8 karakter.');
        } elseif ($uid === (int) me()['id']) {
            notice('Gunakan akun Admin lain untuk mereset password akun Admin yang sedang digunakan.');
        } else {
            $reset = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $reset->execute([password_hash($newPassword, PASSWORD_DEFAULT), $uid]);
            audit('Mereset password pengguna', 'users', $uid);
            notice('Password pengguna berhasil direset.');
        }
        go('admin/users.php');
    }
    if ($action === 'update_user') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $name = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $identity = trim($_POST['identity'] ?? '');
        $programStudi = trim($_POST['program_studi'] ?? '');
        $fakultas = trim($_POST['fakultas'] ?? '');
        $angkatan = trim($_POST['angkatan'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');

        try {
            $userQuery = $pdo->prepare('SELECT role FROM users WHERE id = ?');
            $userQuery->execute([$uid]);
            $targetUser = $userQuery->fetch();

            if (!$targetUser || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Data akun tidak valid.');
            }

            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET nama = ?, email = ? WHERE id = ?')
                ->execute([$name, $email, $uid]);

            if ($targetUser['role'] === 'dosen') {
                if ($identity === '') {
                    throw new RuntimeException('NIDN wajib diisi.');
                }

                $pdo->prepare(
                    'UPDATE dosen SET nidn = ?, program_studi = ?, no_hp = ? WHERE user_id = ?'
                )->execute([$identity, $programStudi ?: null, $noHp ?: null, $uid]);
            } elseif ($targetUser['role'] === 'mahasiswa') {
                if ($identity === '') {
                    throw new RuntimeException('NIM wajib diisi.');
                }

                $pdo->prepare(
                    'UPDATE mahasiswa
                     SET nim = ?, program_studi = ?, fakultas = ?, angkatan = ?, no_hp = ?
                     WHERE user_id = ?'
                )->execute([
                    $identity,
                    $programStudi ?: null,
                    $fakultas ?: null,
                    $angkatan !== '' ? (int) $angkatan : null,
                    $noHp ?: null,
                    $uid,
                ]);
            }

            $pdo->commit();
            audit('Memperbarui identitas pengguna', 'users', $uid);
            notice('Data pengguna berhasil diperbarui.');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            notice('Gagal memperbarui pengguna. Periksa email, NIM/NIDN, dan kelengkapan data.');
        }

        go('admin/users.php');
    }

    if ($action === 'identity') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? '';
        $identity = trim($_POST['identity'] ?? '');
        try {
            if ($role === 'dosen' && $identity !== '') {
                $pdo->prepare('UPDATE dosen SET nidn=? WHERE user_id=?')->execute([$identity, $uid]);
                notice('NIDN berhasil diperbarui.');
            } elseif ($role === 'mahasiswa' && $identity !== '') {
                $pdo->prepare('UPDATE mahasiswa SET nim=? WHERE user_id=?')->execute([$identity, $uid]);
                notice('NIM berhasil diperbarui.');
            } else notice('Nomor identitas tidak boleh kosong.');
        } catch (Throwable $e) {
            notice('Nomor identitas sudah digunakan akun lain atau tidak valid.');
        }
        go('admin/users.php');
    }
    $name = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $pw = $_POST['password'] ?? '';
    $identity = trim($_POST['identity'] ?? '');
    $identityOk = ($role === 'admin') || ($role === 'dosen' && $identity !== '') || ($role === 'mahasiswa' && $identity !== '');
    if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && in_array($role, ['admin', 'dosen', 'mahasiswa'], true) && strlen($pw) >= 8 && $identityOk) {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare('INSERT INTO users(nama,email,password_hash,role) VALUES(?,?,?,?)');
            $s->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
            $id = (int)$pdo->lastInsertId();
            if ($role === 'dosen') {
                $pdo->prepare(
                    'INSERT INTO dosen(user_id, nidn) VALUES(?, ?)'
                )->execute([$id, $identity]);
            }
            if ($role === 'mahasiswa') {
                $pdo->prepare(
                    'INSERT INTO mahasiswa(user_id, nim) VALUES(?, ?)'
                )->execute([$id, $identity]);
            }
            $pdo->commit();
            notice('Akun berhasil dibuat dengan identitas akademik.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            notice('Gagal membuat akun. Periksa email, NIDN/NIM, dan pastikan belum digunakan.');
        }
    } else notice('Lengkapi seluruh data. Password minimal 8 karakter dan NIDN/NIM wajib diisi sesuai role.');
    go('admin/users.php');
}
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE users SET status=IF(status='aktif','nonaktif','aktif') WHERE id=? AND id<>?")->execute([(int)$_GET['toggle'], me()['id']]);
    go('admin/users.php');
}
$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare("SELECT u.id,u.nama,u.email,u.role,u.status,COALESCE(d.nidn,m.nim,'-') identity_no FROM users u LEFT JOIN dosen d ON d.user_id=u.id LEFT JOIN mahasiswa m ON m.user_id=u.id WHERE u.nama LIKE ? OR u.email LIKE ? OR d.nidn LIKE ? OR m.nim LIKE ? ORDER BY u.id DESC");
$s->execute(["%$q%", "%$q%", "%$q%", "%$q%"]);
$rows = $s->fetchAll();
$editUserId = (int) ($_GET['edit'] ?? 0);
$editUser = null;
if ($editUserId > 0) {
    $editUserQuery = $pdo->prepare(
        'SELECT
            u.id,
            u.nama,
            u.email,
            u.role,
            d.nidn,
            d.program_studi AS dosen_program_studi,
            d.no_hp AS dosen_no_hp,
            m.nim,
            m.program_studi AS mahasiswa_program_studi,
            m.fakultas,
            m.angkatan,
            m.no_hp AS mahasiswa_no_hp
         FROM users u
         LEFT JOIN dosen d ON d.user_id = u.id
         LEFT JOIN mahasiswa m ON m.user_id = u.id
         WHERE u.id = ?'
    );
    $editUserQuery->execute([$editUserId]);
    $editUser = $editUserQuery->fetch() ?: null;
}

include __DIR__ . '/../../includes/header.php'; ?>
<div class="page-intro">
    <div><span class="eyebrow">ADMINISTRASI AKUN</span>
        <h2>Kelola akun dan identitas akademik</h2>
        <p>Buat akun dengan satu role. NIDN wajib untuk dosen dan NIM wajib untuk mahasiswa.</p>
    </div>
</div>
<div class="panel mb-4">
    <div class="panel-heading">
        <div>
            <h3>Buat akun pengguna</h3>
            <p>Isi data akun dan identitas dasar. Data profil lengkap dapat dilengkapi melalui Edit Pengguna.</p>
        </div><span class="soft-icon"><i class="bi bi-person-plus"></i></span>
    </div>
    <form method="post" class="row g-3"><?= csrf() ?><input type="hidden" name="action" value="create">
        <div class="col-lg-3 col-md-6"><label class="form-label">Nama lengkap</label><input class="form-control" name="nama" placeholder="Nama lengkap" required></div>
        <div class="col-lg-3 col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" placeholder="nama@kampus.ac.id" required></div>
        <div class="col-lg-2 col-md-4"><label class="form-label">Role akun</label><select class="form-select" id="roleSelect" name="role">
                <option value="mahasiswa">Mahasiswa</option>
                <option value="dosen">Dosen</option>
                <option value="admin">Admin</option>
            </select></div>
        <div class="col-lg-2 col-md-4" id="identityWrap"><label class="form-label" id="identityLabel">NIM</label><input class="form-control" id="identityInput" name="identity" placeholder="Masukkan NIM" required></div>
        <div class="col-lg-2 col-md-4"><label class="form-label">Password awal</label><input class="form-control" type="password" name="password" minlength="8" placeholder="Min. 8 karakter" required></div>
        <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary px-4"><i class="bi bi-plus-lg me-1"></i> Buat akun</button></div>
    </form>
</div>
<?php if ($editUser): ?>
<div class="panel mb-4">
    <div class="panel-heading">
        <div>
            <h3>Edit data pengguna</h3>
            <p>Perbarui identitas akun dan data akademik pengguna.</p>
        </div>
        <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/users.php">Batal</a>
    </div>
    <form method="post" class="row g-3">
        <?= csrf() ?>
        <input type="hidden" name="action" value="update_user">
        <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
        <div class="col-md-4">
            <label class="form-label">Nama lengkap</label>
            <input class="form-control" name="nama" value="<?= e($editUser['nama']) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" value="<?= e($editUser['email']) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Role akun</label>
            <input class="form-control" value="<?= e(ucfirst($editUser['role'])) ?>" disabled>
        </div>
        <?php if ($editUser['role'] === 'dosen'): ?>
            <div class="col-md-4">
                <label class="form-label">NIDN</label>
                <input class="form-control" name="identity" value="<?= e($editUser['nidn'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Program Studi</label>
                <input class="form-control" name="program_studi" value="<?= e($editUser['dosen_program_studi'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Nomor HP</label>
                <input class="form-control" name="no_hp" value="<?= e($editUser['dosen_no_hp'] ?? '') ?>" maxlength="25">
            </div>
        <?php elseif ($editUser['role'] === 'mahasiswa'): ?>
            <div class="col-md-4">
                <label class="form-label">NIM</label>
                <input class="form-control" name="identity" value="<?= e($editUser['nim'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Program Studi</label>
                <input class="form-control" name="program_studi" value="<?= e($editUser['mahasiswa_program_studi'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Fakultas</label>
                <input class="form-control" name="fakultas" value="<?= e($editUser['fakultas'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Angkatan</label>
                <input class="form-control" type="number" name="angkatan" min="2000" max="2100" value="<?= e($editUser['angkatan'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Nomor HP</label>
                <input class="form-control" name="no_hp" value="<?= e($editUser['mahasiswa_no_hp'] ?? '') ?>" maxlength="25">
            </div>
        <?php endif; ?>
        <div class="col-12 d-flex justify-content-end">
            <button class="btn btn-primary px-4" type="submit">Simpan Perubahan</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar pengguna</h3>
            <p><?= count($rows) ?> akun terdaftar</p>
        </div><span class="soft-icon"><i class="bi bi-people"></i></span>
    </div>
    <form class="search-row mb-3"><i class="bi bi-search"></i><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, NIM, atau NIDN"></form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>NIM / NIDN</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td class="fw-semibold"><?= e($r['nama']) ?></td>
                        <td><?= e($r['email']) ?></td>
                        <td><span class="role-pill role-<?= e($r['role']) ?>"><?= e(ucfirst($r['role'])) ?></span></td>
                        <td><?= e($r['identity_no']) ?></td>
                        <td><span class="status-dot <?= $r['status'] === 'aktif' ? 'is-active' : 'is-inactive' ?>"></span><?= e(ucfirst($r['status'])) ?></td>
                        <td>
                            <div class="d-flex flex-column gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $r['id'] ?>">Edit Pengguna</a>
                                <a class="btn btn-sm btn-outline-secondary" href="?toggle=<?= $r['id'] ?>">
                                    <?= $r['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </a>
                                <?php if ((int) $r['id'] !== (int) me()['id']): ?>
                                    <form method="post" class="d-flex gap-1" onsubmit="return confirm('Reset password akun ini?')">
                                        <?= csrf() ?>
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>">
                                        <input
                                            class="form-control form-control-sm"
                                            type="password"
                                            name="new_password"
                                            minlength="8"
                                            placeholder="Password baru"
                                            required
                                        >
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Reset</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr><?php endforeach; ?><?php if (!$rows): ?><tr>
                        <td colspan="6" class="empty-state">Belum ada pengguna yang cocok dengan pencarian.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php';
