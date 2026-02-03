<?php
require_once 'auth.php';
require_once 'functions.php';

$auth = new Auth();
$functions = new Functions();

// Sistem tetap: Proteksi login untuk level admin
if (!$auth->isLoggedIn() || !$auth->checkLevel('admin')) {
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
            <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">Users</a>
            <a href="tarif.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'tarif.php' ? 'active' : ''; ?>">Tarif</a>
            <a href="area.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'area.php' ? 'active' : ''; ?>">Area</a>
            <a href="laporan.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : ''; ?>">Laporan</a>
            
        </nav>
        
        <div class="user-profile">
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($userData['nama_lengkap']); ?></span>
                <span class="user-role">System Administrator</span>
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
    --apple-blue: #0071e3;
    --apple-text: #1d1d1f;
    --apple-gray: #86868b;
}

.main-header {
    position: sticky;
    top: 0;
    z-index: 1000;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: saturate(180%) blur(20px);
    -webkit-backdrop-filter: saturate(180%) blur(20px);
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
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
}

.brand {
    text-decoration: none;
    color: var(--apple-text);
}

.brand-text {
    font-size: 1.3rem;
    font-weight: 500;
    letter-spacing: -0.8px;
}

.brand-text strong {
    font-weight: 700;
    color: var(--apple-blue);
}

.nav-menu { display: flex; gap: 24px; }

.nav-item {
    text-decoration: none;
    color: var(--apple-gray);
    font-size: 14px;
    font-weight: 500;
    transition: color 0.3s ease;
}

.nav-item:hover, .nav-item.active { color: var(--apple-blue); }

.user-profile { display: flex; align-items: center; gap: 14px; }

.user-info { text-align: right; line-height: 1.2; }

.user-name { display: block; font-size: 14px; font-weight: 600; color: var(--apple-text); }

.user-role { font-size: 11px; color: var(--apple-gray); font-weight: 500; }

.avatar {
    width: 38px;
    height: 38px;
    background: linear-gradient(135deg, #424245, #1d1d1f);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.avatar:hover { transform: scale(1.05); }

.avatar-dropdown { position: relative; }

.dropdown-card {
    position: absolute;
    top: 50px;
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

.divider { height: 1px; background: #efeff4; margin: 6px 0; }

.logout { color: #ff3b30; }

@keyframes appleSlide {
    from { opacity: 0; transform: translateY(8px); }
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