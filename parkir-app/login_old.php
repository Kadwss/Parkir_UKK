<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();
$functions = new Functions();

// Redirect jika sudah login
if ($auth->isLoggedIn()) {
    $userData = $auth->getUserData();
    switch ($userData['level']) {
        case 'admin':
            $functions->redirect('admin/dashboard.php');
            break;
        case 'petugas':
            $functions->redirect('petugas/dashboard.php');
            break;
        case 'owner':
            $functions->redirect('owner/dashboard.php');
            break;
    }
}

// Proses login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        switch ($result['level']) {
            case 'admin':
                $functions->redirect('admin/dashboard.php');
                break;
            case 'petugas':
                $functions->redirect('petugas/dashboard.php');
                break;
            case 'owner':
                $functions->redirect('owner/dashboard.php');
                break;
        }
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Parking System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Smart Parking System</h1>
                <p>Masuk ke akun Anda</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control" 
                           placeholder="Masukkan username" 
                           required
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           placeholder="Masukkan password" 
                           required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-full">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor" style="margin-right: 8px;">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                        </svg>
                        Masuk
                    </button>
                </div>
                
                <div class="text-center mt-3">
                    <p class="text-muted">
                        <strong>Demo Account:</strong><br>
                        Admin: admin / admin123<br>
                        Petugas: petugas1 / petugas123<br>
                        Owner: owner / owner123
                    </p>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>