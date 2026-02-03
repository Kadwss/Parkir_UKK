
<?php
require_once 'database.php';

class Functions {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    // Fungsi untuk hash password - FIXED
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }
    
    // Fungsi untuk verifikasi password - FIXED
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // Fungsi untuk generate kode transaksi
    public function generateKodeTransaksi() {
        $date = date('Ymd');
        $random = mt_rand(1000, 9999);
        return "TRX-$date-$random";
    }
    
    // Fungsi untuk format currency
    public function formatCurrency($amount) {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
    
    // Fungsi untuk log aktivitas
    public function logActivity($user_id, $aktivitas) {
        $sql = "INSERT INTO log_aktifitas (user_id, aktivitas) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$user_id, $aktivitas]);
    }
    
    // Fungsi untuk sanitasi input
    public function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }
    
    // Fungsi untuk validasi email
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    // Fungsi untuk redirect
    public function redirect($url) {
        header("Location: $url");
        exit();
    }
    
    // Fungsi untuk set flash message
    public function setFlash($type, $message) {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }
    
    // Fungsi untuk get flash message
    public function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}
?>