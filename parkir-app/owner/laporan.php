<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

if (!$auth->isLoggedIn() || !$auth->checkLevel('owner')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();

// --- Logika Data (Tetap Dipertahankan Sesuai Sistem Anda) ---
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$report_type = $_GET['type'] ?? 'financial';

if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
}

$conditions = ["DATE(t.waktu_masuk) BETWEEN ? AND ?"];
$params = [$start_date, $end_date];
$whereClause = "WHERE " . implode(' AND ', $conditions);

// Query Stats
$statsSql = "SELECT 
    COUNT(*) as total_transactions,
    COUNT(CASE WHEN t.status = 'keluar' THEN 1 END) as completed_transactions,
    COUNT(CASE WHEN t.status = 'masuk' THEN 1 END) as active_vehicles,
    COALESCE(SUM(CASE WHEN t.status = 'keluar' THEN t.total_biaya ELSE 0 END), 0) as total_revenue,
    AVG(CASE WHEN t.status = 'keluar' THEN t.total_biaya ELSE NULL END) as avg_transaction,
    COUNT(DISTINCT t.petugas_id) as active_staff
    FROM transaksi t $whereClause";
$statsStmt = $conn->prepare($statsSql);
$statsStmt->execute($params);
$stats = $statsStmt->fetch();

// Comparison Query
$prevMonthStart = date('Y-m-01', strtotime('-1 month', strtotime($start_date)));
$prevMonthEnd = date('Y-m-t', strtotime('-1 month', strtotime($start_date)));
$comparisonSql = "SELECT 'Bulan Ini' as periode, COALESCE(SUM(total_biaya), 0) as pendapatan, COUNT(*) as transaksi FROM transaksi WHERE status = 'keluar' AND DATE(waktu_masuk) BETWEEN ? AND ?
                  UNION ALL
                  SELECT 'Bulan Lalu' as periode, COALESCE(SUM(total_biaya), 0) as pendapatan, COUNT(*) as transaksi FROM transaksi WHERE status = 'keluar' AND DATE(waktu_masuk) BETWEEN ? AND ?";
$comparisonStmt = $conn->prepare($comparisonSql);
$comparisonStmt->execute([$start_date, $end_date, $prevMonthStart, $prevMonthEnd]);
$comparisonData = $comparisonStmt->fetchAll();

// Chart Data
$dailySql = "SELECT DATE(t.waktu_masuk) as tanggal, COALESCE(SUM(t.total_biaya), 0) as pendapatan FROM transaksi t WHERE t.status = 'keluar' AND DATE(t.waktu_masuk) BETWEEN ? AND ? GROUP BY DATE(t.waktu_masuk) ORDER BY tanggal";
$dailyStmt = $conn->prepare($dailySql);
$dailyStmt->execute([$start_date, $end_date]);
$dailyData = $dailyStmt->fetchAll();

$chartLabels = []; $chartRevenue = [];
foreach ($dailyData as $day) {
    $chartLabels[] = date('d M', strtotime($day['tanggal']));
    $chartRevenue[] = (float)$day['pendapatan'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Smart Parking</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --apple-bg: #fbfbfd;
            --apple-card: #ffffff;
            --apple-text: #1d1d1f;
            --apple-gray: #86868b;
            --apple-blue: #0071e3;
            --apple-border: #d2d2d7;
            --radius-apple: 20px;
        }

        body {
            background-color: var(--apple-bg);
            color: var(--apple-text);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            letter-spacing: -0.022em;
        }

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Hero Title Section */
        .hero-section {
            margin-bottom: 40px;
        }

        .hero-section h1 {
            font-size: 40px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.04em;
        }

        /* Apple-style Filter Pill */
        .filter-container {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0,0,0,0.05);
            border-radius: 24px;
            padding: 10px 20px;
            display: inline-flex;
            gap: 15px;
            align-items: center;
            margin-bottom: 30px;
        }

        .filter-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
        }

        .filter-input {
            border: none;
            background: transparent;
            font-weight: 600;
            color: var(--apple-blue);
            font-family: inherit;
            cursor: pointer;
        }

        /* Modern Grid Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-bottom: 24px;
        }

        .apple-box {
            background: var(--apple-card);
            border-radius: var(--radius-apple);
            padding: 30px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
            transition: transform 0.3s ease;
        }

        .apple-box:hover {
            transform: translateY(-5px);
        }

        .box-label {
            font-size: 14px;
            color: var(--apple-gray);
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
        }

        .box-value {
            font-size: 32px;
            font-weight: 700;
            letter-spacing: -0.03em;
        }

        /* Comparison Card */
        .comparison-section {
            grid-column: span 3;
            display: grid;
            grid-template-columns: 1fr 2fr;
            align-items: center;
        }

        .percent-indicator {
            font-size: 56px;
            font-weight: 700;
            letter-spacing: -0.05em;
        }

        .status-chip {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
        }

        .chip-success { background: #e2f5e9; color: #34c759; }
        .chip-danger { background: #fff1f0; color: #ff3b30; }

        /* Minimalist Table */
        .table-wrap {
            background: #fff;
            border-radius: var(--radius-apple);
            overflow: hidden;
            margin-top: 24px;
        }

        .minimal-table {
            width: 100%;
            border-collapse: collapse;
        }

        .minimal-table th {
            background: #f5f5f7;
            padding: 18px 24px;
            text-align: left;
            font-size: 13px;
            color: var(--apple-gray);
            text-transform: uppercase;
        }

        .minimal-table td {
            padding: 20px 24px;
            border-bottom: 1px solid #f2f2f2;
            font-size: 15px;
        }

        .btn-action {
            background: #f5f5f7;
            border: none;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-action:hover {
            background: #e8e8ed;
        }

        @media (max-width: 992px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .comparison-section { grid-template-columns: 1fr; gap: 20px; grid-column: span 1; }
        }
    </style>
</head>
<body>

    <?php include '../includes/header_owner.php'; ?>

    <div class="main-container">
        <div class="hero-section">
            <h3 style="color: var(--apple-gray); font-weight: 600; margin-bottom: 8px;">Ringkasan Data</h3>
            <h1>Analisis Bisnis</h1>
        </div>

        <form method="GET" class="filter-container">
            <div class="filter-item">
                <span>Dari</span>
                <input type="date" name="start_date" value="<?= $start_date ?>" class="filter-input">
            </div>
            <div class="filter-item" style="color: var(--apple-border);">|</div>
            <div class="filter-item">
                <span>Sampai</span>
                <input type="date" name="end_date" value="<?= $end_date ?>" class="filter-input">
            </div>
            <div class="filter-item">
                <select name="type" class="filter-input" onchange="this.form.submit()">
                    <option value="financial" <?= $report_type == 'financial' ? 'selected' : '' ?>>Keuangan</option>
                    <option value="vehicle" <?= $report_type == 'vehicle' ? 'selected' : '' ?>>Kendaraan</option>
                    <option value="staff" <?= $report_type == 'staff' ? 'selected' : '' ?>>Petugas</option>
                </select>
            </div>
            <button type="submit" class="btn-action" style="background: var(--apple-blue); color: #fff;">Update</button>
        </form>

        <div class="dashboard-grid">
            <div class="apple-box">
                <span class="box-label">PENDAPATAN KOTOR</span>
                <div class="box-value"><?= $functions->formatCurrency($stats['total_revenue'] ?? 0) ?></div>
            </div>
            <div class="apple-box">
                <span class="box-label">TOTAL TRANSAKSI</span>
                <div class="box-value"><?= number_format($stats['total_transactions'] ?? 0) ?></div>
            </div>
            <div class="apple-box">
                <span class="box-label">PETUGAS AKTIF</span>
                <div class="box-value"><?= number_format($stats['active_staff'] ?? 0) ?></div>
            </div>

            <div class="apple-box comparison-section">
                <div>
                    <span class="box-label">PERUBAHAN BULANAN</span>
                    <?php 
                        $currentRev = $comparisonData[0]['pendapatan'] ?? 0;
                        $prevRev = $comparisonData[1]['pendapatan'] ?? 0;
                        $diff = $prevRev > 0 ? (($currentRev - $prevRev) / $prevRev) * 100 : 0;
                    ?>
                    <div class="percent-indicator" style="color: <?= $diff >= 0 ? '#34c759' : '#ff3b30' ?>;">
                        <?= number_format(abs($diff), 1) ?>%
                    </div>
                    <span class="status-chip <?= $diff >= 0 ? 'chip-success' : 'chip-danger' ?>">
                        <?= $diff >= 0 ? '↑ Kenaikan' : '↓ Penurunan' ?>
                    </span>
                </div>
                <div style="display: flex; gap: 20px; border-left: 1px solid #f2f2f2; padding-left: 40px;">
                    <?php foreach ($comparisonData as $data): ?>
                    <div style="flex: 1;">
                        <span class="box-label" style="font-size: 11px;"><?= $data['periode'] ?></span>
                        <div style="font-size: 20px; font-weight: 700;"><?= $functions->formatCurrency($data['pendapatan']) ?></div>
                        <p style="color: var(--apple-gray); font-size: 13px; margin-top: 5px;"><?= number_format($data['transaksi']) ?> Transaksi</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="apple-box" style="grid-column: span 3;">
                <span class="box-label">VISUALISASI TREND HARI KE HARI</span>
                <div style="height: 300px; margin-top: 20px;">
                    <canvas id="appleChart"></canvas>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="minimal-table">
                <thead>
                    <tr>
                        <th>Jenis Laporan</th>
                        <th>Volume</th>
                        <th>Pendapatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight: 600;"><?= ucfirst($report_type) ?> Report</td>
                        <td><?= number_format($stats['total_transactions']) ?> Unit</td>
                        <td><?= $functions->formatCurrency($stats['total_revenue']) ?></td>
                        <td><button class="btn-action">Detail</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    const ctx = document.getElementById('appleChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                data: <?= json_encode($chartRevenue) ?>,
                borderColor: '#0071e3',
                borderWidth: 4,
                pointRadius: 0,
                pointHoverRadius: 6,
                fill: true,
                backgroundColor: (context) => {
                    const gradient = context.chart.ctx.createLinearGradient(0, 0, 0, 400);
                    gradient.addColorStop(0, 'rgba(0, 113, 227, 0.15)');
                    gradient.addColorStop(1, 'rgba(0, 113, 227, 0)');
                    return gradient;
                },
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { display: false },
                x: {
                    grid: { display: false },
                    ticks: { color: '#86868b', font: { weight: '500' } }
                }
            }
        }
    });
    </script>
</body>
</html>