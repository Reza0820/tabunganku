<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">
            <a href="dashboard.php">
                <i class="fas fa-piggy-bank"></i>
                <span>Tabungan<span class="highlight">Ku</span></span>
            </a>
        </div>
        
        <ul class="nav-menu">
            <li>
                <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="transaksi.php" class="<?= $current_page == 'transaksi.php' || $current_page == 'tambah_transaksi.php' || $current_page == 'edit_transaksi.php' ? 'active' : '' ?>">
                    <i class="fas fa-exchange-alt"></i> Transaksi
                </a>
            </li>
            <li>
                <a href="setoran.php" class="<?= $current_page == 'setoran.php' ? 'active' : '' ?>">
                    <i class="fas fa-hand-holding-usd"></i> Setoran
                </a>
            </li>
            <li>
                <a href="penarikan.php" class="<?= $current_page == 'penarikan.php' ? 'active' : '' ?>">
                    <i class="fas fa-money-bill-wave"></i> Penarikan
                </a>
            </li>
            <li>
                <a href="target.php" class="<?= $current_page == 'target.php' || $current_page == 'tambah_target.php' || $current_page == 'edit_target.php' || $current_page == 'transfer_target.php' ? 'active' : '' ?>">
                    <i class="fas fa-bullseye"></i> Target
                </a>
            </li>
            <li>
                <a href="kategori.php" class="<?= $current_page == 'kategori.php' ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i> Kategori
                </a>
            </li>
            <li>
                <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
                    <i class="fas fa-user"></i> Profil
                </a>
            </li>
            <li>
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Keluar
                </a>
            </li>
        </ul>
        
        <div class="nav-toggle" id="navToggle">
            <i class="fas fa-bars"></i>
        </div>
    </div>
</nav>