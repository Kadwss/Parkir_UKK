<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// Cek login dan level
if (!$auth->isLoggedIn() || !$auth->checkLevel('petugas')) {
    $functions->redirect('../login.php');
}

$userData = $auth->getUserData();

// Database connection
$db = new Database();
$conn = $db->getConnection();

// Get transaction ID from URL or session
$transaction_id = $_GET['id'] ?? ($_SESSION['last_transaction'] ?? 0);

if (!$transaction_id) {
    $functions->setFlash('error', 'Tidak ada transaksi untuk dicetak');
    $functions->redirect('transaksi.php');
}

// Get transaction details
$sql = "SELECT t.*, k.no_plat, k.jenis_kendaraan, k.merk, k.warna, k.pemilik,
               a.nama_area, a.kode_area, u.nama_lengkap as petugas_nama
        FROM transaksi t
        JOIN kendaraan k ON t.kendaraan_id = k.id
        JOIN area_parkir a ON t.area_id = a.id
        JOIN users u ON t.petugas_id = u.id
        WHERE t.id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$transaction_id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    $functions->setFlash('error', 'Transaksi tidak ditemukan');
    $functions->redirect('transaksi.php');
}

// Handle print request (Fitur tetap dipertahankan)
if (isset($_GET['print'])) {
    $this->generateReceipt($transaction, $userData);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struk - Smart Parking</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-card: #ffffff;
            --apple-text: #1d1d1f;
            --apple-gray: #86868b;
            --apple-blue: #0071e3;
            --apple-border: rgba(0,0,0,0.1);
        }

        body {
            background-color: var(--apple-bg);
            color: var(--apple-text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Apple-style Card */
        .apple-card {
            background: var(--apple-card);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.02);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.5px;
            margin: 0;
        }

        /* Receipt Visual Style */
        .receipt-preview-box {
            background: #fbfbfd;
            border-radius: 20px;
            padding: 40px;
            display: flex;
            justify-content: center;
            border: 1px solid var(--apple-border);
        }

        .receipt-container {
            width: 100%;
            max-width: 350px;
            background: white;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            border-radius: 4px; /* Tetap kotak seperti kertas struk */
            font-family: 'Courier New', Courier, monospace;
            position: relative;
        }

        /* Tepi kertas bergerigi (Zigzag edge) */
        .receipt-container::after {
            content: "";
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100%;
            height: 10px;
            background: linear-gradient(-45deg, transparent 5px, white 5px), 
                        linear-gradient(45deg, transparent 5px, white 5px);
            background-size: 10px 10px;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px dashed #000;
            padding-bottom: 15px;
        }

        .receipt-header h1 { font-size: 18px; margin: 0; font-weight: 800; }
        .receipt-header p { font-size: 11px; margin: 3px 0; color: #333; }

        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
            font-size: 12px;
        }

        .receipt-divider {
            border-top: 1px dashed #ccc;
            margin: 12px 0;
        }

        .receipt-total {
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            padding: 10px 0;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }

        .qr-placeholder {
            text-align: center;
            margin: 20px 0;
        }

        .qr-box {
            display: inline-block;
            padding: 8px;
            background: #fff;
            border: 1px solid #eee;
        }

        /* Button Actions */
        .print-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-top: 40px;
        }

        .apple-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 24px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            gap: 8px;
            border: none;
        }

        .btn-primary {
            background-color: var(--apple-blue);
            color: white;
        }

        .btn-primary:hover { background-color: #0077ed; transform: scale(1.02); }

        .btn-secondary {
            background-color: #e8e8ed;
            color: var(--apple-text);
        }

        .btn-secondary:hover { background-color: #d2d2d7; }

        .btn-back {
            color: var(--apple-blue);
            font-weight: 500;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        @media print {
            body { background: white; }
            .main-header, .print-actions, .btn-back, .card-header, .apple-card { box-shadow: none; border: none; }
            .main-header, .print-actions, .btn-back, .card-header { display: none !important; }
            .container { padding: 0; margin: 0; width: 100%; }
            .apple-card { padding: 0; }
            .receipt-preview-box { background: none; border: none; padding: 0; }
            .receipt-container { box-shadow: none; border: none; width: 100%; max-width: 100%; }
            .receipt-container::after { display: none; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header_petugas.php'; ?>
    
    <main class="container">
        <div class="apple-card">
            <div class="card-header">
                <h2 class="page-title">Cetak Struk</h2>
                <a href="transaksi.php" class="btn-back">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    Kembali
                </a>
            </div>
            
            <div class="receipt-preview-box">
                <div class="receipt-container">
                    <div class="receipt-header">
                        <h1>SMART PARKING</h1>
                        <p>Kenyamanan & Keamanan Terjaga</p>
                        <p>Jl. Contoh No. 123, Jakarta</p>
                        <p>Telp: (021) 123-4567</p>
                    </div>
                    
                    <div class="receipt-details">
                        <div class="receipt-item">
                            <span style="font-weight:bold">ID:</span>
                            <span>#<?php echo $transaction['kode_transaksi']; ?></span>
                        </div>
                        <div class="receipt-item">
                            <span>Waktu:</span>
                            <span><?php echo date('d/m/y H:i', strtotime($transaction['waktu_masuk'])); ?></span>
                        </div>
                        
                        <div class="receipt-divider"></div>
                        
                        <div class="receipt-item">
                            <span>No. Plat:</span>
                            <span style="font-weight:bold"><?php echo strtoupper($transaction['no_plat']); ?></span>
                        </div>
                        <div class="receipt-item">
                            <span>Jenis:</span>
                            <span><?php echo $transaction['jenis_kendaraan']; ?></span>
                        </div>
                        <div class="receipt-item">
                            <span>Area:</span>
                            <span><?php echo $transaction['nama_area']; ?></span>
                        </div>
                        
                        <?php if ($transaction['status'] == 'keluar'): ?>
                            <div class="receipt-divider"></div>
                            <div class="receipt-item">
                                <span>Waktu Keluar:</span>
                                <span><?php echo date('H:i', strtotime($transaction['waktu_keluar'])); ?></span>
                            </div>
                            <div class="receipt-item">
                                <span>Durasi:</span>
                                <span><?php echo $transaction['durasi_jam']; ?> Jam</span>
                            </div>
                            
                            <div class="receipt-total">
                                RP <?php echo number_format($transaction['total_biaya']); ?>
                            </div>
                        <?php else: ?>
                            <div class="receipt-total" style="font-size: 16px;">
                                STATUS: MASUK
                            </div>
                        <?php endif; ?>
                        
                        <div class="receipt-divider"></div>
                        
                        <div class="receipt-item">
                            <span>Petugas:</span>
                            <span><?php echo explode(' ', $transaction['petugas_nama'])[0]; ?></span>
                        </div>
                    </div>
                    
                    <div class="qr-placeholder">
                        <div class="qr-box">
                            <div style="width: 120px; height: 120px; background: #000; display: flex; align-items: center; justify-content: center; padding: 5px;">
                                <div style="width: 100%; height: 100%; background: #fff; display: flex; align-items: center; justify-content: center; flex-wrap: wrap;">
                                    <?php for($i=0; $i<16; $i++): ?>
                                        <div style="width: 25%; height: 25%; background: <?php echo (rand(0,1) ? '#000' : '#fff'); ?>;"></div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <p style="font-size: 9px; margin-top: 8px; letter-spacing: 1px;"><?php echo $transaction['kode_transaksi']; ?></p>
                    </div>

                    <div style="text-align: center; font-size: 9px; line-height: 1.4;">
                        <p>Terima kasih atas kunjungan Anda</p>
                        <p>Jangan meninggalkan barang berharga</p>
                    </div>
                </div>
            </div>
            
            <div class="print-actions">
                <button onclick="window.print()" class="apple-btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    Cetak Struk
                </button>
                
                <button onclick="downloadReceipt()" class="apple-btn btn-secondary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Download PDF
                </button>
                
                <button onclick="sendReceipt()" class="apple-btn btn-secondary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    Kirim Email
                </button>
            </div>
        </div>
    </main>
    
    <script>
    function downloadReceipt() {
        alert('Fitur download PDF sedang diproses menggunakan sistem cloud.');
    }
    
    function sendReceipt() {
        const email = prompt('Masukkan alamat email tujuan:');
        if (email) {
            fetch('../api/send_receipt.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    transaction_id: <?php echo $transaction_id; ?>,
                    email: email
                })
            })
            .then(response => response.json())
            .then(data => {
                alert(data.success ? 'Struk terkirim ke ' + email : 'Gagal: ' + data.message);
            })
            .catch(error => alert('Terjadi kesalahan koneksi.'));
        }
    }
    
    // Auto-print support
    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('autoprint')) {
            setTimeout(() => window.print(), 800);
        }
    });
    </script>
    <script src="../js/script.js"></script>
</body>
</html>