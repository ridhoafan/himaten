<?php
include 'db_config.php';
// Atur zona waktu ke Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$end_date_for_query = date('Y-m-d', strtotime($end_date . ' +1 day'));

$filename = "laporan_absensi_".$start_date."_hingga_".$end_date.".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Nama Pengguna', 'Waktu Absen', 'Status', 'Metode Absensi']);

$sql = "SELECT u.username, al.log_time, al.log_status, al.log_type 
        FROM attendance_log al JOIN users u ON al.user_id = u.id
        WHERE al.log_time >= ? AND al.log_time < ? ORDER BY al.log_time DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date_for_query);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
$conn->close();
exit();
?>