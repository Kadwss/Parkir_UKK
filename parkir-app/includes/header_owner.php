<?php
require_once 'auth.php';
require_once 'functions.php';

$auth = new Auth();
$functions = new Functions();

// Sistem tetap: Proteksi login untuk level owner
if (!$auth->isLoggedIn() || !$auth->checkLevel('owner')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root {
            --apple-bg: rgba(255, 255, 255, 0.8);
            --apple-text: #1d1d1f;
            --apple-blue: #0071e3;
            --apple-gray: #86868b;
            --radius: 12px;
        }

        .main-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: var(--apple-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0,0,0,0.1);
            padding: 0 20px;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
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
        .nav-menu {
            display: flex;
            gap: 30px;
        }

        .nav-item {
            text-decoration: none;
            color: var(--apple-text);
            font-size: 14px;
            font-weight: 400;
            transition: color 0.2s;
            opacity: 0.8;
        }

        .nav-item:hover, .nav-item.active {
            opacity: 1;
            color: var(--apple-blue);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }

        .user-info {
            text-align: right;
            line-height: 1.2;
        }

        .user-name {
            display: block;
            font-size: 13px;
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
            font-size: 14px;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .dropdown-link:hover { background: #f5f5f7; }
        .dropdown-link.logout { color: #ff3b30; }

        @keyframes appleSlide {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
<header class="main-header">
    <div class="nav-container">
        <a href="dashboard.php" class="brand">
            <span class="brand-text">Smart<strong>Parking</strong></span>
        </a>
        
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
            <a href="laporan.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : ''; ?>">Laporan</a>
            <a href="analytics.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active' : ''; ?>">Analytics</a>
        </nav>
        
        <div class="user-profile">
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($userData['nama_lengkap']); ?></span>
                <span class="user-role">Owner</span>
            </div>
            <div class="avatar-dropdown">
                <div class="avatar" id="avatarTrigger">
                    <?php echo strtoupper(substr($userData['nama_lengkap'], 0, 1)); ?>
                </div>
                <div class="dropdown-card" id="userMenu">
                    <a href="profile.php" class="dropdown-link">Profil Saya</a>
                    <div style="height: 1px; background: #eee; margin: 4px 0;"></div>
                    <a href="../logout.php" class="dropdown-link logout">Keluar</a>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const avatarTrigger = document.getElementById('avatarTrigger');
    const userMenu = document.getElementById('userMenu');

    if (avatarTrigger && userMenu) {
        avatarTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenu.classList.toggle('show');
        });

        document.addEventListener('click', function() {
            userMenu.classList.remove('show');
        });
    }
});
</script>
</body>
</html>