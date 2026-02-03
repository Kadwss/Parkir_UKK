<?php
require_once 'auth.php';
require_once 'functions.php';

$auth = new Auth();
$functions = new Functions();

if (!$auth->isLoggedIn() || !$auth->checkLevel('petugas')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
?>
<header class="main-header">
    <div class="container nav-container">
        <a href="dashboard.php" class="brand">
            <span class="brand-text">Smart<strong>Parking</strong></span>
        </a>
        
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
            <a href="transaksi.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'transaksi.php' ? 'active' : ''; ?>">Transaksi</a>
            <a href="cetak-struk.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'cetak-struk.php' ? 'active' : ''; ?>">Cetak Struk</a>
        </nav>
        
        <div class="user-profile">
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($userData['nama_lengkap']); ?></span>
                <span class="user-role">Petugas Lapangan</span>
            </div>
            <div class="avatar-dropdown">
                <div class="avatar" id="avatarTrigger">
                    <?php echo strtoupper(substr($userData['nama_lengkap'], 0, 1)); ?>
                </div>
                <div class="dropdown-card" id="userMenu">
                    <a href="profile.php" class="dropdown-link">Pengaturan Profil</a>
                    <div class="divider"></div>
                    <a href="../logout.php" class="dropdown-link logout">Keluar Sesi</a>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
:root {
    --apple-bg: #f5f5f7;
    --apple-card: rgba(255, 255, 255, 0.8);
    --apple-text: #1d1d1f;
    --apple-blue: #0071e3;
    --apple-gray: #86868b;
}

.main-header {
    position: sticky;
    top: 0;
    z-index: 1000;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: saturate(180%) blur(20px);
    border-bottom: 1px solid rgba(0,0,0,0.1);
    height: 64px;
    display: flex;
    align-items: center;
}

.nav-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
}

.brand {
    text-decoration: none;
    color: var(--apple-text);
    /* Menghilangkan padding kiri yang sebelumnya digunakan untuk icon */
    padding: 4px 0; 
}

.brand-text {
    font-size: 1.3rem;
    font-weight: 500;
    letter-spacing: -0.8px;
    transition: opacity 0.2s ease;
}

.brand:hover .brand-text {
    opacity: 0.8;
}

.brand-text strong {
    font-weight: 700;
    color: var(--apple-blue);
}

.nav-menu {
    display: flex;
    gap: 24px;
}

.nav-item {
    text-decoration: none;
    color: var(--apple-gray);
    font-size: 14px;
    font-weight: 500;
    transition: color 0.3s ease;
}

.nav-item:hover, .nav-item.active {
    color: var(--apple-blue);
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-info {
    text-align: right;
    line-height: 1.2;
}

.user-name {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: var(--apple-text);
}

.user-role {
    font-size: 11px;
    color: var(--apple-gray);
}

.avatar {
    width: 36px;
    height: 36px;
    background: var(--apple-text);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s;
}

.avatar:hover { transform: scale(1.05); }

.avatar-dropdown { position: relative; }

.dropdown-card {
    position: absolute;
    top: 48px;
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    min-width: 180px;
    padding: 8px;
    display: none;
    border: 1px solid rgba(0,0,0,0.05);
}

.dropdown-card.show { display: block; animation: appleSlide 0.3s ease; }

.dropdown-link {
    display: block;
    padding: 10px 12px;
    text-decoration: none;
    color: var(--apple-text);
    font-size: 13px;
    border-radius: 8px;
}

.dropdown-link:hover { background: #f5f5f7; }
.logout { color: #ff3b30; }

.divider {
    height: 1px;
    background: #f5f5f7;
    margin: 4px 8px;
}

@keyframes appleSlide {
    from { opacity: 0; transform: translateY(5px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<script>
document.getElementById('avatarTrigger').addEventListener('click', function(e) {
    e.stopPropagation();
    document.getElementById('userMenu').classList.toggle('show');
});
document.addEventListener('click', () => document.getElementById('userMenu').classList.remove('show'));
</script>