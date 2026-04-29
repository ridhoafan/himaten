<?php $currentPage = basename($_SERVER['SCRIPT_NAME']); ?>
<div class="nav-container">
    <div id="burger-menu" onclick="toggleNav()">
        <span></span>
        <span></span>
        <span></span>
    </div>
    <div class="nav" id="nav-links">
        <a href="index.php" class="<?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Dasbor Harian</a>
        <a href="reports.php" class="<?php echo ($currentPage == 'reports.php') ? 'active' : ''; ?>">Laporan & Rekap</a>
        <a href="manage_users.php" class="<?php echo ($currentPage == 'manage_users.php') ? 'active' : ''; ?>">Kelola Pengguna</a>
        <a href="manage_schedule.php" class="<?php echo ($currentPage == 'manage_schedule.php') ? 'active' : ''; ?>">Kelola Jadwal</a>
        <a href="settings.php" class="<?php echo ($currentPage == 'settings.php') ? 'active' : ''; ?>">Pengaturan</a>
        <a href="logout.php" style="background-color:#c82333;">Logout</a>
    </div>
</div>

<script>
function toggleNav() {
    var navLinks = document.getElementById("nav-links");
    var burgerMenu = document.getElementById("burger-menu");
    navLinks.classList.toggle("active");
    burgerMenu.classList.toggle("active");
}
</script>