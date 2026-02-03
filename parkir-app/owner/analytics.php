<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// Sistem Tetap: Proteksi login untuk level owner
if (!$auth->isLoggedIn() || !$auth->checkLevel('owner')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();

// --- DATA ANALISIS TAMBAHAN ---

// 1. Perbandingan Bulan Ini vs Bulan Lalu
$thisMonthStart = date('Y-m-01');
$lastMonthStart = date('Y-m-01', strtotime('-1 month'));
$lastMonthEnd = date('Y-m-t', strtotime('-1 month'));

$queryCurrent = $conn->prepare("SELECT SUM(total_biaya) as revenue, COUNT(*) as count FROM transaksi WHERE DATE(waktu_masuk) >= ? AND status = 'keluar'");
$queryCurrent->execute([$thisMonthStart]);
$currentStats = $queryCurrent->fetch();

$queryLast = $conn->prepare("SELECT SUM(total_biaya) as revenue, COUNT(*) as count FROM transaksi WHERE DATE(waktu_masuk) BETWEEN ? AND ? AND status = 'keluar'");
$queryLast->execute([$lastMonthStart, $lastMonthEnd]);
$lastStats = $queryLast->fetch();

// Hitung pertumbuhan (%)
$revenueGrowth = ($lastStats['revenue'] > 0) ? (($currentStats['revenue'] - $lastStats['revenue']) / $lastStats['revenue']) * 100 : 0;

// 2. Rata-rata Durasi Parkir (Menit)
$avgDuration = $conn->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, waktu_masuk, waktu_keluar)) as avg_min FROM transaksi WHERE status = 'keluar'")->fetch()['avg_min'];

// 3. Logika Grafik 12 Bulan (Tetap Dipertahankan)
$currentYear = date('Y');
$months = [];
$monthlyRevenue = [];
$monthlyTransactions = [];

for ($i = 11; $i >= 0; $i--) {
    $month = date('n') - $i;
    $year = $currentYear;
    if ($month <= 0) { $month += 12; $year--; }
    $monthName = date('M', mktime(0, 0, 0, $month, 1, $year));
    $months[] = $monthName . ' ' . $year;
    
    $startDate = date('Y-m-01', mktime(0, 0, 0, $month, 1, $year));
    $endDate = date('Y-m-t', mktime(0, 0, 0, $month, 1, $year));
    
    $sql = "SELECT COUNT(*) as count, COALESCE(SUM(total_biaya), 0) as revenue 
            FROM transaksi WHERE DATE(waktu_masuk) BETWEEN ? AND ? AND status = 'keluar'";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    $data = $stmt->fetch();
    $monthlyRevenue[] = $data['revenue'];
    $monthlyTransactions[] = $data['count'];
}

$areaUtilization = $conn->query("SELECT nama_area, kapasitas, tersedia, 
    ROUND(((kapasitas - tersedia) / kapasitas) * 100) as utilization 
    FROM area_parkir WHERE status = 'aktif'")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Smart Parking</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-card: rgba(255, 255, 255, 0.8);
            --apple-blue: #0071e3;
            --apple-green: #34c759;
            --apple-text: #1d1d1f;
            --apple-secondary: #86868b;
            --radius: 20px;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Segoe UI", sans-serif;
            background-color: var(--apple-bg);
            color: var(--apple-text);
            margin: 0;
            -webkit-font-smoothing: antialiased;
        }

        .container { max-width: 1200px; margin: 0 auto; padding: 40px 24px; }

        .header-section { margin-bottom: 40px; }
        .header-section h1 { font-size: 34px; font-weight: 700; letter-spacing: -0.5px; margin: 0; }
        .header-section p { color: var(--apple-secondary); font-size: 17px; margin-top: 8px; }

        /* Quick Stats Row */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: var(--radius);
            border: 1px solid rgba(0,0,0,0.05);
            transition: transform 0.2s ease;
        }

        .stat-card:hover { transform: translateY(-2px); }
        .stat-label { font-size: 13px; font-weight: 600; color: var(--apple-secondary); text-transform: uppercase; }
        .stat-value { font-size: 28px; font-weight: 700; margin: 10px 0; display: block; }
        .stat-trend { font-size: 14px; font-weight: 500; }
        .trend-up { color: var(--apple-green); }
        .trend-neutral { color: var(--apple-secondary); }

        /* Charts Grid */
        .analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 30px;
        }

        @media (max-width: 1024px) { .analytics-grid { grid-template-columns: 1fr; } }

        .apple-card {
            background: var(--apple-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: var(--radius);
            padding: 24px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.04);
        }

        .card-title { font-size: 19px; font-weight: 600; margin-bottom: 24px; }

        /* Occupancy Progress */
        .area-list { display: flex; flex-direction: column; gap: 16px; }
        .progress-group { margin-bottom: 8px; }
        .progress-header { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 6px; }
        .progress-bar { height: 8px; background: #e5e5e7; border-radius: 4px; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--apple-blue); border-radius: 4px; }
    </style>
</head>
<body>
    <?php include '../includes/header_owner.php'; ?>

    <div class="container">
        <header class="header-section">
            <h1>Analytics Performa</h1>
            <p>Data cerdas untuk mengoptimalkan operasional parkir Anda.</p>
        </header>

        <div class="stats-row">
            <div class="stat-card">
                <span class="stat-label">Pendapatan Bulan Ini</span>
                <span class="stat-value">Rp <?php echo number_format($currentStats['revenue'], 0, ',', '.'); ?></span>
                <span class="stat-trend <?php echo ($revenueGrowth >= 0) ? 'trend-up' : ''; ?>">
                    <?php echo ($revenueGrowth >= 0) ? '↑' : '↓'; ?> <?php echo number_format(abs($revenueGrowth), 1); ?>% dari bulan lalu
                </span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Transaksi Berjalan</span>
                <span class="stat-value"><?php echo number_format($currentStats['count']); ?></span>
                <span class="stat-trend trend-neutral">Volume transaksi bulan ini</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Rata-rata Durasi</span>
                <span class="stat-value"><?php echo round($avgDuration); ?> <small style="font-size: 14px; font-weight: 400;">Menit</small></span>
                <span class="stat-trend trend-neutral">Lama kendaraan parkir</span>
            </div>
        </div>

        <div class="analytics-grid">
            <div class="apple-card">
                <h3 class="card-title">Tren Pendapatan 12 Bulan Terakhir</h3>
                <canvas id="revenueChart" height="140"></canvas>
            </div>

            <div class="apple-card">
                <h3 class="card-title">Status Okupansi Area</h3>
                <div class="area-list">
                    <?php foreach ($areaUtilization as $area): ?>
                    <div class="progress-group">
                        <div class="progress-header">
                            <span><?php echo htmlspecialchars($area['nama_area']); ?></span>
                            <span style="font-weight: 600;"><?php echo $area['utilization']; ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $area['utilization']; ?>%;"></div>
                        </div>
                        <div style="font-size: 11px; color: var(--apple-secondary); margin-top: 4px;">
                            <?php echo $area['kapasitas'] - $area['tersedia']; ?> Terisi / <?php echo $area['kapasitas']; ?> Slot
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
                <canvas id="utilizationChart"></canvas>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Line Chart - Revenue
        const revCtx = document.getElementById('revenueChart').getContext('2d');
        const gradient = revCtx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(0, 113, 227, 0.15)');
        gradient.addColorStop(1, 'rgba(0, 113, 227, 0)');

        new Chart(revCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?php echo json_encode($monthlyRevenue); ?>,
                    borderColor: '#0071e3',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 0,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { color: '#f0f0f2' },
                        ticks: { callback: value => 'Rp ' + value.toLocaleString() }
                    },
                    x: { grid: { display: false } }
                }
            }
        });

        // Polar Area - Visual Utilitas
        const utilCtx = document.getElementById('utilizationChart').getContext('2d');
        new Chart(utilCtx, {
            type: 'polarArea',
            data: {
                labels: <?php echo json_encode(array_column($areaUtilization, 'nama_area')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($areaUtilization, 'utilization')); ?>,
                    backgroundColor: [
                        'rgba(0, 113, 227, 0.7)',
                        'rgba(52, 199, 89, 0.7)',
                        'rgba(255, 159, 10, 0.7)',
                        'rgba(175, 82, 222, 0.7)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                scales: { r: { ticks: { display: false }, grid: { color: '#eee' } } }
            }
        });
    });
    </script>
</body>
</html>