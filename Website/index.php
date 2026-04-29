<?php
include 'auth_check.php';
include 'db_config.php';
date_default_timezone_set('Asia/Jakarta');

// Ambil pengaturan
$settings = [];
$result_settings = $conn->query("SELECT * FROM settings");
while ($row = $result_settings->fetch_assoc()) { $settings[$row['setting_key']] = $row['setting_value']; }
$late_threshold = $settings['late_threshold'] ?? '08:00:00';
$device_name = $settings['device_name'] ?? 'HIMATEN';

// --- Logika Dasbor Harian ---
$dayOfWeek = date('N'); // 1=Senin, ..., 7=Minggu

// 1. Ambil daftar semua yang dijadwalkan hari ini
$sql_dijadwalkan = "SELECT u.id, u.username FROM schedules s JOIN users u ON s.user_id = u.id WHERE s.day_of_week = ?";
$stmt_dijadwalkan = $conn->prepare($sql_dijadwalkan);
$stmt_dijadwalkan->bind_param("i", $dayOfWeek);
$stmt_dijadwalkan->execute();
$dijadwalkan_result = $stmt_dijadwalkan->get_result();
$dijadwalkan_users = [];
while($row = $dijadwalkan_result->fetch_assoc()) {
    $dijadwalkan_users[$row['id']] = $row['username'];
}

// 2. Ambil semua log absensi untuk hari ini
$sql_log_today = "SELECT user_id, check_in_time, check_out_time FROM attendance_log WHERE attendance_date = CURDATE()";
$log_today_result = $conn->query($sql_log_today);
$absensi_hari_ini = [];
while($row = $log_today_result->fetch_assoc()) {
    $absensi_hari_ini[$row['user_id']] = $row;
}

// 3. Pisahkan pengguna menjadi kategori: Sudah Hadir vs. Belum Hadir
$hadir_users = [];
$belum_hadir_users = [];
foreach ($dijadwalkan_users as $id => $username) {
    if (array_key_exists($id, $absensi_hari_ini)) {
        $hadir_users[$id] = ['username' => $username, 'check_in' => $absensi_hari_ini[$id]['check_in_time'], 'check_out' => $absensi_hari_ini[$id]['check_out_time']];
    } else {
        $belum_hadir_users[$id] = $username;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dasbor Absensi Harian</title>
    <link rel="stylesheet" href="style.css">
    <meta http-equiv="refresh" content="60">
</head>
<body>
    <div class="header">
        <h1>Dasbor Harian <?php echo htmlspecialchars($device_name); ?></h1>
        <?php include 'nav.php'; ?>
    </div>
    
    <div class="container">
        <h2>Status Piket Hari Ini (<?php echo date('l, d F Y'); ?>)</h2>
        <p>Halaman ini akan diperbarui secara otomatis setiap menit.</p>
        
        <div class="status-grid">
            <!-- Kolom untuk yang Sudah Hadir -->
            <div class="status-column">
                <h3 class="status-header present">Sudah Hadir (<?php echo count($hadir_users); ?>)</h3>
                <div class="card-container">
                    <?php if (!empty($hadir_users)): ?>
                        <?php foreach($hadir_users as $id => $data): ?>
                            <div class="user-card present-card">
                                <div class="user-name"><a href="user_profile.php?id=<?php echo $id; ?>"><?php echo htmlspecialchars($data['username']); ?></a></div>
                                <div class="time-info">
                                    <span class="time-label">Masuk:</span>
                                    <span class="time-value <?php echo ($data['check_in'] > $late_threshold) ? 'late' : 'ontime'; ?>">
                                        <?php echo date('H:i', strtotime($data['check_in'])); ?>
                                    </span>
                                </div>
                                <div class="time-info">
                                    <span class="time-label">Keluar:</span>
                                    <span class="time-value">
                                        <?php echo $data['check_out'] ? date('H:i', strtotime($data['check_out'])) : '...'; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align:center; padding: 20px;">Belum ada yang hadir.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kolom untuk yang Belum Hadir -->
            <div class="status-column">
                <h3 class="status-header absent">Belum Hadir (<?php echo count($belum_hadir_users); ?>)</h3>
                <div class="card-container">
                     <?php if (!empty($belum_hadir_users)): ?>
                        <?php foreach($belum_hadir_users as $id => $username): ?>
                             <div class="user-card absent-card">
                                <div class="user-name"><?php echo htmlspecialchars($username); ?></div>
                                <div class="time-info">
                                    <span class="time-label" style="color: #888;">Menunggu Absen Masuk...</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                         <p style="text-align:center; padding: 20px;">Semua yang dijadwalkan sudah hadir. Kerja bagus!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>