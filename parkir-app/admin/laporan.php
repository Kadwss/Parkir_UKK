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

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();

// Date range filter
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$filter_area = $_GET['area'] ?? 'all';
$filter_type = $_GET['type'] ?? 'all';

// Build query conditions
$conditions = ["DATE(t.waktu_masuk) BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if ($filter_area != 'all') {
    $conditions[] = "t.area_id = ?";
    $params[] = $filter_area;
}

if ($filter_type != 'all') {
    $conditions[] = "k.jenis_kendaraan = ?";
    $params[] = $filter_type;
}

$whereClause = implode(' AND ', $conditions);

// Get summary statistics
$summarySql = "SELECT 
    COUNT(*) as total_transactions,
    COALESCE(SUM(CASE WHEN t.status = 'keluar' THEN t.total_biaya ELSE 0 END), 0) as total_revenue,
    COUNT(CASE WHEN t.status = 'masuk' THEN 1 END) as active_vehicles,
    COUNT(DISTINCT t.petugas_id) as staff_count
    FROM transaksi t
    JOIN kendaraan k ON t.kendaraan_id = k.id
    WHERE $whereClause";

$summaryStmt = $conn->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

// Get detailed transactions
$transactionsSql = "SELECT t.*, k.no_plat, k.jenis_kendaraan, a.nama_area, u.nama_lengkap as petugas_nama
    FROM transaksi t
    JOIN kendaraan k ON t.kendaraan_id = k.id
    JOIN area_parkir a ON t.area_id = a.id
    JOIN users u ON t.petugas_id = u.id
    WHERE $whereClause
    ORDER BY t.waktu_masuk DESC LIMIT 100";

$transactionsStmt = $conn->prepare($transactionsSql);
$transactionsStmt->execute($params);
$transactions = $transactionsStmt->fetchAll();

// Get filters data
$areas = $conn->query("SELECT id, kode_area, nama_area FROM area_parkir ORDER BY kode_area")->fetchAll();
$types = $conn->query("SELECT DISTINCT jenis_kendaraan FROM kendaraan ORDER BY jenis_kendaraan")->fetchAll();

// Daily chart data
$dailySql = "SELECT DATE(t.waktu_masuk) as tanggal, COUNT(*) as jumlah, SUM(t.total_biaya) as pendapatan
    FROM transaksi t JOIN kendaraan k ON t.kendaraan_id = k.id
    WHERE t.status = 'keluar' AND $whereClause
    GROUP BY DATE(t.waktu_masuk) ORDER BY tanggal";
$dailyStmt = $conn->prepare($dailySql);
$dailyStmt->execute($params);
$dailyData = $dailyStmt->fetchAll();

$chartLabels = []; $chartRevenue = []; $chartCount = [];
foreach ($dailyData as $day) {
    $chartLabels[] = date('d M', strtotime($day['tanggal']));
    $chartRevenue[] = (float)$day['pendapatan'];
    $chartCount[] = (int)$day['jumlah'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Smart Parking</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-card: #ffffff;
            --apple-blue: #0071e3;
            --apple-green: #34c759;
            --apple-text: #1d1d1f;
            --apple-secondary: #86868b;
            --radius: 20px;
        }

        body { 
            background-color: var(--apple-bg); 
            color: var(--apple-text); 
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Segoe UI", Roboto, sans-serif; 
            margin: 0;
            -webkit-font-smoothing: antialiased;
        }

        main { max-width: 1200px; margin: 40px auto; padding: 0 24px; }
        
        /* Hero Section */
        .hero-section { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 32px; }
        .hero-section h1 { font-size: 32px; font-weight: 700; letter-spacing: -0.8px; margin: 0; }
        .hero-section p { color: var(--apple-secondary); font-size: 16px; margin-top: 4px; }

        /* Apple Cards */
        .apple-card {
            background: var(--apple-card);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .stat-item { 
            background: white; 
            padding: 24px; 
            border-radius: var(--radius); 
            box-shadow: 0 4px 24px rgba(0,0,0,0.03);
            border: 1px solid rgba(0,0,0,0.01);
        }
        .stat-label { font-size: 12px; font-weight: 700; color: var(--apple-secondary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block; }
        .stat-value { font-size: 28px; font-weight: 700; color: var(--apple-text); }

        /* Filter Grid */
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; align-items: flex-end; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 13px; font-weight: 600; color: var(--apple-secondary); }
        .form-control {
            padding: 12px 16px; border-radius: 12px; border: 1px solid #d2d2d7;
            font-size: 14px; outline: none; transition: all 0.2s; background: #fbfbfd;
            font-family: inherit;
        }
        .form-control:focus { border-color: var(--apple-blue); background: #fff; box-shadow: 0 0 0 4px rgba(0,113,227,0.1); }

        /* Buttons */
        .btn {
            padding: 12px 24px; border-radius: 12px; font-size: 14px; font-weight: 600;
            border: none; cursor: pointer; transition: all 0.2s; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-primary { background: var(--apple-blue); color: white; }
        .btn-primary:hover { opacity: 0.9; transform: scale(1.02); }
        .btn-outline { background: #f2f2f7; color: var(--apple-text); }
        .btn-outline:hover { background: #e5e5ea; }

        /* Table */
        .table-wrapper { overflow-x: auto; }
        .apple-table { width: 100%; border-collapse: collapse; text-align: left; }
        .apple-table th {
            padding: 16px; font-size: 11px; text-transform: uppercase;
            color: var(--apple-secondary); border-bottom: 1px solid #f2f2f7; font-weight: 700; letter-spacing: 0.5px;
        }
        .apple-table td { padding: 20px 16px; font-size: 14px; border-bottom: 1px solid #f2f2f7; }
        
        /* Avatar Inisial */
        .user-cell { display: flex; align-items: center; gap: 12px; }
        .avatar-small {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, #424245, #1d1d1f);
            color: white; display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 12px; flex-shrink: 0;
        }

        .status-pill { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-masuk { background: rgba(52, 199, 89, 0.12); color: #248a3d; }
        .status-keluar { background: #f2f2f7; color: var(--apple-secondary); }

        @media print {
            .header_admin, .hero-section, .apple-card:first-of-type, .btn-group { display: none !important; }
            main { margin: 0; padding: 0; width: 100%; }
            .apple-card { box-shadow: none; border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header_admin.php'; ?>

    <main>
        <section class="hero-section">
            <div>
                <h1>Laporan Transaksi</h1>
                <p>Analisis performa parkir dan pendapatan sistem.</p>
            </div>
            <div class="btn-group" style="display: flex; gap: 12px;">
                <button onclick="exportToExcel()" class="btn btn-outline">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Export CSV
                </button>
                <button onclick="window.print()" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    Cetak PDF
                </button>
            </div>
        </section>

        <div class="apple-card">
            <form method="GET" class="filter-grid">
                <div class="form-group">
                    <label>Mulai Tanggal</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Selesai Tanggal</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Area</label>
                    <select name="area" class="form-control">
                        <option value="all">Semua Area</option>
                        <?php foreach ($areas as $a): ?>
                            <option value="<?php echo $a['id']; ?>" <?php echo $filter_area == $a['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($a['nama_area']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Kendaraan</label>
                    <select name="type" class="form-control">
                        <option value="all">Semua Jenis</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?php echo $t['jenis_kendaraan']; ?>" <?php echo $filter_type == $t['jenis_kendaraan'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['jenis_kendaraan']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-label">Total Transaksi</span>
                <span class="stat-value"><?php echo number_format($summary['total_transactions']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total Pendapatan</span>
                <span class="stat-value" style="color: var(--apple-green);"><?php echo $functions->formatCurrency($summary['total_revenue']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Kendaraan Aktif</span>
                <span class="stat-value"><?php echo number_format($summary['active_vehicles']); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Petugas Aktif</span>
                <span class="stat-value"><?php echo number_format($summary['staff_count']); ?></span>
            </div>
        </div>

        <div class="apple-card">
            <h2 style="font-size: 18px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px;">Tren Volume & Pendapatan</h2>
            <canvas id="revenueChart" height="80"></canvas>
        </div>

        <div class="apple-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 style="font-size: 18px; font-weight: 700; letter-spacing: -0.5px;">Rincian Transaksi</h2>
                <input type="text" id="tableSearch" class="form-control" placeholder="Cari plat nomor..." style="width: 280px;">
            </div>
            <div class="table-wrapper">
                <table class="apple-table" id="transactionsTable">
                    <thead>
                        <tr>
                            <th>No Plat</th>
                            <th>Jenis</th>
                            <th>Area</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Biaya</th>
                            <th>Petugas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--apple-blue);"><?php echo htmlspecialchars($t['no_plat']); ?></td>
                            <td><?php echo htmlspecialchars($t['jenis_kendaraan']); ?></td>
                            <td><?php echo htmlspecialchars($t['nama_area']); ?></td>
                            <td style="color: var(--apple-secondary);"><?php echo date('d/m/y H:i', strtotime($t['waktu_masuk'])); ?></td>
                            <td style="color: var(--apple-secondary);"><?php echo $t['waktu_keluar'] ? date('d/m/y H:i', strtotime($t['waktu_keluar'])) : '-'; ?></td>
                            <td style="font-weight: 600;"><?php echo $t['total_biaya'] ? $functions->formatCurrency($t['total_biaya']) : '-'; ?></td>
                            <td>
                                <div class="user-cell">
                                    <div class="avatar-small"><?php echo strtoupper(substr($t['petugas_nama'], 0, 1)); ?></div>
                                    <span><?php echo htmlspecialchars(explode(' ', $t['petugas_nama'])[0]); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="status-pill status-<?php echo $t['status']; ?>">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        // Chart Initialization
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Pendapatan',
                    data: <?php echo json_encode($chartRevenue); ?>,
                    borderColor: '#0071e3',
                    backgroundColor: 'rgba(0, 113, 227, 0.05)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#0071e3'
                }, {
                    label: 'Volume Kendaraan',
                    data: <?php echo json_encode($chartCount); ?>,
                    borderColor: '#34c759',
                    backgroundColor: 'rgba(52, 199, 89, 0.1)',
                    type: 'bar',
                    borderRadius: 6,
                    barThickness: 15
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 6 } } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f5f5f7' }, ticks: { font: { size: 11 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } }
                }
            }
        });

        // Search Filter
        document.getElementById('tableSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            const rows = document.querySelectorAll('#transactionsTable tbody tr');
            rows.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(val) ? '' : 'none';
            });
        });

        // Export CSV
        function exportToExcel() {
            let csv = 'No Plat,Jenis,Area,Waktu Masuk,Waktu Keluar,Biaya,Status\n';
            document.querySelectorAll('#transactionsTable tbody tr').forEach(row => {
                const cols = row.querySelectorAll('td');
                if(cols.length > 1) {
                    const data = Array.from(cols).map(c => `"${c.innerText}"`).join(',');
                    csv += data + '\n';
                }
            });
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `Laporan_Parkir_<?php echo date('Y-m-d'); ?>.csv`;
            a.click();
        }
    </script>
</body>
</html>