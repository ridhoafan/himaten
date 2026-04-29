<?php include 'auth_check.php'; ?>
<?php
include 'db_config.php';

$days = [ 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu' ];

// Logika untuk MENAMBAHKAN entri jadwal
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addSchedule'])) {
    $user_id = $_POST['user_id'];
    $day_of_week = $_POST['day_of_week'];

    if (!empty($user_id) && !empty($day_of_week)) {
        $sql = "INSERT INTO schedules (user_id, day_of_week) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $day_of_week);

        // --- INI ADALAH PERBAIKAN PENTING ---
        // Kita menggunakan blok try...catch untuk menangani error duplikasi
        try {
            if ($stmt->execute()) {
                $_SESSION['message'] = "<p style='color:#28a745;'>Jadwal berhasil ditambahkan!</p>";
            } else {
                // Ini akan berjalan untuk error umum lainnya
                $_SESSION['message'] = "<p style='color:#ff5252;'>Error: Gagal menambahkan jadwal.</p>";
            }
        } catch (mysqli_sql_exception $e) {
            // Jika terjadi exception (seperti duplikasi), kita tangkap di sini
            if ($e->getCode() == 1062) { // 1062 adalah kode untuk Duplicate entry
                $_SESSION['message'] = "<p style='color:orange;'>Pengguna ini sudah ada dalam jadwal untuk hari tersebut.</p>";
            } else {
                // Untuk exception lain yang tidak kita duga
                $_SESSION['message'] = "<p style='color:#ff5252;'>Database Error: " . $e->getMessage() . "</p>";
            }
        }
        // --- AKHIR DARI PERBAIKAN ---

        $stmt->close();
    } else {
        $_SESSION['message'] = "<p style='color:#ff5252;'>Error: Pengguna dan hari harus dipilih.</p>";
    }
    header("Location: manage_schedule.php");
    exit();
}

// Logika untuk MENGHAPUS entri jadwal (ini sudah benar, tidak perlu diubah)
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $scheduleIdToDelete = $_GET['delete'];
    $sql = "DELETE FROM schedules WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $scheduleIdToDelete);
    if ($stmt->execute()) {
        $_SESSION['message'] = "<p style='color:#28a745;'>Jadwal berhasil dihapus!</p>";
    } else {
        $_SESSION['message'] = "<p style='color:#ff5252;'>Error: Gagal menghapus jadwal.</p>";
    }
    $stmt->close();
    header("Location: manage_schedule.php");
    exit();
}

// Sisa kode tidak berubah...
$users_result = $conn->query("SELECT id, username FROM users ORDER BY username");
$schedules_data = [];
for ($i = 1; $i <= 5; $i++) {
    $sql = "SELECT s.id, u.username FROM schedules s JOIN users u ON s.user_id = u.id WHERE s.day_of_week = $i ORDER BY u.username";
    $result = $conn->query($sql);
    $schedules_data[$i] = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal Piket</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>
<body>
    <div class="header">
        <h1>Kelola Jadwal</h1>
        <?php include 'nav.php'; ?>
    </div>
    
    <div class="container">
        <div class="form-container">
            <h2>Tambahkan ke Jadwal</h2>
            <form action="manage_schedule.php" method="POST">
                <div class="form-group">
                    <label for="user_id">Pilih Pengguna:</label>
                    <select name="user_id" id="user_id_select" required style="width: 250px;">
                        <option value="">-- Ketik untuk mencari pengguna --</option>
                        <?php
                        if ($users_result->num_rows > 0) {
                            while($user = $users_result->fetch_assoc()) {
                                echo "<option value='" . $user['id'] . "'>" . htmlspecialchars($user['username']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="day_of_week">Pilih Hari:</label>
                    <select name="day_of_week" id="day_of_week" required>
                        <option value="">-- Pilih Hari --</option>
                        <?php for ($i = 1; $i <= 5; $i++) { echo "<option value='{$i}'>{$days[$i]}</option>"; } ?>
                    </select>
                </div>
                <input type="submit" name="addSchedule" value="Tambahkan Jadwal">
            </form>
             <?php
            if (isset($_SESSION['message'])) {
                echo $_SESSION['message'];
                unset($_SESSION['message']);
            }
            ?>
        </div>

        <h2>Jadwal Piket Mingguan</h2>
        <div class="table-responsive">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <div class="day-column">
                    <h3><?php echo $days[$i]; ?></h3>
                    <?php if (empty($schedules_data[$i])): ?>
                        <p><i>Belum ada jadwal.</i></p>
                    <?php else: ?>
                        <?php foreach ($schedules_data[$i] as $schedule): ?>
                            <div class="schedule-item">
                                <span><?php echo htmlspecialchars($schedule['username']); ?></span>
                                <a href="manage_schedule.php?delete=<?php echo $schedule['id']; ?>" class="delete-link" title="Hapus dari jadwal" onclick="return confirm('Hapus jadwal ini?');">&times;</a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endfor; ?>
        </div>
    </div>

<script>
    $(document).ready(function() {
        $('#user_id_select').select2();
    });
</script>

</body>
</html>
<?php $conn->close(); ?>