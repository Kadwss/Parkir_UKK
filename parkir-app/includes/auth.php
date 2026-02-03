<?php
require_once 'functions.php';

class Auth {
    private $db;
    private $functions;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->functions = new Functions();
    }
    
    // Fungsi login
    public function login($username, $password) {
        // Sanitasi input
        $username = $this->functions->sanitize($username);
        
        // Query untuk mendapatkan user
        $sql = "SELECT * FROM users WHERE username = ? AND status = 'aktif'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        // Verifikasi password
        if ($user && $this->functions->verifyPassword($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['level'] = $user['level'];
            
            // Log aktivitas
            $this->functions->logActivity($user['id'], 'Login ke sistem');
            
            return [
                'success' => true,
                'level' => $user['level']
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Username atau password salah'
        ];
    }
    
    // Fungsi logout
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->functions->logActivity($_SESSION['user_id'], 'Logout dari sistem');
        }
        
        // Hapus semua session
        session_unset();
        session_destroy();
        
        return true;
    }
    
    // Fungsi check login
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Fungsi check level
    public function checkLevel($requiredLevel) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $userLevel = $_SESSION['level'];
        $levels = ['owner' => 3, 'admin' => 2, 'petugas' => 1];
        
        return $levels[$userLevel] >= $levels[$requiredLevel];
    }
    
    // Fungsi get user data
    public function getUserData() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'nama_lengkap' => $_SESSION['nama_lengkap'],
            'level' => $_SESSION['level']
        ];
    }
}
?>