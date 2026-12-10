<?php require_once __DIR__ . '/../includes/functions.php';
if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0) exit('Admin sudah ada. Hapus setup.php.');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $n = trim($_POST['nama'] ?? '');
    $em = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    if (!$n || !filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) $err = 'Lengkapi data. Password minimal 8 karakter.';
    else {
        $s = $pdo->prepare("INSERT INTO users(nama,email,password_hash,role) VALUES(?,?,?,'admin')");
        $s->execute([$n, $em, password_hash($pw, PASSWORD_DEFAULT)]);
        exit('Admin dibuat. Hapus setup.php dan login.');
    }
}
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="container py-5" style="max-width:500px">
    <h3>Buat Admin Pertama</h3><?php if ($err) echo '<div class="alert alert-danger">' . e($err) . '</div>'; ?><form method="post"><?= csrf() ?><input class="form-control mb-2" name="nama" placeholder="Nama" required><input class="form-control mb-2" type="email" name="email" placeholder="Email admin" required><input class="form-control mb-3" type="password" name="password" minlength="8" placeholder="Password minimal 8 karakter" required><button class="btn btn-primary">Buat Admin</button></form>
</body>

</html>