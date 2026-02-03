<?php
// ... (Bagian PHP tetap sama seperti sebelumnya) ...
require_once 'includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = null;
try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi';
    } else {
        $sql = "SELECT id, username, password, nama_lengkap, level FROM users WHERE username = ? AND status = 'aktif'";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['level'] = $user['level'];
            
            $log_sql = "INSERT INTO log_aktifitas (user_id, aktivitas) VALUES (?, 'Login ke sistem')";
            $conn->prepare($log_sql)->execute([$user['id']]);
            
            $redirects = [
                'admin' => 'admin/dashboard.php',
                'petugas' => 'petugas/dashboard.php',
                'owner' => 'owner/dashboard.php'
            ];
            header('Location: ' . ($redirects[$user['level']] ?? 'index.php'));
            exit();
        } else {
            $error = $user ? 'Password salah' : 'Username tidak ditemukan';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Smart Parking</title>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-blue: #0071e3;
            --apple-blue-hover: #0077ed;
            --text-main: #1d1d1f;
            --text-secondary: #86868b;
            --border-color: #d2d2d7;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }
        
        body {
            font-family: "SF Pro Display", "SF Pro Icons", "Helvetica Neue", Helvetica, Arial, sans-serif;
            background-color: var(--apple-bg);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 22px;
            width: 100%;
            max-width: 420px;
            padding: 48px 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .logo h1 {
            font-size: 32px;
            font-weight: 600;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }
        
        .logo p {
            color: var(--text-secondary);
            font-size: 17px;
            margin-bottom: 40px;
        }
        
        .form-group {
            margin-bottom: 18px;
            text-align: left;
        }
        
        .form-control {
            width: 100%;
            height: 52px;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            font-size: 17px;
            background: white;
            transition: all 0.2s ease;
            color: var(--text-main);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--apple-blue);
            box-shadow: 0 0 0 4px rgba(0, 113, 227, 0.1);
        }

        .form-control::placeholder {
            color: #a1a1a6;
        }
        
        .btn {
            display: inline-block;
            width: 100%;
            padding: 14px;
            background: var(--apple-blue);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 10px;
        }
        
        .btn:hover {
            background: var(--apple-blue-hover);
        }

        .btn:active {
            transform: scale(0.98);
        }
        
        .error {
            background: #fff2f2;
            color: #ff3b30;
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            border: 1px solid rgba(255, 59, 48, 0.2);
            text-align: left;
        }
        
        .demo-info {
            margin-top: 40px;
            padding-top: 25px;
            border-top: 1px solid var(--border-color);
            font-size: 14px;
            color: var(--text-secondary);
        }
        
        .demo-info ul {
            list-style: none;
            margin: 10px 0;
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .demo-info li {
            background: #eeeef0;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-container {
                padding: 32px 24px;
                box-shadow: none;
                background: transparent;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>Smart Parking</h1>
            <p>Satu akun untuk semua akses.</p>
        </div>
        
        <?php if ($error): ?>
        <div class="error">
            <strong>Maaf,</strong> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-control" 
                       placeholder="Username"
                       required
                       autofocus>
            </div>
            
            <div class="form-group">
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-control" 
                       placeholder="Password"
                       required>
            </div>
            
            <button type="submit" class="btn">Masuk</button>
        </form>
        
        <div class="demo-info">
            <p>Gunakan akun demo untuk mencoba:</p>
            <ul>
                <li>admin</li>
                <li>petugas1</li>
                <li>owner</li>
            </ul>
        </div>
    </div>
</body>
</html>