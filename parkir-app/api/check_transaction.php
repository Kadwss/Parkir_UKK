<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$functions = new Functions();
$db = new Database();
$conn = $db->getConnection();

$kode = $_GET['kode'] ?? '';

if (empty($kode)) {
    echo json_encode([
        'success' => false,
        'message' => 'Kode transaksi tidak boleh kosong'
    ]);
    exit;
}

// PERBAIKAN: Query yang lebih baik untuk mendapatkan tarif
$sql = "SELECT 
            t.*,
            k.no_plat,
            k.jenis_kendaraan,
            a.nama_area,
            tp.jam_pertama,
            tp.per_jam_berikutnya,
            tp.per_hari,
            TIMESTAMPDIFF(HOUR, t.waktu_masuk, NOW()) as durasi_jam_raw,
            TIMESTAMPDIFF(DAY, t.waktu_masuk, NOW()) as durasi_hari_raw
        FROM transaksi t
        JOIN kendaraan k ON t.kendaraan_id = k.id
        JOIN area_parkir a ON t.area_id = a.id
        LEFT JOIN tarif_parkir tp ON tp.jenis_kendaraan = k.jenis_kendaraan 
                                  AND tp.status = 'aktif'
        WHERE t.kode_transaksi = ? AND t.status = 'masuk'";
$stmt = $conn->prepare($sql);
$stmt->execute([$kode]);
$transaction = $stmt->fetch();

if (!$transaction) {
    echo json_encode([
        'success' => false,
        'message' => 'Transaksi tidak ditemukan atau sudah keluar'
    ]);
    exit;
}

// Hitung durasi dengan pembulatan ke atas
$durasi_jam = $transaction['durasi_jam_raw'];
if ($transaction['durasi_hari_raw'] > 0) {
    $durasi_jam = $transaction['durasi_hari_raw'] * 24 + $transaction['durasi_jam_raw'];
}

// Pembulatan ke atas untuk perhitungan biaya
$durasi_jam_rounded = ceil($durasi_jam);
if ($durasi_jam_rounded == 0) {
    $durasi_jam_rounded = 1; // Minimal 1 jam untuk perhitungan
}

// Jika tidak ada tarif spesifik, ambil dari database atau gunakan default
if (!$transaction['jam_pertama']) {
    $tarifSql = "SELECT jam_pertama, per_jam_berikutnya, per_hari 
                 FROM tarif_parkir 
                 WHERE jenis_kendaraan = ? AND status = 'aktif' 
                 LIMIT 1";
    $tarifStmt = $conn->prepare($tarifSql);
    $tarifStmt->execute([$transaction['jenis_kendaraan']]);
    $tarif = $tarifStmt->fetch();
    
    if ($tarif) {
        $transaction['jam_pertama'] = $tarif['jam_pertama'];
        $transaction['per_jam_berikutnya'] = $tarif['per_jam_berikutnya'];
        $transaction['per_hari'] = $tarif['per_hari'];
    }
}

// Hitung estimasi biaya
$estimated_cost = 0;
$durasi_hari = floor($durasi_jam_rounded / 24);
$sisa_jam = $durasi_jam_rounded % 24;

// Default tarif jika masih tidak ada
if (!$transaction['jam_pertama']) {
    switch ($transaction['jenis_kendaraan']) {
        case 'Mobil':
            $transaction['jam_pertama'] = 5000;
            $transaction['per_jam_berikutnya'] = 3000;
            $transaction['per_hari'] = 50000;
            break;
        case 'Motor':
            $transaction['jam_pertama'] = 3000;
            $transaction['per_jam_berikutnya'] = 1500;
            $transaction['per_hari'] = 25000;
            break;
        default:
            $transaction['jam_pertama'] = 1000;
            $transaction['per_jam_berikutnya'] = 500;
            $transaction['per_hari'] = 10000;
    }
}

// Perhitungan biaya
if ($durasi_hari > 0) {
    $estimated_cost = $durasi_hari * $transaction['per_hari'];
}

if ($sisa_jam > 0) {
    if ($sisa_jam == 1) {
        $estimated_cost += $transaction['jam_pertama'];
    } else {
        $estimated_cost += $transaction['jam_pertama'] + 
                         ($transaction['per_jam_berikutnya'] * ($sisa_jam - 1));
    }
}

// Format durasi untuk display
$durasi_text = '';
if ($durasi_hari > 0) {
    $durasi_text .= $durasi_hari . ' hari ';
}
if ($sisa_jam > 0) {
    $durasi_text .= $sisa_jam . ' jam';
}
if ($durasi_jam_rounded == 1) {
    $durasi_text = 'Kurang dari 1 jam';
}

echo json_encode([
    'success' => true,
    'transaction' => [
        'no_plat' => $transaction['no_plat'],
        'jenis_kendaraan' => $transaction['jenis_kendaraan'],
        'nama_area' => $transaction['nama_area'],
        'waktu_masuk' => date('d/m/Y H:i', strtotime($transaction['waktu_masuk'])),
        'durasi' => $durasi_text,
        'biaya' => 'Rp ' . number_format($estimated_cost),
        'durasi_jam' => $durasi_jam_rounded
    ],
    'tarif' => [
        'jam_pertama' => $transaction['jam_pertama'],
        'per_jam_berikutnya' => $transaction['per_jam_berikutnya'],
        'per_hari' => $transaction['per_hari']
    ]
]);
?>