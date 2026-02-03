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

// Handle CRUD operations (Logika tetap sama)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $kode_area = strtoupper($functions->sanitize($_POST['kode_area']));
            $nama_area = $functions->sanitize($_POST['nama_area']);
            $kapasitas = (int)$_POST['kapasitas'];
            
            $checkSql = "SELECT id FROM area_parkir WHERE kode_area = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->execute([$kode_area]);
            
            if ($checkStmt->fetch()) {
                $functions->setFlash('error', 'Kode area sudah terdaftar');
            } else {
                $sql = "INSERT INTO area_parkir (kode_area, nama_area, kapasitas, tersedia) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$kode_area, $nama_area, $kapasitas, $kapasitas])) {
                    $functions->logActivity($userData['id'], "Menambah area parkir: $nama_area ($kode_area)");
                    $functions->setFlash('success', 'Area parkir berhasil ditambahkan');
                }
            }
            break;
            
        case 'update':
            $id = $_POST['id'];
            $kode_area = strtoupper($functions->sanitize($_POST['kode_area']));
            $nama_area = $functions->sanitize($_POST['nama_area']);
            $kapasitas = (int)$_POST['kapasitas'];
            $status = $_POST['status'];
            
            $currentSql = "SELECT kapasitas, tersedia FROM area_parkir WHERE id = ?";
            $currentStmt = $conn->prepare($currentSql);
            $currentStmt->execute([$id]);
            $current = $currentStmt->fetch();
            
            $selisih = $kapasitas - $current['kapasitas'];
            $new_tersedia = max(0, $current['tersedia'] + $selisih);
            
            $sql = "UPDATE area_parkir SET kode_area = ?, nama_area = ?, kapasitas = ?, tersedia = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$kode_area, $nama_area, $kapasitas, $new_tersedia, $status, $id])) {
                $functions->logActivity($userData['id'], "Mengupdate area parkir ID: $id");
                $functions->setFlash('success', 'Area parkir berhasil diupdate');
            }
            break;
            
        case 'delete':
            $id = $_POST['id'];
            $checkSql = "SELECT COUNT(*) as count FROM transaksi WHERE area_id = ? AND status = 'masuk'";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->execute([$id]);
            $result = $checkStmt->fetch();
            
            if ($result['count'] > 0) {
                $functions->setFlash('error', 'Area parkir masih memiliki kendaraan aktif');
            } else {
                $sql = "DELETE FROM area_parkir WHERE id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$id])) {
                    $functions->logActivity($userData['id'], "Menghapus area parkir ID: $id");
                    $functions->setFlash('success', 'Area parkir berhasil dihapus');
                }
            }
            break;
            
        case 'reset':
            $id = $_POST['id'];
            $sql = "SELECT kapasitas FROM area_parkir WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
            $area = $stmt->fetch();
            if ($area) {
                $updateSql = "UPDATE area_parkir SET tersedia = ? WHERE id = ?";
                $updateStmt = $conn->prepare($updateSql);
                if ($updateStmt->execute([$area['kapasitas'], $id])) {
                    $functions->logActivity($userData['id'], "Reset ketersediaan area ID: $id");
                    $functions->setFlash('success', 'Ketersediaan berhasil direset');
                }
            }
            break;
    }
    header('Location: area.php');
    exit();
}

$areas = $conn->query("SELECT * FROM area_parkir ORDER BY kode_area")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Area Parkir - Smart Parking</title>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-card: #ffffff;
            --apple-blue: #0071e3;
            --apple-red: #ff3b30;
            --apple-green: #34c759;
            --apple-orange: #ff9500;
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

        main { max-width: 1200px; margin: 40px auto; padding: 0 24px; }
        
        .page-header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;
        }
        
        h1 { font-size: 32px; font-weight: 700; letter-spacing: -0.8px; }

        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px; margin-bottom: 32px;
        }
        
        .stat-card {
            background: var(--apple-card); padding: 24px; border-radius: var(--radius);
            box-shadow: 0 4px 24px rgba(0,0,0,0.03); border: 1px solid rgba(0,0,0,0.01);
        }
        
        .stat-card p { color: var(--apple-secondary); font-size: 14px; font-weight: 500; margin-bottom: 4px; }
        .stat-card h3 { font-size: 26px; font-weight: 700; }

        .btn {
            padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 600;
            border: none; cursor: pointer; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
        }
        
        .btn-primary { background: var(--apple-blue); color: white; }
        .btn-primary:hover { opacity: 0.9; transform: scale(1.02); }
        .btn-outline { background: #f2f2f7; color: var(--apple-text); }
        .btn-outline:hover { background: #e5e5ea; }
        .btn-danger { background: rgba(255, 59, 48, 0.1); color: var(--apple-red); }
        .btn-danger:hover { background: var(--apple-red); color: white; }
        .btn-warning { background: rgba(255, 149, 0, 0.1); color: var(--apple-orange); }
        .btn-warning:hover { background: var(--apple-orange); color: white; }

        .card {
            background: var(--apple-card); border-radius: var(--radius);
            padding: 30px; box-shadow: 0 4px 24px rgba(0,0,0,0.03); border: 1px solid rgba(0,0,0,0.01);
        }

        .table-container { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; text-align: left; }
        .table th {
            padding: 16px 15px; font-size: 12px; text-transform: uppercase;
            letter-spacing: 0.5px; color: var(--apple-secondary); border-bottom: 1px solid #f2f2f7; font-weight: 600;
        }
        .table td { padding: 20px 15px; font-size: 15px; border-bottom: 1px solid #f2f2f7; }

        .progress-wrapper { display: flex; align-items: center; gap: 12px; width: 160px; }
        .progress-bar { height: 6px; flex: 1; background: #f2f2f7; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 10px; transition: width 0.5s ease; }

        .status-pill { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-aktif { background: rgba(52, 199, 89, 0.12); color: #248a3d; }
        .status-nonaktif { background: rgba(255, 59, 48, 0.12); color: #d32f2f; }

        .modal {
            position: fixed; inset: 0; background: rgba(0,0,0,0.4);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            display: none; align-items: center; justify-content: center; z-index: 2000; padding: 20px;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white; border-radius: 28px; padding: 32px;
            width: 100%; max-width: 480px; box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 8px; }
        .form-control {
            width: 100%; padding: 12px 16px; border-radius: 12px;
            border: 1px solid #e5e5ea; background: #fbfbfd; font-size: 15px; outline: none; transition: all 0.2s;
        }
        .form-control:focus { border-color: var(--apple-blue); background: #fff; }

        .alert { padding: 16px 20px; border-radius: 16px; margin-bottom: 30px; font-size: 14px; font-weight: 500; display: flex; align-items: center; }
        .alert-success { background: #eafaf1; color: #1b7a2e; border: 1px solid #d4efdf; }
        .alert-error { background: #fef1f1; color: #d32f2f; border: 1px solid #fadbd8; }
    </style>
</head>
<body>
    <?php include '../includes/header_admin.php'; ?>
    
    <main>
        <section class="page-header">
            <div>
                <h1>Area Parkir</h1>
                <p style="color: var(--apple-secondary); font-size: 16px; margin-top: 4px;">Konfigurasi ketersediaan slot parkir sistem.</p>
            </div>
            <button class="btn btn-primary" onclick="openModal('createAreaModal')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Area
            </button>
        </section>

        <?php $flash = $functions->getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <p>Total Area</p>
                <h3><?php echo count($areas); ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Kapasitas</p>
                <h3><?php echo number_format(array_sum(array_column($areas, 'kapasitas'))); ?></h3>
            </div>
            <div class="stat-card">
                <p>Total Tersedia</p>
                <h3 style="color: var(--apple-green);"><?php echo number_format(array_sum(array_column($areas, 'tersedia'))); ?></h3>
            </div>
        </div>

        <div class="card">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Area</th>
                            <th>Kapasitas</th>
                            <th>Tersedia</th>
                            <th>Utilitas</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($areas as $area): 
                            $terisi = $area['kapasitas'] - $area['tersedia'];
                            $persen = $area['kapasitas'] > 0 ? round(($terisi / $area['kapasitas']) * 100) : 0;
                            $color = $persen > 80 ? 'var(--apple-red)' : ($persen > 50 ? 'var(--apple-orange)' : 'var(--apple-green)');
                        ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--apple-blue);"><?php echo $area['kode_area']; ?></td>
                            <td style="font-weight: 500;"><?php echo htmlspecialchars($area['nama_area']); ?></td>
                            <td><?php echo $area['kapasitas']; ?></td>
                            <td><?php echo $area['tersedia']; ?></td>
                            <td>
                                <div class="progress-wrapper">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $persen; ?>%; background: <?php echo $color; ?>;"></div>
                                    </div>
                                    <span style="font-size: 12px; color: var(--apple-secondary); font-weight: 600;"><?php echo $persen; ?>%</span>
                                </div>
                            </td>
                            <td>
                                <span class="status-pill status-<?php echo $area['status']; ?>">
                                    <?php echo ucfirst($area['status']); ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px;">
                                    <button class="btn btn-outline" style="padding: 6px 12px; font-size: 13px;" 
                                        onclick="editArea(<?php echo htmlspecialchars(json_encode($area)); ?>)">Edit</button>
                                    <?php if ($area['tersedia'] < $area['kapasitas']): ?>
                                        <button class="btn btn-warning" style="padding: 6px 12px; font-size: 13px;"
                                            onclick="resetArea(<?php echo $area['id']; ?>, '<?php echo $area['nama_area']; ?>')">Reset</button>
                                    <?php endif; ?>
                                    <button class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;"
                                        onclick="confirmDelete(<?php echo $area['id']; ?>, '<?php echo $area['kode_area']; ?>')">Hapus</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div class="modal" id="createAreaModal">
        <div class="modal-content">
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px;">Tambah Area</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label class="form-label">Kode Area</label>
                    <input type="text" name="kode_area" class="form-control" placeholder="Contoh: A-1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Area</label>
                    <input type="text" name="nama_area" class="form-control" placeholder="Contoh: Lantai 1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kapasitas</label>
                    <input type="number" name="kapasitas" class="form-control" min="1" required placeholder="0">
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
                    <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('createAreaModal')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="editAreaModal">
        <div class="modal-content">
            <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 24px; letter-spacing: -0.5px;">Edit Area</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label class="form-label">Kode Area</label>
                    <input type="text" name="kode_area" id="edit_kode" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Area</label>
                    <input type="text" name="nama_area" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kapasitas</label>
                    <input type="number" name="kapasitas" id="edit_kapasitas" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
                    <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('editAreaModal')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }

        function editArea(area) {
            document.getElementById('edit_id').value = area.id;
            document.getElementById('edit_kode').value = area.kode_area;
            document.getElementById('edit_nama').value = area.nama_area;
            document.getElementById('edit_kapasitas').value = area.kapasitas;
            document.getElementById('edit_status').value = area.status;
            openModal('editAreaModal');
        }

        function resetArea(id, nama) {
            if(confirm('Reset ketersediaan area ' + nama + ' ke kapasitas penuh?')) {
                sendPost({ action: 'reset', id: id });
            }
        }

        function confirmDelete(id, kode) {
            if(confirm('Hapus area ' + kode + '?')) {
                sendPost({ action: 'delete', id: id });
            }
        }

        function sendPost(data) {
            const form = document.createElement('form');
            form.method = 'POST';
            for (const key in data) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = data[key];
                form.appendChild(input);
            }
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>