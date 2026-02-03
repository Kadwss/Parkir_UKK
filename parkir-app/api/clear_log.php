<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$auth = new Auth();
$functions = new Functions();

// Only admin can clear logs
if (!$auth->isLoggedIn() || !$auth->checkLevel('admin')) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

// Database connection
$db = new Database();
$conn = $db->getConnection();

try {
    // Delete logs older than 30 days
    $sql = "DELETE FROM log_aktifitas WHERE waktu < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    $deletedCount = $stmt->rowCount();
    
    // Log this activity
    $userData = $auth->getUserData();
    $functions->logActivity($userData['id'], "Menghapus log aktifitas lama ($deletedCount records)");
    
    echo json_encode([
        'success' => true,
        'message' => "Berhasil menghapus $deletedCount log",
        'count' => $deletedCount
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>