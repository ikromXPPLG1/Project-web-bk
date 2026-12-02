<?php
require_once __DIR__ . '/config/auth.php';

// Kalau sudah login, langsung ke dashboard sesuai role
if (!empty($_SESSION['id_user'])) {
    header('Location: ' . BASE_URL . HALAMAN_ROLE[$_SESSION['role']]);
    exit;
}

$pesan_map = [
    'gagal'      => 'Username atau password salah.',
    'kosong'     => 'Username dan password wajib diisi.',
    'belum_login'=> 'Silakan login terlebih dahulu.',
    'logout'     => 'Anda telah logout.',
];
$pesan = $pesan_map[$_GET['pesan'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Sistem Informasi BK</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
  <form class="login-card" action="actions/login_proses.php" method="post" id="formLogin">
    <div class="logo">BK</div>
    <h1>Sistem Informasi BK</h1>
    <p>Layanan Bimbingan Konseling &amp; Pelanggaran Siswa</p>

    <?php if ($pesan): ?>
      <div class="alert"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <label for="username">Username</label>
    <input type="text" id="username" name="username" autofocus>

    <label for="password">Password</label>
    <input type="password" id="password" name="password">

    <button type="submit">Login</button>
  </form>

  <script>
    // Validasi client-side: tahan submit bila ada kolom kosong
    document.getElementById('formLogin').addEventListener('submit', function (e) {
      var kosong = [this.username, this.password].find(function (el) { return el.value.trim() === ''; });
      if (kosong) { e.preventDefault(); alert('Kolom wajib diisi.'); kosong.focus(); }
    });
  </script>
</body>
</html>
