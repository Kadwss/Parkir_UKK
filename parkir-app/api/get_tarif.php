<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$functions = new Functions();
$db = new Database();
$conn = $db->getConnection();

// Get specific jenis or all
$jenis = $_GET['jenis'] ?? '';

if ($jenis) {
    $sql = "SELECT * FROM tarif_parkir WHERE jenis_kendaraan = ? AND status = 'aktif' LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$jenis]);
    $tarif = $stmt->fetch();
    
    if ($tarif) {
        echo json_encode([
            'success' => true,
            'tarif' => $tarif
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Tarif tidak ditemukan'
        ]);
    }
} else {
    // Get all active tariffs
    $sql = "SELECT * FROM tarif_parkir WHERE status = 'aktif'";
    $stmt = $conn->query($sql);
    $tarifs = $stmt->fetchAll();
    
    // Format as associative array by jenis
    $result = [];
    foreach ($tarifs as $tarif) {
        $result[$tarif['jenis_kendaraan']] = [
            'jam_pertama' => (float)$tarif['jam_pertama'],
            'per_jam_berikutnya' => (float)$tarif['per_jam_berikutnya'],
            'per_hari' => (float)$tarif['per_hari']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'tarifs' => $result
    ]);
}
?>