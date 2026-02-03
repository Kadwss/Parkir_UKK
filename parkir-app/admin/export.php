<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// Cek login dan level
if (!$auth->isLoggedIn() || !$auth->checkLevel('admin')) {
    $functions->redirect('../login.php');
}

// Database connection
$db = new Database();
$conn = $db->getConnection();

// Get export parameters
$type = $_GET['type'] ?? 'excel';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$export_area = $_GET['area'] ?? 'all';

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
}

// Build query conditions
$conditions = ["DATE(t.waktu_masuk) BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if ($export_area != 'all') {
    $conditions[] = "t.area_id = ?";
    $params[] = $export_area;
}

$whereClause = implode(' AND ', $conditions);

// Get transactions data
$sql = "SELECT 
    t.kode_transaksi,
    k.no_plat,
    k.jenis_kendaraan,
    a.nama_area,
    a.kode_area as kode_area,
    t.waktu_masuk,
    t.waktu_keluar,
    t.durasi_jam,
    t.tarif_jam_pertama,
    t.tarif_jam_berikutnya,
    t.total_biaya,
    u.nama_lengkap as petugas,
    t.status
    FROM transaksi t
    JOIN kendaraan k ON t.kendaraan_id = k.id
    JOIN area_parkir a ON t.area_id = a.id
    JOIN users u ON t.petugas_id = u.id
    WHERE $whereClause
    ORDER BY t.waktu_masuk DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Get summary
$summarySql = "SELECT 
    COUNT(*) as total_transaksi,
    COALESCE(SUM(total_biaya), 0) as total_pendapatan,
    COUNT(CASE WHEN status = 'masuk' THEN 1 END) as aktif
    FROM transaksi
    WHERE $whereClause";
$summaryStmt = $conn->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

if ($type === 'excel') {
    // Export to Excel (CSV)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=laporan_parkir_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // BOM for UTF-8
    fputs($output, "\xEF\xBB\xBF");
    
    // Header
    fputcsv($output, [
        'LAPORAN TRANSAKSI PARKIR',
        'Periode: ' . $start_date . ' s/d ' . $end_date,
        'Tanggal Export: ' . date('d F Y H:i:s')
    ]);
    
    fputcsv($output, []); // Empty row
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, [
        'Total Transaksi',
        'Total Pendapatan',
        'Kendaraan Aktif'
    ]);
    fputcsv($output, [
        $summary['total_transaksi'],
        $summary['total_pendapatan'],
        $summary['aktif']
    ]);
    
    fputcsv($output, []); // Empty row
    
    // Transactions header
    fputcsv($output, [
        'Kode Transaksi',
        'No Plat',
        'Jenis Kendaraan',
        'Area Parkir',
        'Kode Area',
        'Waktu Masuk',
        'Waktu Keluar',
        'Durasi (jam)',
        'Tarif Jam Pertama',
        'Tarif Jam Berikutnya',
        'Total Biaya',
        'Petugas',
        'Status'
    ]);
    
    // Transactions data
    foreach ($transactions as $transaction) {
        fputcsv($output, [
            $transaction['kode_transaksi'],
            $transaction['no_plat'],
            $transaction['jenis_kendaraan'],
            $transaction['nama_area'],
            $transaction['kode_area'],
            $transaction['waktu_masuk'],
            $transaction['waktu_keluar'],
            $transaction['durasi_jam'],
            $transaction['tarif_jam_pertama'],
            $transaction['tarif_jam_berikutnya'],
            $transaction['total_biaya'],
            $transaction['petugas'],
            $transaction['status'] == 'masuk' ? 'Masuk' : 'Keluar'
        ]);
    }
    
    fclose($output);
    exit;
    
} elseif ($type === 'pdf') {
    // Export to PDF (requires TCPDF library)
    // For now, redirect to print page
    header('Location: print.php?start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date) . '&area=' . urlencode($export_area) . '&print=1');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Export Laporan</title>
</head>
<body>
    <h2>Export Laporan</h2>
    <p>Redirecting...</p>
</body>
</html>