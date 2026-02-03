<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// --- SISTEM ASLI: Proteksi Auth ---
if (!$auth->isLoggedIn() || !$auth->checkLevel('petugas')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();
$db = new Database();
$conn = $db->getConnection();

$action = $_GET['action'] ?? 'masuk';

// --- FITUR ASLI: Handler Transaksi (Dipertahankan Penuh) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_type = $_POST['transaction_type'] ?? '';
    
    if ($transaction_type === 'masuk') {
        $no_plat = strtoupper($functions->sanitize($_POST['no_plat']));
        $jenis_kendaraan = $functions->sanitize($_POST['jenis_kendaraan']);
        $merk = $functions->sanitize($_POST['merk'] ?? '');
        $warna = $functions->sanitize($_POST['warna'] ?? '');
        $pemilik = $functions->sanitize($_POST['pemilik'] ?? '');
        $area_id = $_POST['area_id'];
        
        $areaSql = "SELECT * FROM area_parkir WHERE id = ? AND status = 'aktif'";
        $areaStmt = $conn->prepare($areaSql);
        $areaStmt->execute([$area_id]);
        $area = $areaStmt->fetch();
        
        if (!$area) {
            $functions->setFlash('error', 'Area parkir tidak ditemukan');
        } elseif ($area['tersedia'] <= 0) {
            $functions->setFlash('error', 'Area parkir penuh');
        } else {
            $conn->beginTransaction();
            try {
                $vehicleSql = "INSERT INTO kendaraan (no_plat, jenis_kendaraan, merk, warna, pemilik) VALUES (?, ?, ?, ?, ?)";
                $vehicleStmt = $conn->prepare($vehicleSql);
                $vehicleStmt->execute([$no_plat, $jenis_kendaraan, $merk, $warna, $pemilik]);
                $vehicle_id = $conn->lastInsertId();
                $kode_transaksi = $functions->generateKodeTransaksi();
                $transSql = "INSERT INTO transaksi (kode_transaksi, kendaraan_id, area_id, petugas_id, waktu_masuk, status) VALUES (?, ?, ?, ?, NOW(), 'masuk')";
                $transStmt = $conn->prepare($transSql);
                $transStmt->execute([$kode_transaksi, $vehicle_id, $area_id, $userData['id']]);
                $transaction_id = $conn->lastInsertId();
                $updateAreaSql = "UPDATE area_parkir SET tersedia = tersedia - 1 WHERE id = ?";
                $conn->prepare($updateAreaSql)->execute([$area_id]);
                $conn->commit();
                $functions->logActivity($userData['id'], "Transaksi masuk: $kode_transaksi - $no_plat");
                $functions->setFlash('success', "Transaksi masuk berhasil. Kode: $kode_transaksi");
                $_SESSION['last_transaction'] = $transaction_id;
                $_SESSION['last_transaction_type'] = 'masuk';
            } catch (Exception $e) {
                $conn->rollBack();
                $functions->setFlash('error', 'Gagal memproses transaksi: ' . $e->getMessage());
            }
        }
    } elseif ($transaction_type === 'keluar') {
        $kode_transaksi = $functions->sanitize($_POST['kode_transaksi']);
        $transSql = "SELECT t.*, k.jenis_kendaraan, tp.jam_pertama, tp.per_jam_berikutnya, tp.per_hari
                     FROM transaksi t
                     JOIN kendaraan k ON t.kendaraan_id = k.id
                     LEFT JOIN tarif_parkir tp ON k.jenis_kendaraan = tp.jenis_kendaraan AND tp.status = 'aktif'
                     WHERE t.kode_transaksi = ? AND t.status = 'masuk'";
        $transStmt = $conn->prepare($transSql);
        $transStmt->execute([$kode_transaksi]);
        $transaction = $transStmt->fetch();
        
        if (!$transaction) {
            $functions->setFlash('error', 'Transaksi tidak ditemukan atau sudah keluar');
        } else {
            $waktu_masuk = new DateTime($transaction['waktu_masuk']);
            $waktu_keluar = new DateTime();
            $interval = $waktu_masuk->diff($waktu_keluar);
            $durasi_jam = $interval->h + ($interval->days * 24);
            $durasi_hari = $interval->days;
            $total_biaya = 0;
            
            if ($transaction['jam_pertama']) {
                if ($durasi_hari > 0) {
                    $total_biaya = $transaction['per_hari'] * $durasi_hari;
                } else {
                    $total_biaya = ($durasi_jam == 0) ? $transaction['jam_pertama'] : $transaction['jam_pertama'] + ($transaction['per_jam_berikutnya'] * $durasi_jam);
                }
            } else {
                if ($transaction['jenis_kendaraan'] == 'Mobil') { $total_biaya = 5000 + (3000 * $durasi_jam); }
                elseif ($transaction['jenis_kendaraan'] == 'Motor') { $total_biaya = 3000 + (1500 * $durasi_jam); }
                else { $total_biaya = 1000 + (500 * $durasi_jam); }
            }
            
            $conn->beginTransaction();
            try {
                $updateSql = "UPDATE transaksi SET waktu_keluar = NOW(), durasi_jam = ?, tarif_jam_pertama = ?, tarif_jam_berikutnya = ?, total_biaya = ?, status = 'keluar' WHERE id = ?";
                $conn->prepare($updateSql)->execute([$durasi_jam, $transaction['jam_pertama'] ?? 0, $transaction['per_jam_berikutnya'] ?? 0, $total_biaya, $transaction['id']]);
                $conn->prepare("UPDATE area_parkir SET tersedia = tersedia + 1 WHERE id = ?")->execute([$transaction['area_id']]);
                $conn->commit();
                $functions->logActivity($userData['id'], "Transaksi keluar: $kode_transaksi - Biaya: Rp " . number_format($total_biaya));
                $functions->setFlash('success', "Keluar berhasil. Total: Rp " . number_format($total_biaya));
                $_SESSION['last_transaction'] = $transaction['id'];
                $_SESSION['last_transaction_type'] = 'keluar';
            } catch (Exception $e) {
                $conn->rollBack();
                $functions->setFlash('error', 'Gagal: ' . $e->getMessage());
            }
        }
    }
    header('Location: transaksi.php?action=' . $transaction_type);
    exit();
}

// Data UI
$areas = $conn->query("SELECT * FROM area_parkir WHERE status = 'aktif' AND tersedia > 0 ORDER BY nama_area")->fetchAll();
$activeTransactions = $conn->query("SELECT t.kode_transaksi, k.no_plat, k.jenis_kendaraan, a.nama_area, t.waktu_masuk FROM transaksi t JOIN kendaraan k ON t.kendaraan_id = k.id JOIN area_parkir a ON t.area_id = a.id WHERE t.status = 'masuk' ORDER BY t.waktu_masuk DESC")->fetchAll();
// Sistem jenis kendaraan dinamis
$tarifSql = "SELECT DISTINCT jenis_kendaraan FROM tarif_parkir WHERE status = 'aktif'";
$jenisList = $conn->query($tarifSql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Smart Parking System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --apple-blue: #0071e3;
            --apple-bg: #f5f5f7;
            --apple-card: #ffffff;
            --apple-text: #1d1d1f;
            --apple-gray: #86868b;
        }

        body { 
            background-color: var(--apple-bg); 
            color: var(--apple-text); 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
        }

        .container { max-width: 1100px; margin: 0 auto; padding: 40px 20px; }

        /* Navigation Style */
        .tab-nav {
            display: inline-flex;
            background: rgba(0,0,0,0.05);
            padding: 4px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .tab-link {
            padding: 8px 24px;
            border-radius: 10px;
            text-decoration: none;
            color: var(--apple-gray);
            font-weight: 600;
            font-size: 14px;
            transition: 0.2s;
        }

        .tab-link.active {
            background: white;
            color: var(--apple-blue);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        /* Apple Card */
        .apple-card {
            background: var(--apple-card);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }

        .card-header-title { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; margin-bottom: 24px; }

        /* Form Controls */
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--apple-gray); margin-bottom: 8px; text-transform: uppercase; }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            background: #fbfbfd;
            border: 1px solid #d2d2d7;
            border-radius: 12px;
            font-size: 16px;
            box-sizing: border-box;
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--apple-blue);
            background: white;
            box-shadow: 0 0 0 4px rgba(0,113,227,0.1);
        }

        .btn-apple {
            background: var(--apple-blue);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: 0.2s;
        }

        .btn-apple:hover { opacity: 0.9; }

        /* Table Style */
        .apple-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .apple-table th { text-align: left; padding: 12px; color: var(--apple-gray); font-size: 12px; border-bottom: 1px solid #f5f5f7; }
        .apple-table td { padding: 16px 12px; border-bottom: 1px solid #f5f5f7; font-size: 15px; }

        /* Alerts */
        .alert { 
            padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; justify-content: space-between;
        }
        .alert-success { background: #e8f8ef; color: #1d8348; }
        .alert-error { background: #fef1f1; color: #c0392b; }

        .badge-plat { font-family: 'SF Mono', monospace; font-weight: 700; background: #1d1d1f; color: white; padding: 4px 8px; border-radius: 6px; }
        
        .grid-layout { display: grid; grid-template-columns: 1fr 380px; gap: 30px; }
        @media (max-width: 900px) { .grid-layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include '../includes/header_petugas.php'; ?>

    <main class="container">
        <?php if ($flash = $functions->getFlash()): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <span><?php echo $flash['message']; ?></span>
                <?php if (isset($_SESSION['last_transaction'])): ?>
                    <a href="cetak-struk.php?id=<?php echo $_SESSION['last_transaction']; ?>" class="btn-sm" style="color: inherit; font-weight: 700;">CETAK STRUK</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <header style="margin-bottom: 30px;">
            <h1 style="font-size: 34px; font-weight: 700; letter-spacing: -1px;">Transaksi Parkir</h1>
            <p style="color: var(--apple-gray); margin-top: 5px;">Kelola kendaraan masuk dan keluar dengan efisien.</p>
        </header>

        <div class="tab-nav">
            <a href="transaksi.php?action=masuk" class="tab-link <?php echo $action == 'masuk' ? 'active' : ''; ?>">Registrasi Masuk</a>
            <a href="transaksi.php?action=keluar" class="tab-link <?php echo $action == 'keluar' ? 'active' : ''; ?>">Proses Keluar</a>
        </div>

        <div class="grid-layout">
            <div class="left-content">
                <div class="apple-card">
                    <h2 class="card-header-title">Daftar Transaksi Aktif</h2>
                    <div style="overflow-x: auto;">
                        <table class="apple-table">
                            <thead>
                                <tr>
                                    <th>NO PLAT</th>
                                    <th>JENIS</th>
                                    <th>AREA</th>
                                    <th>WAKTU MASUK</th>
                                    <th>AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($activeTransactions)): ?>
                                    <tr><td colspan="5" style="text-align: center; color: var(--apple-gray);">Tidak ada kendaraan terparkir.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($activeTransactions as $trans): ?>
                                    <tr>
                                        <td><span class="badge-plat"><?php echo $trans['no_plat']; ?></span></td>
                                        <td><?php echo $trans['jenis_kendaraan']; ?></td>
                                        <td><strong><?php echo $trans['nama_area']; ?></strong></td>
                                        <td style="color: var(--apple-gray);"><?php echo date('H:i', strtotime($trans['waktu_masuk'])); ?></td>
                                        <td>
                                            <button onclick="copyToExit('<?php echo $trans['kode_transaksi']; ?>')" style="border:none; background:none; color:var(--apple-blue); font-weight:600; cursor:pointer;">Pilih</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="right-content">
                <div class="apple-card">
                    <h2 class="card-header-title"><?php echo $action == 'masuk' ? 'Input Masuk' : 'Input Keluar'; ?></h2>
                    <form method="POST">
                        <input type="hidden" name="transaction_type" value="<?php echo $action; ?>">
                        
                        <?php if ($action == 'masuk'): ?>
                            <div class="form-group">
                                <label class="form-label">Nomor Plat</label>
                                <input type="text" name="no_plat" class="form-control" placeholder="B 1234 ABC" required style="text-transform: uppercase;">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Jenis Kendaraan</label>
                                <select name="jenis_kendaraan" class="form-control" required>
                                    <option value="">Pilih Jenis</option>
                                    <?php foreach ($jenisList as $jenis): ?>
                                        <option value="<?php echo $jenis['jenis_kendaraan']; ?>"><?php echo $jenis['jenis_kendaraan']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Area Parkir</label>
                                <select name="area_id" class="form-control" required>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area['id']; ?>">
                                            <?php echo $area['nama_area']; ?> (Sisa: <?php echo $area['tersedia']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label class="form-label">Kode Transaksi / Plat</label>
                                <input type="text" id="kode_keluar" name="kode_transaksi" class="form-control" placeholder="Masukkan kode..." required>
                                <small style="color: var(--apple-gray); margin-top: 8px; display: block;">Masukkan kode yang tertera di struk masuk.</small>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn-apple">
                            <?php echo $action == 'masuk' ? 'Proses Registrasi' : 'Proses Pembayaran'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        function copyToExit(kode) {
            window.location.href = "transaksi.php?action=keluar&kode=" + kode;
        }

        // Auto fill if kode exists in URL
        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('kode') && document.getElementById('kode_keluar')) {
                document.getElementById('kode_keluar').value = urlParams.get('kode');
            }
        }
    </script>
</body>
</html>