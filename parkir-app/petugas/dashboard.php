<?php
// ... [MANTAPKAN SEMUA LOGIKA PHP DI ATAS TETAP SAMA] ...
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

if (!$auth->isLoggedIn() || !$auth->checkLevel('petugas')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();
$today = date('Y-m-d');

// (Logic query database tetap sama seperti file asli Anda...)
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM transaksi WHERE DATE(waktu_masuk) = ? AND petugas_id = ?");
$stmt->execute([$today, $userData['id']]);
$todayCount = $stmt->fetch()['count'];

$stmt = $conn->prepare("SELECT COALESCE(SUM(total_biaya), 0) as total FROM transaksi WHERE DATE(waktu_masuk) = ? AND petugas_id = ? AND status = 'keluar'");
$stmt->execute([$today, $userData['id']]);
$todayRevenue = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM transaksi WHERE status = 'masuk' AND petugas_id = ?");
$stmt->execute([$userData['id']]);
$activeVehicles = $stmt->fetch()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM transaksi WHERE status = 'keluar' AND petugas_id = ?");
$stmt->execute([$userData['id']]);
$completedTransactions = $stmt->fetch()['count'];

$stmt = $conn->prepare("SELECT t.*, k.no_plat, k.jenis_kendaraan, a.nama_area FROM transaksi t JOIN kendaraan k ON t.kendaraan_id = k.id JOIN area_parkir a ON t.area_id = a.id WHERE t.petugas_id = ? ORDER BY t.waktu_masuk DESC LIMIT 10");
$stmt->execute([$userData['id']]);
$transactions = $stmt->fetchAll();

$areas = $conn->query("SELECT * FROM area_parkir WHERE status = 'aktif' AND tersedia > 0 ORDER BY nama_area")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Smart Parking</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { background-color: #f5f5f7; color: #1d1d1f; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        .container { max-width: 1100px; margin: 0 auto; padding: 40px 20px; }
        
        /* Typography */
        .hero-section { margin-bottom: 32px; }
        .hero-section h1 { font-size: 34px; font-weight: 700; letter-spacing: -1px; margin-bottom: 4px; }
        .hero-section p { color: #86868b; font-size: 18px; }

        /* Modern Cards */
        .apple-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        .stat-item {
            background: white;
            padding: 24px;
            border-radius: 20px;
            text-align: left;
            transition: transform 0.3s ease;
        }
        .stat-item:hover { transform: translateY(-5px); }
        .stat-label { font-size: 13px; font-weight: 600; color: #86868b; text-transform: uppercase; margin-bottom: 8px; display: block; }
        .stat-value { font-size: 28px; font-weight: 700; color: #1d1d1f; }
        
        /* Action Buttons */
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
        }
        .apple-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
            border: none;
        }
        .btn-blue { background: #0071e3; color: white; }
        .btn-blue:hover { background: #0077ed; opacity: 0.9; }
        .btn-gray { background: #f5f5f7; color: #1d1d1f; }
        .btn-gray:hover { background: #e8e8ed; }

        /* Area Grid */
        .area-pill {
            background: #f5f5f7;
            padding: 16px;
            border-radius: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .progress-bar-bg { background: #e8e8ed; height: 6px; border-radius: 10px; width: 60px; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 10px; }

        /* Table */
        .apple-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .apple-table th { text-align: left; padding: 12px; color: #86868b; font-size: 13px; font-weight: 500; border-bottom: 1px solid #f5f5f7; }
        .apple-table td { padding: 16px 12px; border-bottom: 1px solid #f5f5f7; font-size: 14px; }
        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-in { background: #e1f5fe; color: #03a9f4; }
        .badge-out { background: #f5f5f7; color: #86868b; }
    </style>
</head>
<body>
    <?php include '../includes/header_petugas.php'; ?>
    
    <main class="container">
        <section class="hero-section">
            <h1>Halo, <?php echo explode(' ', $userData['nama_lengkap'])[0]; ?>.</h1>
            <p>Sistem parkir berjalan normal. Berikut ringkasan tugas Anda.</p>
        </section>

        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-label">Transaksi</span>
                <span class="stat-value"><?php echo number_format($todayCount); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Pendapatan</span>
                <span class="stat-value" style="color: #34c759;"><?php echo $functions->formatCurrency($todayRevenue); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Kendaraan Aktif</span>
                <span class="stat-value" style="color: #ff9500;"><?php echo number_format($activeVehicles); ?></span>
            </div>
        </div>

        <div class="apple-card">
            <h3 style="margin-bottom: 20px; font-size: 18px;">Aksi Cepat</h3>
            <div class="action-grid">
                <a href="transaksi.php?action=masuk" class="apple-btn btn-blue">
                    <span>Masuk Parkir</span>
                </a>
                <a href="transaksi.php?action=keluar" class="apple-btn btn-gray">
                    <span>Keluar Parkir</span>
                </a>
                <a href="cetak-struk.php" class="apple-btn btn-gray">
                    <span>Cetak Struk</span>
                </a>
            </div>
        </div>

        <div class="apple-card">
            <h3 style="margin-bottom: 20px; font-size: 18px;">Ketersediaan Area</h3>
            <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 12px;">
                <?php foreach ($areas as $area): 
                    $pct = ($area['tersedia'] / $area['kapasitas']) * 100;
                    $color = $pct > 50 ? '#34c759' : ($pct > 20 ? '#ff9500' : '#ff3b30');
                ?>
                <div class="area-pill">
                    <div>
                        <div style="font-weight: 600;"><?php echo $area['nama_area']; ?></div>
                        <div style="font-size: 12px; color: #86868b;"><?php echo $area['tersedia']; ?> Slot Tersedia</div>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-fill" style="width: <?php echo $pct; ?>%; background: <?php echo $color; ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="apple-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="font-size: 18px;">Transaksi Terakhir</h3>
                <a href="transaksi.php" style="color: #0071e3; text-decoration: none; font-size: 14px; font-weight: 500;">Lihat Semua</a>
            </div>
            <div style="overflow-x: auto;">
                <table class="apple-table">
                    <thead>
                        <tr>
                            <th>No Plat</th>
                            <th>Jenis</th>
                            <th>Area</th>
                            <th>Waktu</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td style="font-weight: 600;"><?php echo $t['no_plat']; ?></td>
                            <td><?php echo $t['jenis_kendaraan']; ?></td>
                            <td><?php echo $t['nama_area']; ?></td>
                            <td style="color: #86868b;"><?php echo date('H:i', strtotime($t['waktu_masuk'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $t['status'] == 'masuk' ? 'badge-in' : 'badge-out'; ?>">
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
</body>
</html>