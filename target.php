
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

// TAMBAH TARGET BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $nama = trim($_POST['nama_target'] ?? '');
    $nominal = (float) ($_POST['target_nominal'] ?? 0);
    $tanggal = $_POST['tanggal_target'] ?? '';

    if ($nama === '' || $nominal <= 0) {
        $pesan = "Nama target dan nominal harus diisi dengan benar.";
        $tipe_pesan = "error";
    } else {
        $tanggal_db = null;

        if ($tanggal !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $tanggal);

            if (!$date || $date->format('Y-m-d') !== $tanggal) {
                $pesan = "Tanggal target tidak valid.";
                $tipe_pesan = "error";
            } else {
                $tanggal_db = $tanggal;
            }
        }

        if ($tipe_pesan === "success") {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO target (user_id, nama_target, target_nominal, terkumpul, tanggal_target)
                 VALUES (?, ?, ?, 0, ?)"
            );

            mysqli_stmt_bind_param($stmt, "isds", $user_id, $nama, $nominal, $tanggal_db);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: target.php?status=tambah");
                exit;
            } else {
                $pesan = "Target gagal ditambahkan.";
                $tipe_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// TAMBAH TABUNGAN KE TARGET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tabung') {
    $target_id = (int) ($_POST['target_id'] ?? 0);
    $jumlah = (float) ($_POST['jumlah_tabungan'] ?? 0);

    if ($target_id <= 0 || $jumlah <= 0) {
        $pesan = "Jumlah tabungan harus lebih dari nol.";
        $tipe_pesan = "error";
    } else {
        $stmt = mysqli_prepare($conn,
            "UPDATE target
             SET terkumpul = LEAST(terkumpul + ?, target_nominal)
             WHERE id = ? AND user_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "dii", $jumlah, $target_id, $user_id);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            header("Location: target.php?status=tabung");
            exit;
        } else {
            $pesan = "Target tidak ditemukan atau gagal diperbarui.";
            $tipe_pesan = "error";
        }

        mysqli_stmt_close($stmt);
    }
}

// HAPUS TARGET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $target_id = (int) ($_POST['target_id'] ?? 0);

    $stmt = mysqli_prepare($conn,
        "DELETE FROM target WHERE id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "ii", $target_id, $user_id);

    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        header("Location: target.php?status=hapus");
        exit;
    } else {
        $pesan = "Target gagal dihapus.";
        $tipe_pesan = "error";
    }

    mysqli_stmt_close($stmt);
}

// PESAN BERHASIL
if (isset($_GET['status'])) {
    $status = $_GET['status'];

    if ($status === 'tambah') $pesan = "Target berhasil dibuat!";
    if ($status === 'tabung') $pesan = "Tabungan berhasil ditambahkan!";
    if ($status === 'hapus') $pesan = "Target berhasil dihapus!";
}

// AMBIL DATA TARGET
$stmt = mysqli_prepare($conn,
    "SELECT * FROM target WHERE user_id = ? ORDER BY created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$targets = [];

while ($row = mysqli_fetch_assoc($result)) {
    $targets[] = $row;
}

mysqli_stmt_close($stmt);

// RINGKASAN
$total_target = count($targets);
$total_terkumpul = 0;
$total_nominal = 0;

foreach ($targets as $target) {
    $total_terkumpul += (float) $target['terkumpul'];
    $total_nominal += (float) $target['target_nominal'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Tabungan | SAVORA</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="target.css">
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
            <a href="target.php" class="active">Target Tabungan</a>
        </nav>

        <button type="button" class="theme-toggle">
    ☀️ Light Mode
</button>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout-link">Keluar</a>
        </div>
    </aside>

    <main class="main-content">

        <header class="target-header">
            <div>
                <p class="eyebrow">PERENCANAAN KEUANGAN</p>
                <h1>Target Tabungan</h1>
                <p class="subtitle">Wujudkan rencana keuanganmu, satu langkah demi satu langkah.</p>
            </div>
        </header>

        <?php if ($pesan !== ''): ?>
            <div class="target-alert <?= htmlspecialchars($tipe_pesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <section class="target-summary">
            <div class="summary-card">
                <span>Total Target</span>
                <h2><?= $total_target ?></h2>
                <small>Target yang kamu buat</small>
            </div>

            <div class="summary-card">
                <span>Total Terkumpul</span>
                <h2>Rp <?= number_format($total_terkumpul, 0, ',', '.') ?></h2>
                <small>Jumlah tabungan saat ini</small>
            </div>

            <div class="summary-card">
                <span>Total Nominal Target</span>
                <h2>Rp <?= number_format($total_nominal, 0, ',', '.') ?></h2>
                <small>Jumlah seluruh target</small>
            </div>
        </section>

        <section class="target-form-section">
            <div class="section-heading">
                <div>
                    <h2>Buat Target Baru</h2>
                    <p>Mulai rencanakan tabungan impianmu.</p>
                </div>
            </div>

            <form method="POST" class="target-form">
                <input type="hidden" name="aksi" value="tambah">

                <div class="form-group">
                    <label>Nama Target</label>
                    <input type="text" name="nama_target"
                           placeholder="Contoh: Beli Laptop" maxlength="100" required>
                </div>

                <div class="form-group">
                    <label>Nominal Target (Rp)</label>
                    <input type="number" name="target_nominal"
                           placeholder="Contoh: 5000000" min="1" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Tanggal Target</label>
                    <input type="date" name="tanggal_target">
                </div>

                <button type="submit" class="btn-target">+ Buat Target</button>
            </form>
        </section>

        <section class="target-list-section">
            <div class="section-heading">
                <div>
                    <h2>Target Saya</h2>
                    <p>Pantau perkembangan tabunganmu di sini.</p>
                </div>
            </div>

            <?php if (count($targets) > 0): ?>
                <div class="target-grid">

                    <?php foreach ($targets as $target): ?>
                        <?php
                            $nominal_target = (float) $target['target_nominal'];
                            $terkumpul = (float) $target['terkumpul'];
                            $persen = $nominal_target > 0
                                ? min(100, ($terkumpul / $nominal_target) * 100)
                                : 0;
                        ?>

                        <article class="goal-card">
                            <div class="goal-top">
                                <div>
                                    <span class="goal-label">TARGET TABUNGAN</span>
                                    <h3><?= htmlspecialchars($target['nama_target']) ?></h3>
                                </div>

                                <?php if ($persen >= 100): ?>
                                    <span class="goal-status done">Tercapai</span>
                                <?php else: ?>
                                    <span class="goal-status">Berjalan</span>
                                <?php endif; ?>
                            </div>

                            <div class="goal-amount">
                                <strong>Rp <?= number_format($terkumpul, 0, ',', '.') ?></strong>
                                <span>dari Rp <?= number_format($nominal_target, 0, ',', '.') ?></span>
                            </div>

                            <div class="progress-info">
                                <span>Progres tabungan</span>
                                <strong><?= number_format($persen, 1, ',', '.') ?>%</strong>
                            </div>

                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?= $persen ?>%"></div>
                            </div>

                            <div class="goal-date">
                                <?php if (!empty($target['tanggal_target'])): ?>
                                    Target tanggal:
                                    <?= date('d/m/Y', strtotime($target['tanggal_target'])) ?>
                                <?php else: ?>
                                    Tanggal target belum ditentukan
                                <?php endif; ?>
                            </div>

                            <?php if ($persen < 100): ?>
                                <form method="POST" class="saving-form">
                                    <input type="hidden" name="aksi" value="tabung">
                                    <input type="hidden" name="target_id"
                                           value="<?= (int) $target['id'] ?>">

                                    <input type="number" name="jumlah_tabungan"
                                           placeholder="Jumlah yang ditabung"
                                           min="1" step="0.01" required>

                                    <button type="submit">+ Tambah Tabungan</button>
                                </form>
                            <?php endif; ?>

                            <form method="POST" class="delete-goal-form"
                                  onsubmit="return confirm('Yakin ingin menghapus target ini?')">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="target_id"
                                       value="<?= (int) $target['id'] ?>">
                                <button type="submit">Hapus Target</button>
                            </form>
                        </article>

                    <?php endforeach; ?>

                </div>
            <?php else: ?>
                <div class="empty-target">
                    <div class="empty-icon">✦</div>
                    <h3>Belum Ada Target Tabungan</h3>
                    <p>Buat target pertamamu dan mulai kumpulkan tabungan.</p>
                </div>
            <?php endif; ?>

        </section>

    </main>
</div>
<script src="tema.js"></script>
</body>
</html>
