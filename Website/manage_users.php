<?php include 'auth_check.php'; ?>
<?php
include 'db_config.php';
$message = "";

// Logika untuk menghapus pengguna
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $userIdToDelete = $_GET['delete'];
    $sql = "DELETE FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $userIdToDelete);
        if ($stmt->execute()) {
            $_SESSION['message'] = "<p style='color:#28a745;'>Pengguna berhasil dihapus!</p>";
        } else {
            $_SESSION['message'] = "<p style='color:#ff5252;'>Error: Gagal menghapus pengguna.</p>";
        }
        $stmt->close();
    }
    header("Location: manage_users.php");
    exit();
}

// Logika untuk menambah pengguna baru dengan pola Post-Redirect-Get
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addUser'])) {
    if (!empty($_POST['username'])) {
        $username = $_POST['username'];
        $sql = "INSERT INTO users (username) VALUES (?)";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $username);
            if ($stmt->execute()) {
                $_SESSION['message'] = "<p style='color:#28a745;'>Pengguna '" . htmlspecialchars($username) . "' berhasil ditambahkan!</p>";
            } else {
                $_SESSION['message'] = "<p style='color:#ff5252;'>Error: Gagal menambahkan pengguna.</p>";
            }
            $stmt->close();
        }
    } else {
        $_SESSION['message'] = "<p style='color:#ff5252;'>Error: Nama pengguna tidak boleh kosong.</p>";
    }
    header("Location: manage_users.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna</title>
    <!-- SATU-SATUNYA SUMBER GAYA VISUAL ADALAH FILE INI -->
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>Kelola Pengguna</h1>
        <?php include 'nav.php'; ?>
    </div>
    
    <div class="container">
        <div class="form-container">
            <h2>Tambah Pengguna Baru</h2>
            <form action="manage_users.php" method="POST">
                <div class="form-group">
                    <label for="username">Nama Pengguna:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <input type="submit" name="addUser" value="Tambah Pengguna">
            </form>
            <?php
            if (isset($_SESSION['message'])) {
                echo $_SESSION['message'];
                unset($_SESSION['message']); // Hapus pesan setelah ditampilkan
            }
            ?>
        </div>

        <h2>Pengguna Terdaftar</h2>
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Pengguna</th>
                    <th>UID RFID</th>
                    <th>ID Sidik Jari</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT id, username, rfid_uid, fingerprint_id FROM users ORDER BY username";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $deleteUrl = "manage_users.php?delete=" . $row['id'];
                        echo "<tr>";
                        echo "<td>" . $row["id"] . "</td>";
                        echo "<td><a href='user_profile.php?id=" . $row["id"] . "'>" . htmlspecialchars($row["username"]) . "</a></td>";
                        echo "<td>" . htmlspecialchars($row["rfid_uid"] ?? 'Belum ada') . "</td>";
                        echo "<td>" . htmlspecialchars($row["fingerprint_id"] ?? 'Belum ada') . "</td>";
                        echo "<td>
                                <button class='action-btn rfid-btn' onclick='startProcess(\"scan_rfid\", " . $row['id'] . ")'>Daftarkan RFID</button>
                                <button class='action-btn finger-btn' onclick='startProcess(\"enroll_fingerprint\", " . $row['id'] . ")'>Daftarkan Jari</button>
                                <a href='" . $deleteUrl . "' class='delete-link' onclick='return confirm(\"Apakah Anda yakin ingin menghapus pengguna ini?\");'>Hapus</a>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5'>Belum ada pengguna terdaftar</td></tr>";
                }
                $conn->close();
                ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Pop-up Interaktif -->
    <div id="instructionModal" class="modal">
      <div class="modal-content">
        <h2 id="modalTitle">...</h2>
        <div id="modalSpinner" class="spinner"></div>
        <p id="modalText">...</p>
        <button id="cancelBtn" onclick="cancelProcess()" class="btn">Batalkan</button>
      </div>
    </div>

<script>
    const modal = document.getElementById('instructionModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalText = document.getElementById('modalText');
    const modalSpinner = document.getElementById('modalSpinner');
    const cancelBtn = document.getElementById('cancelBtn');
    let statusInterval;

    async function startProcess(command, userId) {
        modalTitle.innerText = 'Mengirim Perintah ke Alat...';
        modalText.innerText = 'Mohon tunggu.';
        modalSpinner.style.display = 'block';
        cancelBtn.innerText = 'Batalkan';
        cancelBtn.style.display = 'inline-block';
        modal.style.display = 'block';

        const formData = new FormData();
        formData.append('action', 'set_command');
        formData.append('command', command);
        formData.append('user_id', userId);

        try {
            const response = await fetch('device_api.php', { method: 'POST', body: formData });
            const result = await response.json();

            if (result.status === 'success') {
                modalTitle.innerText = 'Menunggu Alat...';
                modalText.innerText = 'Silakan ikuti instruksi pada layar alat absensi.';
                statusInterval = setInterval(checkStatus, 2000);
            } else {
                showModalError('Gagal mengirim perintah: ' + result.message);
            }
        } catch (error) {
            showModalError('Terjadi kesalahan jaringan.');
        }
    }

    async function checkStatus() {
        try {
            const response = await fetch('device_api.php?action=check_status');
            const result = await response.json();

            if (result.status === 'completed') {
                clearInterval(statusInterval);
                modalSpinner.style.display = 'none';
                modalTitle.innerText = 'Berhasil!';
                modalText.innerText = 'Proses pendaftaran telah selesai.';
                cancelBtn.style.display = 'none';
                setTimeout(() => { window.location.reload(); }, 2000);
            } else if (result.status === 'error') {
                clearInterval(statusInterval);
                showModalError(result.message);
            }
        } catch (error) {
            console.error('Error checking status:', error);
        }
    }

    function showModalError(message) {
        modalSpinner.style.display = 'none';
        modalTitle.innerText = 'Gagal!';
        modalText.innerHTML = `<span style="color:#ff5252;">${message || 'Terjadi kesalahan yang tidak diketahui.'}</span>`;
        cancelBtn.innerText = 'Tutup';
    }

    async function cancelProcess() {
        clearInterval(statusInterval);
        modal.style.display = 'none';
        
        const formData = new FormData();
        formData.append('action', 'set_command');
        formData.append('command', 'cancel');
        await fetch('device_api.php', { method: 'POST', body: formData });
    }
</script>

</body>
</html>