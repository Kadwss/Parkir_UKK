<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$auth = new Auth();
$functions = new Functions();

// Cek login
if (!$auth->isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userData = $auth->getUserData();

// Database connection
$db = new Database();
$conn = $db->getConnection();

// Get active transactions count
$sql = "SELECT COUNT(*) as count FROM transaksi WHERE status = 'masuk'";
$stmt = $conn->query($sql);
$activeCount = $stmt->fetch()['count'];

// Get today's transaction count for this petugas
$today = date('Y-m-d');
$sql = "SELECT COUNT(*) as count FROM transaksi 
        WHERE DATE(waktu_masuk) = ? AND petugas_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$today, $userData['id']]);
$todayCount = $stmt->fetch()['count'];

echo json_encode([
    'success' => true,
    'activeCount' => $activeCount,
    'todayCount' => $todayCount,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>