<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

if (!$auth->isLoggedIn() || !$auth->checkLevel('admin')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();

// Statistics (Logika tetap sama)
$todayTransactions = $conn->query("SELECT COUNT(*) as total FROM transaksi WHERE DATE(waktu_masuk) = CURDATE()")->fetch()['total'];
$todayRevenue = $conn->query("SELECT COALESCE(SUM(total_biaya), 0) as total FROM transaksi WHERE DATE(waktu_masuk) = CURDATE() AND status = 'keluar'")->fetch()['total'];
$activeVehicles = $conn->query("SELECT COUNT(*) as total FROM transaksi WHERE status = 'masuk'")->fetch()['total'];
$parkingAreas = $conn->query("SELECT COUNT(*) as total FROM area_parkir WHERE status = 'aktif'")->fetch()['total'];

$sql = "SELECT t.kode_transaksi, k.no_plat, k.jenis_kendaraan, a.nama_area, t.waktu_masuk, t.total_biaya, t.status
        FROM transaksi t
        JOIN kendaraan k ON t.kendaraan_id = k.id
        JOIN area_parkir a ON t.area_id = a.id
        ORDER BY t.waktu_masuk DESC LIMIT 10";
$recentTransactions = $conn->query($sql)->fetchAll();
$today = date('d F Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Smart Parking</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { background-color: #f5f5f7; color: #1d1d1f; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .container { max-width: 1200px; margin: 0 auto; padding: 40px 24px; }
        
        /* Hero Header */
        .hero-section { margin-bottom: 32px; }
        .hero-section h1 { font-size: 32px; font-weight: 700; letter-spacing: -0.5px; margin: 0; }
        .hero-section p { color: #86868b; font-size: 16px; margin-top: 4px; }

        /* Statistics Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-4px); }
        .stat-icon { width: 54px; height: 54px; border-radius: 14px; display: flex; align-items: center; justify-content: center; }
        .stat-info h3 { font-size: 24px; font-weight: 700; margin: 0; }
        .stat-info p { font-size: 13px; color: #86868b; font-weight: 500; margin: 2px 0 0 0; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Main Content Card */
        .apple-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
        }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .card-title { font-size: 20px; font-weight: 600; margin: 0; }
        
        /* Table Style */
        .table-wrapper { overflow-x: auto; }
        .apple-table { width: 100%; border-collapse: collapse; }
        .apple-table th { text-align: left; padding: 12px 16px; color: #86868b; font-size: 12px; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid #f5f5f7; }
        .apple-table td { padding: 18px 16px; border-bottom: 1px solid #f5f5f7; font-size: 14px; }
        .plat-number { font-family: 'SF Mono', monospace; font-weight: 600; background: #f5f5f7; padding: 4px 8px; border-radius: 6px; }

        /* Status Pills */
        .status-pill {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-masuk { background: rgba(0, 113, 227, 0.1); color: #0071e3; }
        .status-keluar { background: rgba(52, 199, 89, 0.1); color: #34c759; }

        /* Quick Actions */
        .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 40px; }
        .action-btn {
            background: white;
            padding: 20px;
            border-radius: 18px;
            text-decoration: none;
            color: #1d1d1f;
            display: flex;
            align-items: center;
            gap: 16px;
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.2s ease;
        }
        .action-btn:hover { background: #f5f5f7; transform: scale(1.02); }
        .action-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }

        .btn-view-all { color: #0071e3; text-decoration: none; font-size: 14px; font-weight: 500; }
        .btn-view-all:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <?php include '../includes/header_admin.php'; ?>
    
    <main class="container">
        <section class="hero-section">
            <p><?php echo $today; ?></p>
            <h1>Ringkasan Parkir</h1>
        </section>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 113, 227, 0.1); color: #0071e3;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($todayTransactions); ?></h3>
                    <p>Transaksi</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(52, 199, 89, 0.1); color: #34c759;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                </div>
                <div class="stat-info">
                    <h3><?php echo $functions->formatCurrency($todayRevenue); ?></h3>
                    <p>Pendapatan</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(255, 149, 0, 0.1); color: #ff9500;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($activeVehicles); ?></h3>
                    <p>Kendaraan Aktif</p>
                </div>
            </div>
        </div>
        
        <div class="apple-card">
            <div class="card-header">
                <h2 class="card-title">Transaksi Terbaru</h2>
                <a href="laporan.php" class="btn-view-all">Lihat Semua</a>
            </div>
            
            <div class="table-wrapper">
                <table class="apple-table">
                    <thead>
                        <tr>
                            <th>No Plat</th>
                            <th>Jenis</th>
                            <th>Area</th>
                            <th>Waktu Masuk</th>
                            <th>Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                        <tr><td colspan="6" style="text-align: center; color: #86868b; padding: 40px;">Belum ada aktivitas transaksi.</td></tr>
                        <?php else: ?>
                        <?php foreach ($recentTransactions as $transaction): ?>
                        <tr>
                            <td><span class="plat-number"><?php echo htmlspecialchars($transaction['no_plat']); ?></span></td>
                            <td><?php echo $transaction['jenis_kendaraan']; ?></td>
                            <td><?php echo $transaction['nama_area']; ?></td>
                            <td style="color: #86868b;"><?php echo date('d M, H:i', strtotime($transaction['waktu_masuk'])); ?></td>
                            <td style="font-weight: 600;">
                                <?php echo $transaction['status'] == 'keluar' ? $functions->formatCurrency($transaction['total_biaya']) : '-'; ?>
                            </td>
                            <td>
                                <span class="status-pill status-<?php echo $transaction['status']; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="action-grid">
            <a href="users.php" class="action-btn">
                <div class="action-icon" style="background: rgba(88, 86, 214, 0.1); color: #5856d6;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
                <div><strong>Kelola User</strong><br><small style="color: #86868b;">Atur akses petugas</small></div>
            </a>
            <a href="tarif.php" class="action-btn">
                <div class="action-icon" style="background: rgba(255, 45, 85, 0.1); color: #ff2d55;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"></rect><line x1="12" y1="10" x2="12" y2="10"></line><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                </div>
                <div><strong>Atur Tarif</strong><br><small style="color: #86868b;">Update harga parkir</small></div>
            </a>
            <a href="area.php" class="action-btn">
                <div class="action-icon" style="background: rgba(175, 82, 222, 0.1); color: #af52de;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </div>
                <div><strong>Zonasi Area</strong><br><small style="color: #86868b;">Kapasitas slot parkir</small></div>
            </a>
        </div>
    </main>
</body>
</html>