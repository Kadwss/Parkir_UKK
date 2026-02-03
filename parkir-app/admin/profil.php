<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// Cek login
if (!$auth->isLoggedIn()) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();

// Database connection
$db = new Database();
$conn = $db->getConnection();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $nama_lengkap = $functions->sanitize($_POST['nama_lengkap']);
        $email = $functions->sanitize($_POST['email']);
        
        $sql = "UPDATE users SET nama_lengkap = ?, email = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$nama_lengkap, $email, $userData['id']])) {
            // Update session
            $_SESSION['nama_lengkap'] = $nama_lengkap;
            
            $functions->logActivity($userData['id'], "Mengupdate profil");
            $functions->setFlash('success', 'Profil berhasil diupdate');
        } else {
            $functions->setFlash('error', 'Gagal mengupdate profil');
        }
        
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Get current password hash
        $sql = "SELECT password FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userData['id']]);
        $user = $stmt->fetch();
        
        if (!$user || !$functions->verifyPassword($current_password, $user['password'])) {
            $functions->setFlash('error', 'Password saat ini salah');
        } elseif ($new_password !== $confirm_password) {
            $functions->setFlash('error', 'Password baru tidak cocok');
        } elseif (strlen($new_password) < 6) {
            $functions->setFlash('error', 'Password minimal 6 karakter');
        } else {
            $new_hash = $functions->hashPassword($new_password);
            
            $updateSql = "UPDATE users SET password = ? WHERE id = ?";
            $updateStmt = $conn->prepare($updateSql);
            
            if ($updateStmt->execute([$new_hash, $userData['id']])) {
                $functions->logActivity($userData['id'], "Mengganti password");
                $functions->setFlash('success', 'Password berhasil diubah');
            } else {
                $functions->setFlash('error', 'Gagal mengubah password');
            }
        }
    }
    
    // Redirect to prevent form resubmission
    header('Location: profile.php');
    exit();
}

// Get user details
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$userData['id']]);
$userDetails = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - Smart Parking System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php 
    // Include appropriate header based on user level
    if ($userData['level'] == 'admin') {
        include '../includes/header_admin.php';
    } elseif ($userData['level'] == 'petugas') {
        include '../includes/header_petugas.php';
    } else {
        include '../includes/header_owner.php';
    }
    ?>
    
    <main class="dashboard">
        <div class="container">
            <!-- Flash Message -->
            <?php
            $flash = $functions->getFlash();
            if ($flash):
            ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                    <?php if ($flash['type'] == 'success'): ?>
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    <?php else: ?>
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    <?php endif; ?>
                </svg>
                <span><?php echo htmlspecialchars($flash['message']); ?></span>
            </div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">Profile Settings</h2>
                </div>
                
                <div style="padding: var(--spacing-lg);">
                    <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--spacing-xl);">
                        <!-- Profile Info -->
                        <div>
                            <h3 style="margin-bottom: var(--spacing-lg);">Informasi Profil</h3>
                            
                            <div style="text-align: center; margin-bottom: var(--spacing-xl);">
                                <div class="user-avatar" style="width: 100px; height: 100px; font-size: 36px; margin: 0 auto 15px;">
                                    <?php echo strtoupper(substr($userDetails['nama_lengkap'], 0, 1)); ?>
                                </div>
                                <h3><?php echo htmlspecialchars($userDetails['nama_lengkap']); ?></h3>
                                <p style="color: var(--gray-6);">
                                    @<?php echo htmlspecialchars($userDetails['username']); ?>
                                </p>
                                <span style="
                                    padding: 6px 16px;
                                    border-radius: 20px;
                                    font-size: 14px;
                                    font-weight: 600;
                                    background-color: <?php 
                                        echo $userDetails['level'] == 'admin' ? 'var(--primary-color)' : 
                                               ($userDetails['level'] == 'petugas' ? 'var(--success-color)' : 'var(--warning-color)');
                                    ?>;
                                    color: white;
                                ">
                                    <?php echo ucfirst($userDetails['level']); ?>
                                </span>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>Username</label>
                                    <div><?php echo htmlspecialchars($userDetails['username']); ?></div>
                                </div>
                                <div class="info-item">
                                    <label>Status</label>
                                    <div>
                                        <span style="
                                            padding: 4px 12px;
                                            border-radius: 20px;
                                            font-size: 12px;
                                            font-weight: 600;
                                            background-color: <?php echo $userDetails['status'] == 'aktif' ? 'var(--success-color)' : 'var(--danger-color)'; ?>;
                                            color: white;
                                        ">
                                            <?php echo ucfirst($userDetails['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <label>Bergabung</label>
                                    <div><?php echo date('d F Y', strtotime($userDetails['created_at'])); ?></div>
                                </div>
                                <?php if ($userDetails['email']): ?>
                                <div class="info-item">
                                    <label>Email</label>
                                    <div><?php echo htmlspecialchars($userDetails['email']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Update Profile Form -->
                        <div>
                            <h3 style="margin-bottom: var(--spacing-lg);">Edit Profil</h3>
                            
                            <form method="POST" action="" class="mb-4">
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div class="form-group">
                                    <label class="form-label" for="nama_lengkap">Nama Lengkap *</label>
                                    <input type="text" id="nama_lengkap" name="nama_lengkap" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($userDetails['nama_lengkap']); ?>"
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="email">Email</label>
                                    <input type="email" id="email" name="email" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($userDetails['email'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        Update Profil
                                    </button>
                                </div>
                            </form>
                            
                            <h3 style="margin-bottom: var(--spacing-lg); margin-top: var(--spacing-xl);">Ganti Password</h3>
                            
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="change_password">
                                
                                <div class="form-group">
                                    <label class="form-label" for="current_password">Password Saat Ini *</label>
                                    <input type="password" id="current_password" name="current_password" 
                                           class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="new_password">Password Baru *</label>
                                    <input type="password" id="new_password" name="new_password" 
                                           class="form-control" required minlength="6">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="confirm_password">Konfirmasi Password Baru *</label>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           class="form-control" required minlength="6">
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        Ganti Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Security Info -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Informasi Keamanan</h3>
                </div>
                <div style="padding: var(--spacing-lg);">
                    <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-md);">
                        <div class="security-item">
                            <svg width="24" height="24" viewBox="0 0 20 20" fill="currentColor" style="color: var(--success-color);">
                                <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <h4>Akun Aktif</h4>
                                <p>Status akun Anda aktif dan dapat digunakan</p>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <svg width="24" height="24" viewBox="0 0 20 20" fill="currentColor" style="color: var(--primary-color);">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <h4>Password Terenkripsi</h4>
                                <p>Password Anda disimpan dengan enkripsi yang aman</p>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <svg width="24" height="24" viewBox="0 0 20 20" fill="currentColor" style="color: var(--warning-color);">
                                <path fill-rule="evenodd" d="M18 8a6 6 0 01-7.743 5.743L10 14l-1 1-1 1H6v2H2v-4l4.257-4.257A6 6 0 1118 8zm-6-4a1 1 0 100 2 2 2 0 012 2 1 1 0 102 0 4 4 0 00-4-4z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <h4>Last Login</h4>
                                <p>
                                    <?php
                                    $sql = "SELECT waktu FROM log_aktifitas 
                                            WHERE user_id = ? AND aktivitas LIKE 'Login%' 
                                            ORDER BY waktu DESC LIMIT 1";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->execute([$userData['id']]);
                                    $lastLogin = $stmt->fetch();
                                    
                                    if ($lastLogin) {
                                        echo date('d F Y H:i', strtotime($lastLogin['waktu']));
                                    } else {
                                        echo 'Belum ada data';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <style>
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: var(--spacing-md);
    }
    
    .info-item {
        padding: var(--spacing-md);
        background: var(--gray-1);
        border-radius: var(--radius-md);
    }
    
    .info-item label {
        display: block;
        font-size: var(--font-size-sm);
        color: var(--gray-6);
        margin-bottom: 4px;
    }
    
    .info-item div {
        font-weight: 600;
        color: var(--gray-10);
    }
    
    .security-item {
        display: flex;
        gap: var(--spacing-md);
        padding: var(--spacing-md);
        background: var(--gray-1);
        border-radius: var(--radius-md);
        align-items: center;
    }
    
    .security-item h4 {
        margin: 0 0 4px 0;
        font-size: var(--font-size-base);
    }
    
    .security-item p {
        margin: 0;
        font-size: var(--font-size-sm);
        color: var(--gray-6);
    }
    </style>
    
    <script src="../js/script.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Password confirmation validation
        const passwordForm = document.querySelector('form[action*="change_password"]');
        if (passwordForm) {
            passwordForm.addEventListener('submit', function(e) {
                const newPass = document.getElementById('new_password').value;
                const confirmPass = document.getElementById('confirm_password').value;
                
                if (newPass !== confirmPass) {
                    e.preventDefault();
                    alert('Password baru tidak cocok!');
                    return false;
                }
                
                if (newPass.length < 6) {
                    e.preventDefault();
                    alert('Password minimal 6 karakter!');
                    return false;
                }
                
                return confirm('Yakin ingin mengganti password?');
            });
        }
        
        // Real-time password strength check
        const newPassInput = document.getElementById('new_password');
        if (newPassInput) {
            newPassInput.addEventListener('input', function() {
                const pass = this.value;
                const strength = checkPasswordStrength(pass);
                
                // Update UI based on strength
                const strengthIndicator = document.getElementById('password-strength') || createStrengthIndicator();
                strengthIndicator.textContent = 'Kekuatan password: ' + strength.text;
                strengthIndicator.style.color = strength.color;
            });
        }
    });
    
    function createStrengthIndicator() {
        const indicator = document.createElement('div');
        indicator.id = 'password-strength';
        indicator.style.fontSize = 'var(--font-size-sm)';
        indicator.style.marginTop = '4px';
        
        const input = document.getElementById('new_password');
        input.parentNode.appendChild(indicator);
        
        return indicator;
    }
    
    function checkPasswordStrength(password) {
        let score = 0;
        
        if (password.length >= 8) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;
        
        switch (score) {
            case 0:
            case 1:
            case 2:
                return { text: 'Lemah', color: 'var(--danger-color)' };
            case 3:
                return { text: 'Cukup', color: 'var(--warning-color)' };
            case 4:
                return { text: 'Baik', color: 'var(--success-color)' };
            case 5:
                return { text: 'Sangat Baik', color: 'var(--primary-color)' };
            default:
                return { text: 'Lemah', color: 'var(--danger-color)' };
        }
    }
    </script>
</body>
</html>