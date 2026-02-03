<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// Sistem Tetap: Proteksi level owner
if (!$auth->isLoggedIn() || !$auth->checkLevel('owner')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();

// Logika Filter Tanggal
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
}

// 1. Statistik Utama
$statsSql = "SELECT 
    COUNT(*) as total_transactions,
    COUNT(CASE WHEN status = 'keluar' THEN 1 END) as completed_transactions,
    COALESCE(SUM(CASE WHEN status = 'keluar' THEN total_biaya ELSE 0 END), 0) as total_revenue,
    COUNT(DISTINCT petugas_id) as active_staff
    FROM transaksi 
    WHERE DATE(waktu_masuk) BETWEEN ? AND ?";
$statsStmt = $conn->prepare($statsSql);
$statsStmt->execute([$start_date, $end_date]);
$stats = $statsStmt->fetch();

// 2. Grafik Pendapatan Harian
$dailySql = "SELECT 
    DATE(waktu_masuk) as tanggal,
    COALESCE(SUM(total_biaya), 0) as pendapatan,
    COUNT(*) as jumlah_transaksi
    FROM transaksi 
    WHERE status = 'keluar' 
    AND DATE(waktu_masuk) BETWEEN ? AND ?
    GROUP BY DATE(waktu_masuk)
    ORDER BY tanggal";
$dailyStmt = $conn->prepare($dailySql);
$dailyStmt->execute([$start_date, $end_date]);
$dailyData = $dailyStmt->fetchAll();

// 3. Statistik per Jenis Kendaraan
$vehicleSql = "SELECT 
    k.jenis_kendaraan,
    COUNT(*) as jumlah,
    COALESCE(SUM(t.total_biaya), 0) as pendapatan
    FROM transaksi t
    JOIN kendaraan k ON t.kendaraan_id = k.id
    WHERE t.status = 'keluar'
    AND DATE(t.waktu_masuk) BETWEEN ? AND ?
    GROUP BY k.jenis_kendaraan
    ORDER BY pendapatan DESC";
$vehicleStmt = $conn->prepare($vehicleSql);
$vehicleStmt->execute([$start_date, $end_date]);
$vehicleData = $vehicleStmt->fetchAll();

// 4. Kinerja Petugas (Staff Performance) - FIX: Mendefinisikan $staffData
$staffSql = "SELECT 
    u.nama_lengkap,
    COUNT(t.id) as transaksi_ditangani,
    COALESCE(SUM(t.total_biaya), 0) as total_pendapatan
    FROM transaksi t
    JOIN users u ON t.petugas_id = u.id
    WHERE t.status = 'keluar'
    AND DATE(t.waktu_masuk) BETWEEN ? AND ?
    GROUP BY t.petugas_id
    ORDER BY total_pendapatan DESC
    LIMIT 10";
$staffStmt = $conn->prepare($staffSql);
$staffStmt->execute([$start_date, $end_date]);
$staffData = $staffStmt->fetchAll();

// 5. Utilisasi Area Parkir
$areaSql = "SELECT 
    a.nama_area,
    a.kapasitas,
    COUNT(t.id) as digunakan,
    ROUND((COUNT(t.id) * 100.0 / a.kapasitas), 2) as persentase
    FROM area_parkir a
    LEFT JOIN transaksi t ON a.id = t.area_id AND t.status = 'masuk'
    WHERE a.status = 'aktif'
    GROUP BY a.id
    ORDER BY persentase DESC";
$areaData = $conn->query($areaSql)->fetchAll();

// Persiapan data untuk Chart.js
$chartLabels = []; $chartRevenue = []; $chartTransactions = [];
foreach ($dailyData as $day) {
    $chartLabels[] = date('d M', strtotime($day['tanggal']));
    $chartRevenue[] = (float)$day['pendapatan'];
    $chartTransactions[] = (int)$day['jumlah_transaksi'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Smart Parking</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-blue: #0071e3;
            --apple-green: #34c759;
            --apple-text: #1d1d1f;
            --apple-secondary: #86868b;
            --radius: 20px;
        }

        body {
            background-color: var(--apple-bg);
            color: var(--apple-text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            -webkit-font-smoothing: antialiased;
        }

        .container { max-width: 1200px; margin: 0 auto; padding: 40px 24px; }

        .header-section { margin-bottom: 32px; }
        .header-section h1 { font-size: 34px; font-weight: 700; letter-spacing: -1px; margin: 0; }
        .header-section p { color: var(--apple-secondary); font-size: 19px; margin-top: 4px; }

        .apple-card {
            background: white;
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }

        .card-title { font-size: 18px; font-weight: 600; margin-bottom: 20px; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .stat-item {
            background: white; padding: 24px; border-radius: var(--radius);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 24px rgba(0,0,0,0.03);
        }
        .stat-item:hover { transform: translateY(-5px); }
        .stat-label { font-size: 13px; font-weight: 600; color: var(--apple-secondary); text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 28px; font-weight: 700; margin-top: 8px; display: block; }

        .filter-form { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .apple-input {
            background: #e8e8ed; border: none; padding: 10px 16px; border-radius: 12px;
            font-size: 14px; outline: none; transition: background 0.2s;
        }
        .apple-btn {
            background: var(--apple-blue); color: white; border: none; padding: 10px 20px;
            border-radius: 12px; font-weight: 600; cursor: pointer;
        }

        .apple-table { width: 100%; border-collapse: collapse; }
        .apple-table th { text-align: left; padding: 12px; color: var(--apple-secondary); font-size: 12px; text-transform: uppercase; border-bottom: 1px solid #f5f5f7; }
        .apple-table td { padding: 16px 12px; border-bottom: 1px solid #f5f5f7; font-size: 14px; }

        .progress-container { width: 100%; background: #f5f5f7; height: 6px; border-radius: 10px; overflow: hidden; margin-top: 8px; }
        .progress-bar { height: 100%; border-radius: 10px; transition: width 0.8s ease; }

        .grid-charts { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px; }
        @media (max-width: 900px) { .grid-charts { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include '../includes/header_owner.php'; ?>

    <main class="container">
        <section class="header-section">
            <p><?php echo date('d F Y'); ?></p>
            <h1>Ringkasan Bisnis.</h1>
        </section>

        <div class="apple-card">
            <form method="GET" class="filter-form">
                <span style="font-weight: 600; font-size: 14px;">Periode:</span>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="apple-input">
                <span style="color: var(--apple-secondary);">s/d</span>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="apple-input">
                <button type="submit" class="apple-btn">Terapkan Filter</button>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-label">Total Transaksi</span>
                <span class="stat-value"><?php echo number_format($stats['total_transactions']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Pendapatan Bersih</span>
                <span class="stat-value" style="color: var(--apple-green);"><?php echo $functions->formatCurrency($stats['total_revenue']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Staf Aktif</span>
                <span class="stat-value"><?php echo number_format($stats['active_staff']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Transaksi Selesai</span>
                <span class="stat-value"><?php echo number_format($stats['completed_transactions']); ?></span>
            </div>
        </div>

        <div class="grid-charts">
            <div class="apple-card">
                <h3 class="card-title">Trend Arus Kas</h3>
                <canvas id="revenueChart" height="120"></canvas>
            </div>
            <div class="apple-card">
                <h3 class="card-title">Jenis Kendaraan</h3>
                <canvas id="vehicleChart" height="250"></canvas>
            </div>
        </div>

        <div class="grid-charts" style="grid-template-columns: 1fr 1fr;">
            <div class="apple-card">
                <h3 class="card-title">Kinerja Petugas</h3>
                <div style="overflow-x:auto">
                    <table class="apple-table">
                        <thead>
                            <tr>
                                <th>Nama Petugas</th>
                                <th style="text-align:right">Sesi</th>
                                <th style="text-align:right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffData as $staff): ?>
                            <tr>
                                <td style="font-weight:600"><?php echo htmlspecialchars($staff['nama_lengkap']); ?></td>
                                <td style="text-align:right"><?php echo number_format($staff['transaksi_ditangani']); ?></td>
                                <td style="text-align:right; font-weight:600"><?php echo $functions->formatCurrency($staff['total_pendapatan']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="apple-card">
                <h3 class="card-title">Okupansi Real-time</h3>
                <?php foreach ($areaData as $area): 
                    $color = $area['persentase'] > 80 ? '#ff3b30' : ($area['persentase'] > 50 ? '#ff9500' : '#34c759');
                ?>
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; font-size: 14px;">
                        <span style="font-weight:600"><?php echo htmlspecialchars($area['nama_area']); ?></span>
                        <span style="color: var(--apple-secondary)"><?php echo $area['persentase']; ?>% Terisi</span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar" style="width: <?php echo $area['persentase']; ?>%; background: <?php echo $color; ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Pendapatan',
                    data: <?php echo json_encode($chartRevenue); ?>,
                    borderColor: '#0071e3',
                    backgroundColor: 'rgba(0, 113, 227, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f5f5f7' } },
                    x: { grid: { display: false } }
                }
            }
        });

        const vehicleCtx = document.getElementById('vehicleChart').getContext('2d');
        new Chart(vehicleCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($vehicleData, 'jenis_kendaraan')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($vehicleData, 'pendapatan')); ?>,
                    backgroundColor: ['#007aff', '#34c759', '#ff9500', '#af52de'],
                    borderWidth: 0
                }]
            },
            options: {
                cutout: '75%',
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } } }
            }
        });
    });
    </script>
</body>
</html>