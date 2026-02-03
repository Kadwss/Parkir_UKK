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

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $jenis_kendaraan = $functions->sanitize($_POST['jenis_kendaraan']);
            $jam_pertama = $_POST['jam_pertama'];
            $per_jam_berikutnya = $_POST['per_jam_berikutnya'];
            $per_hari = $_POST['per_hari'] ?? 0;
            
            $sql = "INSERT INTO tarif_parkir (jenis_kendaraan, jam_pertama, per_jam_berikutnya, per_hari) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$jenis_kendaraan, $jam_pertama, $per_jam_berikutnya, $per_hari])) {
                $functions->logActivity($userData['id'], "Menambah tarif: $jenis_kendaraan");
                $functions->setFlash('success', 'Tarif berhasil ditambahkan');
            }
            break;
            
        case 'update':
            $id = $_POST['id'];
            $jenis_kendaraan = $functions->sanitize($_POST['jenis_kendaraan']);
            $jam_pertama = $_POST['jam_pertama'];
            $per_jam_berikutnya = $_POST['per_jam_berikutnya'];
            $per_hari = $_POST['per_hari'] ?? 0;
            $status = $_POST['status'];
            
            $sql = "UPDATE tarif_parkir SET jenis_kendaraan = ?, jam_pertama = ?, per_jam_berikutnya = ?, per_hari = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$jenis_kendaraan, $jam_pertama, $per_jam_berikutnya, $per_hari, $status, $id])) {
                $functions->logActivity($userData['id'], "Mengupdate tarif ID: $id");
                $functions->setFlash('success', 'Tarif berhasil diupdate');
            }
            break;
            
        case 'delete':
            $id = $_POST['id'];
            $checkSql = "SELECT COUNT(*) as count FROM transaksi WHERE tarif_jam_pertama IS NOT NULL";
            $result = $conn->query($checkSql)->fetch();
            
            if ($result['count'] > 0) {
                $functions->setFlash('error', 'Tarif sedang digunakan dalam transaksi');
            } else {
                $sql = "DELETE FROM tarif_parkir WHERE id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$id])) {
                    $functions->logActivity($userData['id'], "Menghapus tarif ID: $id");
                    $functions->setFlash('success', 'Tarif berhasil dihapus');
                }
            }
            break;
    }
    header('Location: tarif.php');
    exit();
}

$tarifs = $conn->query("SELECT * FROM tarif_parkir ORDER BY jenis_kendaraan")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Parkir - Smart Parking</title>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-card: #ffffff;
            --apple-blue: #0071e3;
            --apple-red: #ff3b30;
            --apple-green: #34c759;
            --apple-text: #1d1d1f;
            --apple-secondary: #86868b;
            --apple-gray: #d2d2d7;
            --radius: 20px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-font-smoothing: antialiased; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Segoe UI", sans-serif;
            background-color: var(--apple-bg);
            color: var(--apple-text);
            line-height: 1.5;
        }

        main {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 24px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        
        h1 { 
            font-size: 32px; 
            font-weight: 700; 
            letter-spacing: -0.8px; 
        }

        .stats-grid {
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px; 
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--apple-card); 
            padding: 24px; 
            border-radius: var(--radius);
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid rgba(0,0,0,0.02);
        }

        .stat-info p { color: var(--apple-secondary); font-size: 14px; font-weight: 500; margin-bottom: 4px; }
        .stat-info h3 { font-size: 26px; font-weight: 700; }

        .card {
            background: var(--apple-card); 
            border-radius: var(--radius);
            padding: 30px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid rgba(0,0,0,0.02);
        }

        .btn {
            padding: 10px 20px; 
            border-radius: 12px; 
            font-size: 14px; 
            font-weight: 600;
            border: none; 
            cursor: pointer; 
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-decoration: none;
        }
        
        .btn-primary { background: var(--apple-blue); color: white; }
        .btn-primary:hover { opacity: 0.9; transform: scale(1.02); }
        .btn-outline { background: #f2f2f7; color: var(--apple-text); }
        .btn-outline:hover { background: #e5e5ea; }
        .btn-danger { background: rgba(255, 59, 48, 0.1); color: var(--apple-red); }
        .btn-danger:hover { background: var(--apple-red); color: white; }

        .table-container { overflow-x: auto; }
        
        .table { width: 100%; border-collapse: collapse; text-align: left; }
        .table th {
            padding: 16px 15px; 
            font-size: 12px; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--apple-secondary); 
            border-bottom: 1px solid #f2f2f7;
            font-weight: 600;
        }
        .table td { 
            padding: 20px 15px; 
            border-bottom: 1px solid #f2f2f7; 
            font-size: 15px; 
        }

        .status-pill {
            padding: 6px 12px; 
            border-radius: 20px; 
            font-size: 12px; 
            font-weight: 600;
        }
        .status-aktif { background: rgba(52, 199, 89, 0.12); color: #248a3d; }
        .status-nonaktif { background: rgba(255, 59, 48, 0.12); color: #d32f2f; }

        .modal {
            position: fixed; inset: 0; 
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(20px); 
            -webkit-backdrop-filter: blur(20px);
            display: none; 
            align-items: center;
            justify-content: center; 
            z-index: 2000;
            padding: 20px;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white; 
            border-radius: 28px; 
            padding: 32px;
            width: 100%; 
            max-width: 480px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 8px; }
        .form-control {
            width: 100%; 
            padding: 12px 16px; 
            border-radius: 12px;
            border: 1px solid #e5e5ea; 
            background: #fbfbfd;
            font-size: 15px; 
            outline: none;
            transition: all 0.2s;
        }
        .form-control:focus { border-color: var(--apple-blue); background: #fff; }

        .alert {
            padding: 16px 20px; 
            border-radius: 16px; 
            margin-bottom: 30px; 
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        .alert-success { background: #eafaf1; color: #1b7a2e; border: 1px solid #d4efdf; }
        .alert-error { background: #fef1f1; color: #d32f2f; border: 1px solid #fadbd8; }

        @media print { 
            body { background: white; }
            main { margin: 0; padding: 0; max-width: 100%; }
            .page-header, .btn, .nav-links, .main-header, .stat-card { display: none !important; } 
            .card { box-shadow: none; border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header_admin.php'; ?>
    
    <main>
        <div class="page-header">
            <h1>Tarif Parkir</h1>
            <div style="display: flex; gap: 12px;">
                <button class="btn btn-outline" onclick="window.print()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    Print
                </button>
                <button class="btn btn-primary" onclick="openModal('createModal')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    Tambah Tarif
                </button>
            </div>
        </div>

        <?php $flash = $functions->getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <p>Total Jenis</p>
                    <h3><?php echo count($tarifs); ?></h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <p>Avg. Jam Pertama</p>
                    <h3>
                        <?php 
                        $avg = count($tarifs) > 0 ? array_sum(array_column($tarifs, 'jam_pertama')) / count($tarifs) : 0;
                        echo "Rp " . number_format($avg, 0, ',', '.');
                        ?>
                    </h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <p>Tarif Aktif</p>
                    <h3 style="color: var(--apple-green);">
                        <?php echo count(array_filter($tarifs, fn($t) => $t['status'] == 'aktif')); ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <input type="text" id="tableSearch" class="form-control" placeholder="Cari jenis kendaraan..." style="max-width: 320px;">
            </div>
            
            <div class="table-container">
                <table class="table" id="tarifTable">
                    <thead>
                        <tr>
                            <th>Jenis Kendaraan</th>
                            <th>Jam Pertama</th>
                            <th>Jam Berikutnya</th>
                            <th>Per Hari</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tarifs as $t): ?>
                        <tr>
                            <td style="font-weight: 600; color: var(--apple-text);"><?php echo htmlspecialchars($t['jenis_kendaraan']); ?></td>
                            <td><?php echo $functions->formatCurrency($t['jam_pertama']); ?></td>
                            <td><?php echo $functions->formatCurrency($t['per_jam_berikutnya']); ?></td>
                            <td><?php echo $t['per_hari'] > 0 ? $functions->formatCurrency($t['per_hari']) : '<span style="color: var(--apple-secondary)">-</span>'; ?></td>
                            <td>
                                <span class="status-pill status-<?php echo $t['status']; ?>">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px;">
                                    <button class="btn btn-outline" style="padding: 6px 12px; font-size: 13px;" 
                                            onclick="editTarif(<?php echo htmlspecialchars(json_encode($t)); ?>)">Edit</button>
                                    <button class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;"
                                            onclick="deleteTarif(<?php echo $t['id']; ?>, '<?php echo $t['jenis_kendaraan']; ?>')">Hapus</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div class="modal" id="createModal">
        <div class="modal-content">
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px;">Tambah Tarif</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label class="form-label">Jenis Kendaraan</label>
                    <input type="text" name="jenis_kendaraan" class="form-control" placeholder="Contoh: Bus" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Jam Pertama (Rp)</label>
                    <input type="number" name="jam_pertama" class="form-control" required placeholder="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Jam Berikutnya (Rp)</label>
                    <input type="number" name="per_jam_berikutnya" class="form-control" required placeholder="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Per Hari (Rp) - Opsional</label>
                    <input type="number" name="per_hari" class="form-control" placeholder="0">
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
                    <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('createModal')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="editModal">
        <div class="modal-content">
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px;">Edit Tarif</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label class="form-label">Jenis Kendaraan</label>
                    <input type="text" name="jenis_kendaraan" id="edit_jenis" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Jam Pertama (Rp)</label>
                    <input type="number" name="jam_pertama" id="edit_jam1" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Jam Berikutnya (Rp)</label>
                    <input type="number" name="per_jam_berikutnya" id="edit_jam_next" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
                    <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('editModal')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }

        function editTarif(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_jenis').value = data.jenis_kendaraan;
            document.getElementById('edit_jam1').value = data.jam_pertama;
            document.getElementById('edit_jam_next').value = data.per_jam_berikutnya;
            document.getElementById('edit_status').value = data.status;
            openModal('editModal');
        }

        function deleteTarif(id, name) {
            if(confirm('Hapus tarif untuk ' + name + '?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        document.getElementById('tableSearch').addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tarifTable tbody tr');
            rows.forEach(row => {
                const text = row.cells[0].textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    </script>
</body>
</html>