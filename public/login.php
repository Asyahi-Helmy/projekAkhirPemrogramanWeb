<?php
require_once __DIR__ . '/../includes/functions.php';

if (me()) {
    go('modul.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $statement = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? AND status = 'aktif'"
    );
    $statement->execute([$email]);

    $user = $statement->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        $updateLogin = $pdo->prepare(
            'UPDATE users SET last_login = NOW() WHERE id = ?'
        );
        $updateLogin->execute([$user['id']]);

        audit('Login', 'users', $user['id']);
        go('modul.php');
    }

    $error = 'Email atau password tidak sesuai. Periksa kembali data akun Anda.';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | SIAKAD</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >
    <link
        href="<?= BASE_URL ?>/assets/app.css?v=20261203-glass3"
        rel="stylesheet"
    >

    <!-- Critical layout fallback if the main stylesheet is cached or unavailable. -->
    <style>
        .auth-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 32px;
        }

        .auth-shell {
            width: min(1050px, 100%);
            min-height: 620px;
            display: grid;
            grid-template-columns: 1.02fr 0.98fr;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.35);
            box-shadow: 0 30px 90px rgba(37, 71, 112, 0.16);
            backdrop-filter: blur(24px);
        }

        .auth-visual {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 42px 46px;
            color: #ffffff;
            background: linear-gradient(145deg, #12426f, #25699f);
        }

        .auth-form-wrap {
            display: grid;
            place-items: center;
            padding: 48px 54px;
            background: rgba(250, 253, 255, 0.72);
        }

        .auth-form-card {
            width: 100%;
            max-width: 360px;
        }

        @media (max-width: 700px) {
            .auth-page {
                padding: 14px;
            }

            .auth-shell {
                display: block;
                min-height: 0;
            }

            .auth-visual {
                display: none;
            }

            .auth-form-wrap {
                padding: 35px 25px;
            }
        }
    </style>
</head>

<body class="auth-page">
    <div class="auth-orb orb-one"></div>
    <div class="auth-orb orb-two"></div>

    <main class="auth-shell">
        <section class="auth-visual">
            <div class="auth-brand">
                <span class="brand-mark">
                    <i class="bi bi-mortarboard-fill"></i>
                </span>

                <span>
                    <b>SIAKAD</b>
                    <small>Academic Information System</small>
                </span>
            </div>

            <div class="visual-copy">
                <span class="eyebrow">PORTAL AKADEMIK TERPADU</span>

                <h1>
                    Selamat datang di
                    <br>
                    <em>ruang akademik.</em>
                </h1>

                <p>
                    Kelola aktivitas perkuliahan, informasi akademik,
                    presensi, dan hasil studi dalam satu portal.
                </p>
            </div>

            <div class="visual-footer">
                <span>
                    <i class="bi bi-shield-check"></i>
                    Akses aman dan personal
                </span>

                <span>
                    &copy; <?= date('Y') ?> SIAKAD
                </span>
            </div>
        </section>

        <section class="auth-form-wrap">
            <div class="auth-form-card">
                <div class="mobile-brand">
                    <span class="brand-mark">
                        <i class="bi bi-mortarboard-fill"></i>
                    </span>
                    <b>SIAKAD</b>
                </div>

                <span class="eyebrow">AKUN AKADEMIK</span>
                <h2>Masuk ke akun</h2>

                <p class="form-intro">
                    Gunakan email dan password yang telah diberikan oleh Admin.
                </p>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="on">
                    <?= csrf() ?>

                    <label class="form-label" for="email">
                        Email
                    </label>

                    <div class="input-icon">
                        <i class="bi bi-envelope"></i>

                        <input
                            id="email"
                            class="form-control"
                            type="email"
                            name="email"
                            placeholder="nama@kampus.ac.id"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <label class="form-label mt-3" for="password">
                        Password
                    </label>

                    <div class="input-icon">
                        <i class="bi bi-lock"></i>

                        <input
                            id="password"
                            class="form-control"
                            type="password"
                            name="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            class="password-toggle"
                            type="button"
                            aria-label="Tampilkan atau sembunyikan password"
                            onclick="
                                const passwordInput = document.getElementById('password');
                                const showPassword = passwordInput.type === 'password';

                                passwordInput.type = showPassword ? 'text' : 'password';
                                this.querySelector('i').classList.toggle('bi-eye');
                                this.querySelector('i').classList.toggle('bi-eye-slash');
                            "
                        >
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <button
                        class="btn btn-auth w-100 mt-4"
                        type="submit"
                    >
                        Masuk ke portal
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-help">
                    <i class="bi bi-info-circle"></i>

                    <span>
                        Lupa password? Hubungi Admin kampus untuk bantuan akses.
                    </span>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
