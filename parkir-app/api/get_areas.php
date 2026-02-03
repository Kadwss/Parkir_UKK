<?php
// File: api/get_areas.php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$functions = new Functions();
$db = new Database();
$conn = $db->getConnection();

// Get available areas
$sql = "SELECT id, kode_area, nama_area, kapasitas, tersedia 
        FROM area_parkir 
        WHERE status = 'aktif' AND tersedia > 0 
        ORDER BY nama_area";
$stmt = $conn->query($sql);
$areas = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'areas' => $areas
]);
?>