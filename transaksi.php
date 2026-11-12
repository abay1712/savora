
<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$pesan = "";

// TAMBAH TRANSAKSI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {

    $jenis = $_POST['jenis'] ?? '';
    $jumlah = (float) ($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';

    $tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggal);
    $tanggalValid = $tanggalObj && $tanggalObj->format('Y-m-d') === $tanggal;

    if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
        $pesan = "Jenis transaksi tidak valid!";
    } elseif ($jumlah <= 0) {
        $pesan = "Jumlah harus lebih dari nol!";
    } elseif (!$tanggalValid) {
        $pesan = "Tanggal tidak valid!";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO transaksi
            (user_id, jenis, jumlah, keterangan, tanggal)
            VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "isdss",
            $user_id,
            $jenis,
            $jumlah,
            $keterangan,
            $tanggal
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: transaksi.php?status=berhasil");
            exit;
        } else {
            $pesan = "Transaksi gagal disimpan!";
        }
    }
}

// HAPUS TRANSAKSI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    $id = (int) ($_POST['id'] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM transaksi WHERE id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
    mysqli_stmt_execute($stmt);

    header("Location: transaksi.php?status=dihapus");
    exit;
}

// FILTER TRANSAKSI
$filter = $_GET['jenis'] ?? 'semua';

if (!in_array($filter, ['semua', 'pemasukan', 'pengeluaran'], true)) {
    $filter = 'semua';
}

if ($filter === 'semua') {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM transaksi
         WHERE user_id = ?
         ORDER BY tanggal DESC, id DESC"
    );

    mysqli_stmt_bind_param($stmt, "i", $user_id);

} else {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM transaksi
         WHERE user_id = ? AND jenis = ?
         ORDER BY tanggal DESC, id DESC"
    );

    mysqli_stmt_bind_param($stmt, "is", $user_id, $filter);
}

mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

// TOTAL PEMASUKAN DAN PENGELUARAN
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        COALESCE(SUM(CASE WHEN jenis='pemasukan' THEN jumlah ELSE 0 END), 0) AS masuk,
        COALESCE(SUM(CASE WHEN jenis='pengeluaran' THEN jumlah ELSE 0 END), 0) AS keluar
     FROM transaksi
     WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$total = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// FORMAT RUPIAH
function formatRupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// MENGAMANKAN OUTPUT
function h($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transaksi | SAVORA</title>

    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="transaksi.css">
    <link rel="stylesheet" href="tema.css">
</head>

<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">S</div>
            <span>SAVORA</span>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <nav class="navigation">

            <a href="dashboard.php" class="nav-link">
                <span>▦</span> Dashboard
            </a>

            <a href="transaksi.php" class="nav-link active">
                <span>⇄</span> Transaksi
            </a>

            <a href="target.php" class="nav-link">
                <span>◎</span> Target Tabungan
            </a>

        </nav>

        <button type="button" class="theme-toggle">
            ☀️ Light Mode
        </button>

        <div class="sidebar-bottom">

            <p class="menu-title">PREFERENSI</p>

            <a href="profil.php" class="nav-link">
                <span>◉</span> Profil Saya
            </a>

            <a href="logout.php" class="nav-link logout">
                <span>↪</span> Logout
            </a>

        </div>

        <div class="sidebar-footer">
            <span>PERSONAL FINANCE</span>
            <p>© 2026 SAVORA</p>
        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div>
                <p class="breadcrumb">Pages / Transaksi</p>
                <h2>Transaksi</h2>
            </div>

            <div class="profile">

                <div class="avatar">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'P', 0, 1)) ?>
                </div>

                <div class="profile-info">
                    <strong><?= h($_SESSION['nama'] ?? 'Pengguna') ?></strong>
                    <span>Personal Account</span>
                </div>

            </div>

        </header>

        <!-- WELCOME -->
        <section class="transaction-welcome">

            <div>
                <p class="welcome-label">FINANCIAL MANAGEMENT</p>

                <h1>Kelola Transaksimu</h1>

                <p>
                    Catat setiap pemasukan dan pengeluaran dengan mudah.
                </p>
            </div>

        </section>

        <!-- NOTIFIKASI -->
        <?php if (isset($_GET['status']) && $_GET['status'] === 'berhasil'): ?>

            <div class="notice success">
                Transaksi berhasil ditambahkan!
            </div>

        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'dihapus'): ?>

            <div class="notice success">
                Transaksi berhasil dihapus!
            </div>

        <?php endif; ?>

        <?php if ($pesan !== ''): ?>

            <div class="notice error">
                <?= h($pesan) ?>
            </div>

        <?php endif; ?>

        <!-- RINGKASAN -->
        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-top">
                    <span>Total Pemasukan</span>
                    <span class="stat-icon income-icon">↗</span>
                </div>

                <h2>
                    <?= formatRupiah($total['masuk']) ?>
                </h2>

                <p>Seluruh uang masuk</p>

            </div>

            <div class="stat-card">

                <div class="stat-top">
                    <span>Total Pengeluaran</span>
                    <span class="stat-icon expense-icon">↘</span>
                </div>

                <h2>
                    <?= formatRupiah($total['keluar']) ?>
                </h2>

                <p>Seluruh uang keluar</p>

            </div>

        </section>

        <!-- FORM TAMBAH TRANSAKSI -->
        <section class="panel add-transaction">

            <div class="panel-heading">

                <div>
                    <h3>Tambah Transaksi</h3>
                    <p>Masukkan informasi transaksi barumu.</p>
                </div>

            </div>

            <form method="POST" class="transaction-form">

                <div class="form-group">

                    <label>Jenis Transaksi</label>

                    <select name="jenis" required>
                        <option value="">Pilih jenis</option>
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>

                </div>

                <div class="form-group">

                    <label>Jumlah (Rupiah)</label>

                    <input
                        type="number"
                        name="jumlah"
                        min="1"
                        step="1"
                        placeholder="Contoh: 50000"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Tanggal</label>

                    <input
                        type="date"
                        name="tanggal"
                        value="<?= date('Y-m-d') ?>"
                        required
                    >

                </div>

                <div class="form-group full">

                    <label>Keterangan</label>

                    <input
                        type="text"
                        name="keterangan"
                        maxlength="255"
                        placeholder="Contoh: Uang saku, makan, belanja..."
                    >

                </div>

                <button type="submit" name="tambah" class="submit-btn">
                    + Simpan Transaksi
                </button>

            </form>

        </section>

        <!-- RIWAYAT TRANSAKSI -->
        <section class="panel history-panel">

            <div class="panel-heading history-heading">

                <div>
                    <h3>Riwayat Transaksi</h3>
                    <p>Daftar seluruh aktivitas keuanganmu.</p>
                </div>

                <!-- FILTER -->
                <form method="GET">

                    <select
                        name="jenis"
                        class="filter-select"
                        onchange="this.form.submit()"
                    >

                        <option value="semua"
                            <?= $filter === 'semua' ? 'selected' : '' ?>>
                            Semua Transaksi
                        </option>

                        <option value="pemasukan"
                            <?= $filter === 'pemasukan' ? 'selected' : '' ?>>
                            Pemasukan
                        </option>

                        <option value="pengeluaran"
                            <?= $filter === 'pengeluaran' ? 'selected' : '' ?>>
                            Pengeluaran
                        </option>

                    </select>

                </form>

            </div>

            <!-- TABEL -->
            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Keterangan</th>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($hasil) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($hasil)): ?>

                            <tr>

                                <td class="transaction-name">
                                    <?= h($row['keterangan'] ?: 'Tanpa keterangan') ?>
                                </td>

                                <td>
                                    <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                </td>

                                <td>

                                    <?php if ($row['jenis'] === 'pemasukan'): ?>

                                        <span class="badge-income">
                                            Pemasukan
                                        </span>

                                    <?php else: ?>

                                        <span class="badge-expense">
                                            Pengeluaran
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="<?= $row['jenis'] === 'pemasukan' ? 'income-text' : 'expense-text' ?>">

                                    <?= $row['jenis'] === 'pemasukan' ? '+' : '-' ?>

                                    <?= formatRupiah($row['jumlah']) ?>

                                </td>

                                <td>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$row['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="hapus"
                                            class="delete-btn"
                                        >
                                            Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty-data">
                                Belum ada transaksi.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- FOOTER -->
        <footer class="footer">
            SAVORA — Manage Your Money, Shape Your Future.
        </footer>

    </main>

</div>

<script src="tema.js"></script>

</body>
</html>
