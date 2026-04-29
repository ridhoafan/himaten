<?php
include 'auth_check.php'; // Lindungi halaman ini
include 'db_config.php';
date_default_timezone_set('Asia/Jakarta');

// Pastikan ID pengguna valid diberikan di URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_users.php"); // Jika tidak ada ID, kembali ke daftar pengguna
    exit();
}
$user_id = intval($_GET['id']);

// Ambil detail pengguna (nama, dll.)
$sql_user = "SELECT username FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
if ($user_result->num_rows == 0) {
    echo "Pengguna tidak ditemukan.";
    exit();
}
$user = $user_result->fetch_assoc();
$username = $user['username'];

// Ambil semua riwayat absensi untuk pengguna ini
$sql_log = "SELECT attendance_date, check_in_time, check_out_time, log_type_in, log_type_out 
            FROM attendance_log 
            WHERE user_id = ? 
            ORDER BY attendance_date DESC";
$stmt_log = $conn->prepare($sql_log);
$stmt_log->bind_param("i", $user_id);
$stmt_log->execute();
$log_result = $stmt_log->get_result();

// Ambil pengaturan untuk batas keterlambatan
$settings = [];
$result_settings = $conn->query("SELECT * FROM settings");
while ($row = $result_settings->fetch_assoc()) { $settings[$row['setting_key']] = $row['setting_value']; }
$late_threshold = $settings['late_threshold'] ?? '08:00:00';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengguna: <?php echo htmlspecialchars($username); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>Profil Absensi: <?php echo htmlspecialchars($username); ?></h1>
        <?php include 'nav.php'; ?>
    </div>
    
    <div class="container">
        <a href="javascript:history.back()" class="btn" style="margin-bottom: 2em;">&larr; Kembali</a>

        <h2>Riwayat Absensi Lengkap</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Waktu Masuk</th>
                    <th>Metode Masuk</th>
                    <th>Waktu Keluar</th>
                    <th>Metode Keluar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($log_result->num_rows > 0) {
                    while($row = $log_result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . date('l, d M Y', strtotime($row["attendance_date"])) . "</td>";
                        
                        if ($row["check_in_time"]) {
                            if ($row["check_in_time"] > $late_threshold) {
                                echo "<td style='color:#ffd740;'>" . $row["check_in_time"] . " (Terlambat)</td>";
                            } else {
                                echo "<td style='color:#28a745;'>" . $row["check_in_time"] . "</td>";
                            }
                        } else {
                            echo "<td>-</td>";
                        }
                        
                        echo "<td>" . htmlspecialchars($row["log_type_in"] ?? '-') . "</td>";
                        echo "<td>" . ($row["check_out_time"] ?? '-') . "</td>";
                        echo "<td>" . htmlspecialchars($row["log_type_out"] ?? '-') . "</td>";

                        $status = "";
                        if ($row["check_in_time"] && !$row["check_out_time"]) {
                           $status = "<span style='color:orange;'>Tidak Absen Keluar</span>";
                        } elseif ($row["check_in_time"] && $row["check_out_time"]) {
                           $status = "<span style='color:lightgreen;'>Selesai</span>";
                        } else {
                           $status = "<span style='color:red;'>Tidak Hadir</span>";
                        }
                        echo "<td>" . $status . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>Pengguna ini belum memiliki riwayat absensi.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php $conn->close(); ?>