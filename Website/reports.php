<?php
include 'auth_check.php';
include 'db_config.php';
date_default_timezone_set('Asia/Jakarta');

// Logika untuk filter tanggal dan pengguna
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('monday this week'));
$end_date = $_GET['end_date'] ?? date('Y-m-d', strtotime('sunday this week'));
$selected_user_id = $_GET['user_id'] ?? 'all';

// Ambil pengaturan
$settings = [];
$result_settings = $conn->query("SELECT * FROM settings");
while ($row = $result_settings->fetch_assoc()) { $settings[$row['setting_key']] = $row['setting_value']; }
$late_threshold = $settings['late_threshold'] ?? '08:00:00';
$device_name = $settings['device_name'] ?? 'HIMATEN';

// Ambil daftar pengguna untuk dropdown filter
$users_list_result = $conn->query("SELECT id, username FROM users ORDER BY username");

// --- Logika untuk Rekapitulasi Pengguna ---
$recap_data = [];
$user_where_clause = ($selected_user_id == 'all') ? '' : 'WHERE id = ' . intval($selected_user_id);
$sql_users = "SELECT id, username FROM users " . $user_where_clause . " ORDER BY username";
$users_result_for_recap = $conn->query($sql_users);
while($user = $users_result_for_recap->fetch_assoc()) {
    $user_id = $user['id'];
    $sql_user_recap = "SELECT COUNT(id) AS total_hadir, SUM(IF(check_in_time > ?, 1, 0)) AS total_terlambat FROM attendance_log WHERE user_id = ? AND attendance_date BETWEEN ? AND ?";
    $stmt_user_recap = $conn->prepare($sql_user_recap);
    $stmt_user_recap->bind_param("siss", $late_threshold, $user_id, $start_date, $end_date);
    $stmt_user_recap->execute();
    $recap_row = $stmt_user_recap->get_result()->fetch_assoc();

    $sql_user_schedule = "SELECT day_of_week FROM schedules WHERE user_id = ?";
    $stmt_user_schedule = $conn->prepare($sql_user_schedule);
    $stmt_user_schedule->bind_param("i", $user_id);
    $stmt_user_schedule->execute();
    $schedule_result = $stmt_user_schedule->get_result();
    $scheduled_days = [];
    while($day = $schedule_result->fetch_assoc()) { $scheduled_days[] = $day['day_of_week']; }

    $total_scheduled = 0;
    $begin = new DateTime($start_date);
    $end = new DateTime($end_date);
    $end = $end->modify('+1 day');
    $interval = new DateInterval('P1D');
    $daterange = new DatePeriod($begin, $interval, $end);
    foreach($daterange as $date){ if (in_array($date->format('N'), $scheduled_days)) { $total_scheduled++; } }
    
    $total_hadir = $recap_row['total_hadir'] ?? 0;
    $total_missed = max(0, $total_scheduled - $total_hadir);
    
    $recap_data[] = [
        'id' => $user_id,
        'username' => $user['username'],
        'total_hadir' => $total_hadir,
        'total_terlambat' => $recap_row['total_terlambat'] ?? 0,
        'total_missed' => $total_missed
    ];
}

// --- Query untuk Log Detail ---
$log_where_clause = ($selected_user_id == 'all') ? '' : 'AND u.id = ' . intval($selected_user_id);
$sql_log = "SELECT u.id AS user_id, u.username, al.attendance_date, al.check_in_time, al.check_out_time 
            FROM attendance_log al JOIN users u ON al.user_id = u.id 
            WHERE al.attendance_date >= ? AND al.attendance_date <= ? {$log_where_clause} 
            ORDER BY al.attendance_date DESC, al.check_in_time DESC";
$stmt_log = $conn->prepare($sql_log);
$stmt_log->bind_param("ss", $start_date, $end_date);
$stmt_log->execute();
$log_result = $stmt_log->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan & Rekapitulasi</title>
    <link rel="stylesheet" href="style.css">
    
    <!-- Pustaka untuk Dropdown Pencarian (Select2) -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>
<body>
    <div class="header">
        <h1>Laporan & Rekapitulasi</h1>
        <?php include 'nav.php'; ?>
    </div>
    
    <div class="container">
        <!-- Form Filter yang Ditingkatkan -->
        <div class="form-container filter-form">
            <form method="GET" action="reports.php">
                <div>
                    <label for="start_date">Dari Tanggal:</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div>
                    <label for="end_date">Sampai Tanggal:</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div>
                    <label for="user_id_select">Pengguna:</label>
                    <select name="user_id" id="user_id_select" style="width: 200px;">
                        <option value="all">Semua Pengguna</option>
                        <?php
                        if ($users_list_result->num_rows > 0) {
                            $users_list_result->data_seek(0);
                            while($user = $users_list_result->fetch_assoc()) {
                                $selected = ($selected_user_id == $user['id']) ? 'selected' : '';
                                echo "<option value='{$user['id']}' {$selected}>" . htmlspecialchars($user['username']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn">Filter</button>
            </form>
        </div>
        
        <!-- Tabel Rekapitulasi Pengguna -->
        <h2 style="margin-top: 2em;">Rekapitulasi Kinerja Pengguna</h2>
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Nama Pengguna</th>
                    <th>Total Hadir</th>
                    <th>Total Terlambat</th>
                    <th>Piket Terlewat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recap_data)): ?>
                    <?php foreach ($recap_data as $row): ?>
                        <tr>
                            <td><a href="user_profile.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['username']); ?></a></td>
                            <td><?php echo $row['total_hadir']; ?> hari</td>
                            <td <?php if($row['total_terlambat'] > 0) echo "style='color:#ffd740;'"; ?>><?php echo $row['total_terlambat']; ?> hari</td>
                            <td <?php if($row['total_missed'] > 0) echo "style='color:#ff5252;'"; ?>><?php echo $row['total_missed']; ?> hari</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4">Tidak ada data untuk direkapitulasi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Tabel Log Absensi yang Dikelompokkan -->
        <h2 style="margin-top: 2em;">Detail Log Absensi</h2>
        <div class="action-buttons">
            <a href="export_excel.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&user_id=<?php echo $selected_user_id; ?>" class="btn">Ekspor ke Excel</a>
        </div>
        <?php
        if ($log_result->num_rows > 0) {
            $current_date = null;
            $log_result->data_seek(0); 
            while($row = $log_result->fetch_assoc()) {
                if ($row['attendance_date'] != $current_date) {
                    if ($current_date !== null) { echo '</tbody></table>'; }
                    $current_date = $row['attendance_date'];
                    echo "<h3 style='margin-top: 2em; border-bottom: 2px solid #1b4322; padding-bottom: 5px;'>Laporan Tanggal: " . date('l, d F Y', strtotime($current_date)) . "</h3>";
                    echo '<table><thead><tr><th>Tanggal</th><th>Nama</th><th>Waktu Masuk</th><th>Waktu Keluar</th><th>Status</th></tr></thead><tbody>';
                }
                echo "<tr>";
                echo "<td>" . date('d M Y', strtotime($row["attendance_date"])) . "</td>";
                echo "<td><a href='user_profile.php?id=" . $row["user_id"] . "'>" . htmlspecialchars($row["username"]) . "</a></td>";
                if ($row["check_in_time"]) {
                    if ($row["check_in_time"] > $late_threshold) { echo "<td style='color:#ffd740;'>" . $row["check_in_time"] . " (Terlambat)</td>"; }
                    else { echo "<td style='color:#28a745;'>" . $row["check_in_time"] . "</td>"; }
                } else { echo "<td>-</td>"; }
                echo "<td>" . ($row["check_out_time"] ?? '-') . "</td>";
                $status = "";
                if ($row["check_in_time"] && !$row["check_out_time"]) { $status = "<span style='color:orange;'>Tidak Absen Keluar</span>"; }
                elseif ($row["check_in_time"] && $row["check_out_time"]) { $status = "<span style='color:lightgreen;'>Selesai</span>"; }
                echo "<td>" . $status . "</td>";
                echo "</tr>";
            }
            echo '</tbody></table>';
        } else {
            echo "<div class='form-container'><p>Tidak ada data absensi pada rentang tanggal yang dipilih.</p></div>";
        }
        ?>
    </div>

<script>
    // Inisialisasi Select2 pada dropdown pengguna
    $(document).ready(function() {
        $('#user_id_select').select2();
    });
</script>

</body>
</html>
<?php $conn->close(); ?>