
<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama'] ?? 'Pengguna';

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Mengambil total pemasukan dan pengeluaran
$sql = "SELECT
    COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN jumlah ELSE 0 END), 0) AS pemasukan,
    COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN jumlah ELSE 0 END), 0) AS pengeluaran
    FROM transaksi
    WHERE user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$pemasukan = (float) $data['pemasukan'];
$pengeluaran = (float) $data['pengeluaran'];
$saldo = $pemasukan - $pengeluaran;

// Mengambil 5 transaksi terbaru
$stmt = mysqli_prepare(
    $conn,
    "SELECT jenis, jumlah, keterangan, tanggal
     FROM transaksi
     WHERE user_id = ?
     ORDER BY tanggal DESC, id DESC
     LIMIT 5"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$transaksi = mysqli_stmt_get_result($stmt);

// Mengambil data grafik 6 bulan terakhir
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
        SUM(CASE WHEN jenis = 'pemasukan' THEN jumlah ELSE 0 END) AS masuk,
        SUM(CASE WHEN jenis = 'pengeluaran' THEN jumlah ELSE 0 END) AS keluar
     FROM transaksi
     WHERE user_id = ?
     AND tanggal >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
     GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
     ORDER BY bulan ASC"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$hasilGrafik = mysqli_stmt_get_result($stmt);

$grafikData = [];

while ($row = mysqli_fetch_assoc($hasilGrafik)) {
    $grafikData[$row['bulan']] = $row;
}

$namaBulan = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar',
    '04' => 'Apr', '05' => 'Mei', '06' => 'Jun',
    '07' => 'Jul', '08' => 'Agu', '09' => 'Sep',
    '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
];

$grafik = [];
$maksimum = 0;

for ($i = 5; $i >= 0; $i--) {
    $waktu = new DateTime();
    $waktu->modify("-$i months");

    $key = $waktu->format('Y-m');

    $masuk = (float)($grafikData[$key]['masuk'] ?? 0);
    $keluar = (float)($grafikData[$key]['keluar'] ?? 0);

    $grafik[] = [
        'label' => $namaBulan[$waktu->format('m')],
        'masuk' => $masuk,
        'keluar' => $keluar
    ];

    $maksimum = max($maksimum, $masuk, $keluar);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | SAVORA</title>

    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="tema.css">
    <link rel="stylesheet" href="dashboard-premium.css">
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
        
            <a href="dashboard.php" class="nav-link active">
                <span>▦</span> Dashboard
            </a>

            <a href="transaksi.php" class="nav-link">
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


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">

            <div>
                <p class="breadcrumb">Pages / Dashboard</p>
                <h2>Dashboard</h2>
            </div>

            <div class="profile">
                <div class="avatar">
                    <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>

                <div class="profile-info">
                    <strong><?= aman($nama) ?></strong>
                    <span>Personal Account</span>
                </div>
            </div>

        </header>


        <!-- WELCOME -->
        <section class="welcome">
            <div>
                <p class="welcome-label">OVERVIEW</p>
                <h1>Selamat datang, <?= aman($nama) ?>!</h1>
                <p>Kelola keuanganmu dengan lebih mudah bersama SAVORA.</p>
            </div>

            <div class="welcome-date">
                <span>HARI INI</span>
                <strong><?= date('d M Y') ?></strong>
            </div>
        </section>


        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card balance-card">
                <div class="stat-top">
                    <span>Total Saldo</span>
                    <span class="stat-icon">◆</span>
                </div>

                <h2><?= rupiah($saldo) ?></h2>
                <p>Saldo dari seluruh transaksi</p>
            </div>


            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Pemasukan</span>
                    <span class="stat-icon income-icon">↗</span>
                </div>

                <h2><?= rupiah($pemasukan) ?></h2>
                <p>Akumulasi uang masuk</p>
            </div>


            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Pengeluaran</span>
                    <span class="stat-icon expense-icon">↘</span>
                </div>

                <h2><?= rupiah($pengeluaran) ?></h2>
                <p>Akumulasi uang keluar</p>
            </div>

        </section>


        <!-- CHART -->
        <section class="content-grid">

            <div class="panel chart-panel">

                <div class="panel-heading">
                    <div>
                        <h3>Ringkasan Keuangan</h3>
                        <p>Perbandingan pemasukan dan pengeluaran</p>
                    </div>

                    <span class="period">6 Bulan</span>
                </div>

                <div class="chart-legend">
                    <span><i class="dot income-dot"></i> Pemasukan</span>
                    <span><i class="dot expense-dot"></i> Pengeluaran</span>
                </div>

                <div class="chart">

                    <?php foreach ($grafik as $item): ?>

                        <?php
                        $tinggiMasuk = $maksimum > 0
                            ? ($item['masuk'] / $maksimum) * 100 : 0;

                        $tinggiKeluar = $maksimum > 0
                            ? ($item['keluar'] / $maksimum) * 100 : 0;
                        ?>

                        <div class="chart-column">

                            <div class="bars">

                                <div class="bar income-bar"
                                     style="height: <?= $tinggiMasuk ?>%">
                                </div>

                                <div class="bar expense-bar"
                                     style="height: <?= $tinggiKeluar ?>%">
                                </div>

                            </div>

                            <span class="month">
                                <?= aman($item['label']) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- SUMMARY -->
            <div class="panel summary-panel">

                <div class="panel-heading">
                    <div>
                        <h3>Ringkasan</h3>
                        <p>Kondisi keuanganmu</p>
                    </div>
                </div>

                <div class="summary-item">
                    <span>Pemasukan</span>
                    <strong class="income-text">
                        + <?= rupiah($pemasukan) ?>
                    </strong>
                </div>

                <div class="summary-item">
                    <span>Pengeluaran</span>
                    <strong class="expense-text">
                        - <?= rupiah($pengeluaran) ?>
                    </strong>
                </div>

                <div class="summary-line"></div>

                <div class="summary-total">
                    <span>Saldo Akhir</span>
                    <strong><?= rupiah($saldo) ?></strong>
                </div>

            </div>

        </section>


        <!-- RECENT TRANSACTIONS -->
        <section class="panel transaction-panel">

            <div class="panel-heading">
                <div>
                    <h3>Transaksi Terbaru</h3>
                    <p>Lima aktivitas keuangan terakhir</p>
                </div>

                <a href="transaksi.php" class="view-all">
                    Lihat Semua →
                </a>
            </div>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>Keterangan</th>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($transaksi) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($transaksi)): ?>

                            <tr>
                                <td class="transaction-name">
                                    <?= aman($row['keterangan'] ?: 'Tanpa keterangan') ?>
                                </td>

                                <td>
                                    <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                </td>

                                <td>
                                    <?php if ($row['jenis'] === 'pemasukan'): ?>
                                        <span class="badge-income">Pemasukan</span>
                                    <?php else: ?>
                                        <span class="badge-expense">Pengeluaran</span>
                                    <?php endif; ?>
                                </td>

                                <td class="<?= $row['jenis'] === 'pemasukan' ? 'income-text' : 'expense-text' ?>">
                                    <?= $row['jenis'] === 'pemasukan' ? '+' : '-' ?>
                                    <?= rupiah($row['jumlah']) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada transaksi. Yuk, mulai catat keuanganmu!
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>

        <footer class="footer">
            SAVORA — Manage Your Money, Shape Your Future.
        </footer>

    </main>

</div>
<script src="tema.js"></script>

</body>
</html>
