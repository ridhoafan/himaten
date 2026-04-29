<?php
// Langkah 1: Muat semua pustaka yang diinstal oleh Composer
require 'vendor/autoload.php';
include 'db_config.php';

// Gunakan kelas-kelas yang diperlukan dari PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// Atur zona waktu ke Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Buat objek Spreadsheet baru (seperti membuka file Excel kosong)
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Laporan Absensi'); // Beri nama sheet

// Tulis header tabel di baris 1
$sheet->setCellValue('A1', 'Tanggal');
$sheet->setCellValue('B1', 'Nama Pengguna');
$sheet->setCellValue('C1', 'Waktu Masuk');
$sheet->setCellValue('D1', 'Waktu Keluar');
$sheet->setCellValue('E1', 'Status');

// Beri gaya pada header (tebal, di tengah)
$headerStyle = [
    'font' => ['bold' => true,],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,],
];
$sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

// Ambil data dari database
$sql = "SELECT u.username, al.attendance_date, al.check_in_time, al.check_out_time
        FROM attendance_log al
        JOIN users u ON al.user_id = u.id
        WHERE al.attendance_date >= ? AND al.attendance_date <= ?
        ORDER BY al.attendance_date ASC, u.username ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();

// Tulis data ke spreadsheet mulai dari baris 2
$rowNumber = 2;
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $status = "Tidak Hadir"; // Default
        if ($row['check_in_time'] && !$row['check_out_time']) {
            $status = "Tidak Absen Keluar";
        } elseif ($row['check_in_time'] && $row['check_out_time']) {
            $status = "Selesai";
        }

        $sheet->setCellValue('A' . $rowNumber, $row['attendance_date']);
        $sheet->setCellValue('B' . $rowNumber, $row['username']);
        $sheet->setCellValue('C' . $rowNumber, $row['check_in_time']);
        $sheet->setCellValue('D' . $rowNumber, $row['check_out_time'] ?? '-');
        $sheet->setCellValue('E' . $rowNumber, $status);
        $rowNumber++;
    }
}

// Atur lebar kolom agar otomatis menyesuaikan dengan konten
foreach (range('A', 'E') as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

// Siapkan file untuk diunduh oleh browser
$filename = "laporan_absensi_".$start_date."_hingga_".$end_date.".xlsx";

// Kirim header HTTP yang benar
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Buat "penulis" file Xlsx dan simpan ke output PHP
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

$conn->close();
exit();
?>