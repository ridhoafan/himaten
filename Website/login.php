<?php
session_start();
$error = "";
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("location: index.php");
    exit;
}
define('VALID_USERNAME', 'admin');
define('VALID_PASSWORD', 'admin12');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    if ($username == VALID_USERNAME && $password == VALID_PASSWORD) {
        $_SESSION['loggedin'] = true;
        header("location: index.php");
        exit;
    } else {
        $error = "Nama pengguna atau kata sandi salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- TAMBAHKAN BARIS INI -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Absensi</title>
    <link rel="stylesheet" href="style.css">
</head>
<!-- Perubahan #1: Tambahkan kelas 'login-body' -->
<body class="login-body">
    <!-- Perubahan #2: Tambahkan kelas 'login-container' -->
    <div class="form-container login-container">
        <h1 style="text-align:center; color:#1b4322;">Login Admin</h1>
        <p style="text-align:center; color:#888;">Silakan masuk untuk mengelola sistem.</p>
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="username">Nama Pengguna:</label>
                <input type="text" name="username" id="username" required>
            </div>
            <div class="form-group">
                <label for="password">Kata Sandi:</label>
                <input type="password" name="password" id="password" required>
            </div>
            <?php if(!empty($error)): ?>
                <p style="color:#ff5252; text-align:center;"><?php echo $error; ?></p>
            <?php endif; ?>
            <input type="submit" value="Login">
        </form>
    </div>
</body>
</html>