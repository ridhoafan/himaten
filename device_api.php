<?php
header('Content-Type: application/json');
include 'db_config.php';

// --- Bagian ini untuk ESP32 untuk MENDAPATKAN PENGATURAN ---
// Kita letakkan ini di bagian paling atas untuk memastikan ia berjalan terlebih dahulu.
if (isset($_GET['action']) && $_GET['action'] == 'get_settings') {
    $settings = [];
    $result = $conn->query("SELECT * FROM settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    // Kirim semua pengaturan sebagai respons JSON
    echo json_encode($settings);
    $conn->close();
    exit(); // PENTING: Hentikan skrip di sini agar tidak menjalankan logika lain di bawah.
}

// Inisialisasi respons default untuk semua aksi lainnya
$response = ['status' => 'error', 'message' => 'Aksi tidak valid'];
$commandFile = 'command.json';

// --- Bagian ini untuk WEBSITE (JavaScript) untuk MENGATUR perintah ---
if (isset($_POST['action']) && $_POST['action'] == 'set_command') {
    $commandData = [
        'command' => $_POST['command'] ?? 'none',
        'user_id' => $_POST['user_id'] ?? 0,
        'status' => 'pending'
    ];
    file_put_contents($commandFile, json_encode($commandData));
    $response = ['status' => 'success', 'message' => 'Perintah diatur'];
}

// --- Bagian ini untuk ESP32 untuk MENDAPATKAN perintah ---
if (isset($_GET['action']) && $_GET['action'] == 'get_command') {
    if (file_exists($commandFile)) {
        $commandData = json_decode(file_get_contents($commandFile), true);
        if ($commandData['status'] == 'pending') {
            $response = $commandData;
        } else {
            $response = ['command' => 'none'];
        }
    } else {
        $response = ['command' => 'none'];
    }
}

// --- Bagian ini untuk ESP32 untuk MELAPORKAN hasil ---
if (isset($_POST['action']) && $_POST['action'] == 'report_result') {
    $user_id = $_POST['user_id'];
    $commandStatus = 'completed';
    $errorMessage = '';

    if (isset($_POST['rfid_uid'])) {
        $rfid_uid = $_POST['rfid_uid'];
        $sql = "UPDATE users SET rfid_uid = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $rfid_uid, $user_id);
        if (!$stmt->execute() && $conn->errno == 1062) {
            $errorMessage = "UID RFID ini sudah terdaftar.";
            $commandStatus = 'error';
        }
    }
    
    if (isset($_POST['fingerprint_id'])) {
        $fingerprint_id = $_POST['fingerprint_id'];
        $sql = "UPDATE users SET fingerprint_id = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $fingerprint_id, $user_id);
        if (!$stmt->execute() && $conn->errno == 1062) {
            $errorMessage = "ID Sidik Jari ini sudah terdaftar.";
            $commandStatus = 'error';
        }
    }
    
    $commandData = ['command' => 'none', 'status' => $commandStatus, 'message' => $errorMessage];
    file_put_contents($commandFile, json_encode($commandData));
    $response = ['status' => 'success', 'message' => 'Hasil dilaporkan'];
}

// --- Bagian ini untuk WEBSITE (JavaScript) untuk MEMERIKSA status ---
if (isset($_GET['action']) && $_GET['action'] == 'check_status') {
    if (file_exists($commandFile)) {
        $response = json_decode(file_get_contents($commandFile), true);
    } else {
        $response = ['status' => 'idle'];
    }
}


echo json_encode($response);
if (isset($conn)) {
    $conn->close();
}
?>