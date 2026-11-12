
<?php
session_start();
require_once "koneksi.php";

$pesan = "";

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nama, password FROM users WHERE email = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];

        header("Location: dashboard.php");
        exit;
    } else {
        $pesan = "Email atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SAVORA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="register-container">
    <div class="register-card">

        <h1>SAVORA</h1>
        <p class="subtitle">Welcome Back</p>

        <?php if (isset($_GET['daftar'])): ?>
            <p class="pesan">Akun berhasil dibuat! Silakan login.</p>
        <?php endif; ?>

        <?php if ($pesan !== ""): ?>
            <p class="pesan"><?= htmlspecialchars($pesan) ?></p>
        <?php endif; ?>

        <form method="POST">

            <label>Email</label>
            <input type="email" name="email"
                   placeholder="Masukkan email" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit">LOGIN</button>

        </form>

        <p class="login-link">
            Belum punya akun?
            <a href="register.php">Register</a>
        </p>

    </div>
</div>

</body>
</html>
