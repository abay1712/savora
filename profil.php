
<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$pesan = "";
$tipe_pesan = "success";

// AMBIL DATA PENGGUNA
$stmt = mysqli_prepare($conn,
    "SELECT nama, email, password, created_at FROM users WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// PROSES PERUBAHAN PROFIL
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // UBAH NAMA
    if ($aksi === 'ubah_nama') {
        $nama_baru = trim($_POST['nama'] ?? '');

        if ($nama_baru === '' || strlen($nama_baru) > 100) {
            $pesan = "Nama wajib diisi dan maksimal 100 karakter.";
            $tipe_pesan = "error";
        } else {
            $stmt = mysqli_prepare($conn,
                "UPDATE users SET nama = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "si", $nama_baru, $user_id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['nama'] = $nama_baru;
                header("Location: profil.php?status=nama");
                exit;
            } else {
                $pesan = "Nama gagal diperbarui.";
                $tipe_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // UBAH PASSWORD
    if ($aksi === 'ubah_password') {
        $password_lama = $_POST['password_lama'] ?? '';
        $password_baru = $_POST['password_baru'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        if (!password_verify($password_lama, $user['password'])) {
            $pesan = "Password lama yang kamu masukkan salah.";
            $tipe_pesan = "error";
        } elseif (strlen($password_baru) < 8) {
            $pesan = "Password baru minimal 8 karakter.";
            $tipe_pesan = "error";
        } elseif ($password_baru !== $konfirmasi) {
            $pesan = "Konfirmasi password baru tidak cocok.";
            $tipe_pesan = "error";
        } else {
            $hash_password = password_hash($password_baru, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn,
                "UPDATE users SET password = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "si", $hash_password, $user_id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: profil.php?status=password");
                exit;
            } else {
                $pesan = "Password gagal diperbarui.";
                $tipe_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// PESAN BERHASIL
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'nama') {
        $pesan = "Nama berhasil diperbarui!";
    } elseif ($_GET['status'] === 'password') {
        $pesan = "Password berhasil diperbarui!";
    }
}

// AMBIL ULANG DATA TERBARU
$stmt = mysqli_prepare($conn,
    "SELECT nama, email, created_at FROM users WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user_terbaru = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil | SAVORA</title>

    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="profil.css">
    <link rel="stylesheet" href="tema.css">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="brand">SAVORA<span>.</span></div>

        <p class="menu-label">MENU UTAMA</p>

        <nav class="sidebar-menu">
            <a href="dashboard.php">Dashboard</a>
            <a href="transaksi.php">Transaksi</a>
            <a href="target.php">Target Tabungan</a>
            <a href="profil.php" class="active">Profil</a>
        </nav>

        <button type="button" class="theme-toggle">
    ☀️ Light Mode
</button>

        <div class="sidebar-bottom">
            <a href="logout.php">Keluar</a>
        </div>
    </aside>

    <main class="main-content">

        <header class="profile-header">
            <p class="profile-eyebrow">PENGATURAN AKUN</p>
            <h1>Profil Saya</h1>
            <p>Kelola informasi dan keamanan akun SAVORA kamu.</p>
        </header>

        <?php if ($pesan !== ''): ?>
            <div class="profile-alert <?= htmlspecialchars($tipe_pesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <section class="profile-card">

            <div class="profile-avatar">
                <?= strtoupper(substr($user_terbaru['nama'], 0, 1)) ?>
            </div>

            <div class="profile-identity">
                <h2><?= htmlspecialchars($user_terbaru['nama']) ?></h2>
                <p><?= htmlspecialchars($user_terbaru['email']) ?></p>
                <span>Pengguna SAVORA</span>
            </div>

        </section>

        <section class="profile-section">

            <div class="profile-section-heading">
                <h2>Informasi Akun</h2>
                <p>Informasi dasar akun kamu.</p>
            </div>

            <div class="profile-info">
                <div class="profile-info-item">
                    <span>Nama Lengkap</span>
                    <strong><?= htmlspecialchars($user_terbaru['nama']) ?></strong>
                </div>

                <div class="profile-info-item">
                    <span>Email</span>
                    <strong><?= htmlspecialchars($user_terbaru['email']) ?></strong>
                </div>

                <div class="profile-info-item">
                    <span>Tanggal Bergabung</span>
                    <strong>
                        <?= date('d F Y', strtotime($user_terbaru['created_at'])) ?>
                    </strong>
                </div>
            </div>

        </section>

        <section class="profile-section">

            <div class="profile-section-heading">
                <h2>Ubah Nama</h2>
                <p>Perbarui nama yang ditampilkan di SAVORA.</p>
            </div>

            <form method="POST" class="profile-form">
                <input type="hidden" name="aksi" value="ubah_nama">

                <label>Nama Baru</label>
                <input type="text" name="nama"
                       value="<?= htmlspecialchars($user_terbaru['nama']) ?>"
                       maxlength="100" required>

                <button type="submit">Simpan Perubahan</button>
            </form>

        </section>

        <section class="profile-section">

            <div class="profile-section-heading">
                <h2>Keamanan Akun</h2>
                <p>Gunakan password yang kuat untuk menjaga akunmu.</p>
            </div>

            <form method="POST" class="profile-form">
                <input type="hidden" name="aksi" value="ubah_password">

                <label>Password Lama</label>
                <input type="password" name="password_lama"
                       placeholder="Masukkan password lama" required>

                <label>Password Baru</label>
                <input type="password" name="password_baru"
                       placeholder="Minimal 8 karakter" minlength="8" required>

                <label>Konfirmasi Password Baru</label>
                <input type="password" name="konfirmasi_password"
                       placeholder="Ulangi password baru" minlength="8" required>

                <button type="submit">Ubah Password</button>
            </form>

        </section>

    </main>
</div>
<script src="tema.js"></script>
</body>
</html>
