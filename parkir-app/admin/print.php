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

// Get parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$area = $_GET['area'] ?? 'all';
$print = $_GET['print'] ?? false;

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
}

// Build query conditions
$conditions = ["DATE(t.waktu_masuk) BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if ($area != 'all') {
    $conditions[] = "t.area_id = ?";
    $params[] = $area;
}

$whereClause = implode(' AND ', $conditions);

// Get transactions data
$sql = "SELECT 
    t.*,
    k.no_plat,
    k.jenis_kendaraan,
    a.nama_area,
    a.kode_area,
    u.nama_lengkap as petugas_nama
    FROM transaksi t
    JOIN kendaraan k ON t.kendaraan_id = k.id
    JOIN area_parkir a ON t.area_id = a.id
    JOIN users u ON t.petugas_id = u.id
    WHERE $whereClause
    ORDER BY t.waktu_masuk DESC
    LIMIT 100";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Get summary
$summarySql = "SELECT 
    COUNT(*) as total_transaksi,
    COALESCE(SUM(total_biaya), 0) as total_pendapatan,
    COUNT(CASE WHEN status = 'masuk' THEN 1 END) as aktif,
    COUNT(CASE WHEN status = 'keluar' THEN 1 END) as selesai
    FROM transaksi
    WHERE $whereClause";
$summaryStmt = $conn->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

// Get area name if filtered
$area_name = 'Semua Area';
if ($area != 'all') {
    $areaSql = "SELECT nama_area FROM area_parkir WHERE id = ?";
    $areaStmt = $conn->prepare($areaSql);
    $areaStmt->execute([$area]);
    $areaData = $areaStmt->fetch();
    if ($areaData) {
        $area_name = $areaData['nama_area'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Laporan - Smart Parking System</title>
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .print-container, .print-container * {
                visibility: visible;
            }
            .print-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
        
        .print-container {
            font-family: Arial, sans-serif;
            max-width: 210mm;
            margin: 0 auto;
            padding: 20px;
            background: white;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 20px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        
        .header h2 {
            margin: 10px 0;
            font-size: 18px;
            color: #666;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .info-item {
            padding: 10px;
            background: #f5f5f5;
            border-radius: 5px;
        }
        
        .info-item label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 12px;
            color: #666;
        }
        
        .info-item div {
            font-size: 14px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .summary-card h3 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        
        .summary-card p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: #666;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        th {
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 12px;
        }
        
        td {
            border: 1px solid #ddd;
            padding: 8px;
            font-size: 12px;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 11px;
            color: #666;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .status-masuk {
            background: #4CAF50;
            color: white;
        }
        
        .status-keluar {
            background: #9E9E9E;
            color: white;
        }
    </style>
</head>
<body>
    <div class="no-print" style="padding: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #007aff; color: white; border: none; border-radius: 5px; cursor: pointer;">
            🖨️ Cetak Laporan
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #ff3b30; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            ❌ Tutup
        </button>
    </div>
    
    <div class="print-container">
        <!-- Header -->
        <div class="header">
            <h1>SMART PARKING SYSTEM</h1>
            <h2>LAPORAN TRANSAKSI PARKIR</h2>
            <p>Jl. Contoh No. 123, Jakarta | Telp: (021) 123-4567</p>
        </div>
        
        <!-- Info -->
        <div class="info-grid">
            <div class="info-item">
                <label>Periode Laporan</label>
                <div><?php echo date('d F Y', strtotime($start_date)); ?> - <?php echo date('d F Y', strtotime($end_date)); ?></div>
            </div>
            <div class="info-item">
                <label>Area Parkir</label>
                <div><?php echo $area_name; ?></div>
            </div>
            <div class="info-item">
                <label>Tanggal Cetak</label>
                <div><?php echo date('d F Y H:i:s'); ?></div>
            </div>
            <div class="info-item">
                <label>User</label>
                <div><?php echo $_SESSION['nama_lengkap'] ?? 'Administrator'; ?></div>
            </div>
        </div>
        
        <!-- Summary -->
        <div class="summary-grid">
            <div class="summary-card">
                <h3><?php echo number_format($summary['total_transaksi']); ?></h3>
                <p>Total Transaksi</p>
            </div>
            <div class="summary-card">
                <h3>Rp <?php echo number_format($summary['total_pendapatan']); ?></h3>
                <p>Total Pendapatan</p>
            </div>
            <div class="summary-card">
                <h3><?php echo number_format($summary['aktif']); ?></h3>
                <p>Kendaraan Aktif</p>
            </div>
            <div class="summary-card">
                <h3><?php echo number_format($summary['selesai']); ?></h3>
                <p>Transaksi Selesai</p>
            </div>
        </div>
        
        <!-- Transactions Table -->
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Transaksi</th>
                    <th>No Plat</th>
                    <th>Jenis</th>
                    <th>Area</th>
                    <th>Waktu Masuk</th>
                    <th>Waktu Keluar</th>
                    <th>Durasi</th>
                    <th>Biaya</th>
                    <th>Petugas</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="11" class="text-center">Tidak ada data transaksi</td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td class="text-center"><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($transaction['kode_transaksi']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['no_plat']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['jenis_kendaraan']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['nama_area']); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($transaction['waktu_masuk'])); ?></td>
                    <td>
                        <?php echo $transaction['waktu_keluar'] 
                            ? date('d/m/Y H:i', strtotime($transaction['waktu_keluar'])) 
                            : '-'; ?>
                    </td>
                    <td class="text-center">
                        <?php echo $transaction['durasi_jam'] 
                            ? $transaction['durasi_jam'] . ' jam' 
                            : '-'; ?>
                    </td>
                    <td class="text-right">
                        <?php echo $transaction['total_biaya'] 
                            ? 'Rp ' . number_format($transaction['total_biaya']) 
                            : '-'; ?>
                    </td>
                    <td><?php echo htmlspecialchars($transaction['petugas_nama']); ?></td>
                    <td class="text-center">
                        <span class="status-badge <?php echo 'status-' . $transaction['status']; ?>">
                            <?php echo $transaction['status'] == 'masuk' ? 'Masuk' : 'Keluar'; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <!-- Summary Footer -->
        <div style="margin-top: 30px;">
            <table style="width: 300px; margin-left: auto;">
                <tr>
                    <th style="text-align: right;">Total Transaksi:</th>
                    <td style="text-align: right;"><?php echo number_format($summary['total_transaksi']); ?></td>
                </tr>
                <tr>
                    <th style="text-align: right;">Total Pendapatan:</th>
                    <td style="text-align: right; font-weight: bold;">
                        Rp <?php echo number_format($summary['total_pendapatan']); ?>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>Laporan ini dicetak secara otomatis dari sistem Smart Parking</p>
            <p>www.smartparking.com | © <?php echo date('Y'); ?> Smart Parking System</p>
        </div>
    </div>
    
    <script>
    // Auto-print if requested
    window.addEventListener('DOMContentLoaded', (event) => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('print')) {
            setTimeout(() => {
                window.print();
            }, 1000);
        }
    });
    
    // After print, close window
    window.onafterprint = function() {
        setTimeout(() => {
            window.close();
        }, 1000);
    };
    </script>
</body>
</html>