<?php
date_default_timezone_set('Asia/Jakarta');
include 'db_config.php';

function sendError($message) { echo "ERROR," . $message; exit(); }
if ($_SERVER["REQUEST_METHOD"] != "POST") { sendError("Metode tidak valid"); }

$settings = [];
$result = $conn->query("SELECT * FROM settings");
while ($row = $result->fetch_assoc()) { $settings[$row['setting_key']] = $row['setting_value']; }

$dayOfWeek = date('N');
$currentTime = date('H:i:s');
$currentDate = date('Y-m-d');
$startTime = $settings['work_start_time'] ?? '00:00:00';
$endTime = $settings['work_end_time'] ?? '23:59:59';

if ($currentTime < $startTime || $currentTime > $endTime) { sendError("Di Luar Jam Kerja"); }

$fingerprint_id = $_POST['fingerprint_id'] ?? null;
$rfid_uid = $_POST['rfid_uid'] ?? null;
if (!$fingerprint_id && !$rfid_uid) { sendError("ID tidak ada"); }

$log_type = $fingerprint_id ? "Fingerprint" : "RFID";

if ($log_type == "Fingerprint") {
    $sql = "SELECT id, username FROM users WHERE fingerprint_id = ?";
    $stmt = $conn->prepare($sql); $stmt->bind_param("i", $fingerprint_id);
} else {
    $sql = "SELECT id, username FROM users WHERE rfid_uid = ?";
    $stmt = $conn->prepare($sql); $stmt->bind_param("s", $rfid_uid);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) { sendError("Tidak Terdaftar"); }
$user = $result->fetch_assoc();
$user_id = $user['id'];
$username = $user['username'];
$stmt->close();

$sql_schedule = "SELECT id FROM schedules WHERE user_id = ? AND day_of_week = ?";
$stmt_schedule = $conn->prepare($sql_schedule);
$stmt_schedule->bind_param("ii", $user_id, $dayOfWeek);
$stmt_schedule->execute();
if ($stmt_schedule->get_result()->num_rows == 0) {
    sendError("Anda tidak piket hari ini"); // Pesan error yang lebih baik
}
$stmt_schedule->close();

// --- LOGIKA BARU UNTUK MASUK/KELUAR ---
$sql_check = "SELECT id, check_in_time FROM attendance_log WHERE user_id = ? AND attendance_date = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("is", $user_id, $currentDate);
$stmt_check->execute();
$log_today = $stmt_check->get_result()->fetch_assoc();
$stmt_check->close();

if (!$log_today) {
    // Belum ada log untuk hari ini -> ini adalah ABSEN MASUK
    $sql = "INSERT INTO attendance_log (user_id, attendance_date, check_in_time, log_type_in) VALUES (?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql);
    $stmt_insert->bind_param("isss", $user_id, $currentDate, $currentTime, $log_type);
    if ($stmt_insert->execute()) {
        echo "MASUK," . $username;
    } else {
        sendError("DB Log Error");
    }
    $stmt_insert->close();
} else {
    // Sudah ada log untuk hari ini -> ini adalah ABSEN KELUAR
    $log_id = $log_today['id'];
    $sql = "UPDATE attendance_log SET check_out_time = ?, log_type_out = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql);
    $stmt_update->bind_param("ssi", $currentTime, $log_type, $log_id);
     if ($stmt_update->execute()) {
        echo "KELUAR," . $username;
    } else {
        sendError("DB Log Error");
    }
    $stmt_update->close();
}
$conn->close();
?>