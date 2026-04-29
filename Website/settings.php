<?php include 'auth_check.php'; ?>
<?php
include 'db_config.php';

// Logika untuk MEMPERBARUI pengaturan saat formulir disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['saveSettings'])) {
    $settings_to_update = [
        'device_name' => $_POST['device_name'],
        'late_threshold' => $_POST['late_threshold'],
        'work_start_time' => $_POST['work_start_time'],
        'work_end_time' => $_POST['work_end_time']
    ];
    $sql = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
    $stmt = $conn->prepare($sql);
    foreach ($settings_to_update as $key => $value) {
        $stmt->bind_param("ss", $value, $key);
        $stmt->execute();
    }
    $_SESSION['message'] = "<p style='color:#28a745;'>Pengaturan berhasil disimpan!</p>";
    header("Location: settings.php");
    exit();
}

// Ambil pengaturan saat ini dari database untuk ditampilkan di formulir
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem</title>
    <!-- SATU-SATUNYA SUMBER GAYA VISUAL ADALAH FILE INI -->
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>Pengaturan Sistem</h1>
        <?php include 'nav.php'; ?>
    </div>
    
    <div class="container">
        <p>Ubah pengaturan global untuk sistem absensi di sini.</p>
        <?php
        if (isset($_SESSION['message'])) {
            echo $_SESSION['message'];
            unset($_SESSION['message']);
        }
        ?>
        <form class="form-container" action="settings.php" method="POST">
            <div class="form-group">
                <label for="device_name">Nama Mesin</label>
                <input type="text" id="device_name" name="device_name" value="<?php echo htmlspecialchars($settings['device_name'] ?? ''); ?>">
                <small>Nama ini akan ditampilkan di layar LCD perangkat absensi.</small>
            </div>

            <div class="form-group">
                <label for="late_threshold">Batas Waktu Keterlambatan</label>
                <input type="time" step="1" id="late_threshold" name="late_threshold" value="<?php echo htmlspecialchars($settings['late_threshold'] ?? ''); ?>">
                <small>Absen 'Masuk' setelah waktu ini akan ditandai "Terlambat".</small>
            </div>

            <div class="form-group">
                <label for="work_start_time">Jam Mulai Absen</label>
                <input type="time" step="1" id="work_start_time" name="work_start_time" value="<?php echo htmlspecialchars($settings['work_start_time'] ?? ''); ?>">
                <small>Absensi hanya valid setelah waktu ini.</small>
            </div>

            <div class="form-group">
                <label for="work_end_time">Jam Selesai Absen</label>
                <input type="time" step="1" id="work_end_time" name="work_end_time" value="<?php echo htmlspecialchars($settings['work_end_time'] ?? ''); ?>">
                <small>Absensi tidak lagi valid setelah waktu ini.</small>
            </div>
            
            <input type="submit" name="saveSettings" value="Simpan Pengaturan">
        </form>
    </div>
</body>
</html>