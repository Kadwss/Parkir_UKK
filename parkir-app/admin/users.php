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

// Handle CRUD operations (Logika tetap dipertahankan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $username = $functions->sanitize($_POST['username']);
            $password = $_POST['password'];
            $nama_lengkap = $functions->sanitize($_POST['nama_lengkap']);
            $email = $functions->sanitize($_POST['email']);
            $level = $_POST['level'];
            
            $checkSql = "SELECT id FROM users WHERE username = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->execute([$username]);
            
            if ($checkStmt->fetch()) {
                $functions->setFlash('error', 'Username sudah terdaftar');
            } else {
                $hashedPassword = $functions->hashPassword($password);
                $sql = "INSERT INTO users (username, password, nama_lengkap, email, level) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$username, $hashedPassword, $nama_lengkap, $email, $level])) {
                    $functions->logActivity($userData['id'], "Menambah user: $username");
                    $functions->setFlash('success', 'User berhasil ditambahkan');
                }
            }
            break;
            
        case 'update':
            $id = $_POST['id'];
            $nama_lengkap = $functions->sanitize($_POST['nama_lengkap']);
            $email = $functions->sanitize($_POST['email']);
            $level = $_POST['level'];
            $status = $_POST['status'];
            
            $sql = "UPDATE users SET nama_lengkap = ?, email = ?, level = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$nama_lengkap, $email, $level, $status, $id])) {
                $functions->logActivity($userData['id'], "Mengupdate user ID: $id");
                $functions->setFlash('success', 'User berhasil diupdate');
            }
            break;
            
        case 'delete':
            $id = $_POST['id'];
            if ($id == $userData['id']) {
                $functions->setFlash('error', 'Tidak dapat menghapus akun sendiri');
            } else {
                $sql = "DELETE FROM users WHERE id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$id])) {
                    $functions->logActivity($userData['id'], "Menghapus user ID: $id");
                    $functions->setFlash('success', 'User berhasil dihapus');
                }
            }
            break;
            
        case 'reset_password':
            $id = $_POST['id'];
            $new_password = $_POST['new_password'];
            $hashedPassword = $functions->hashPassword($new_password);
            $sql = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$hashedPassword, $id])) {
                $functions->logActivity($userData['id'], "Reset password user ID: $id");
                $functions->setFlash('success', 'Password berhasil direset');
            }
            break;
    }
    header('Location: users.php');
    exit();
}

// Get all users
$sql = "SELECT * FROM users ORDER BY created_at DESC";
$stmt = $conn->query($sql);
$users = $stmt->fetchAll();

// Stats calculation
$totalUsers = count($users);
$activeUsers = 0;
$adminCount = 0;
foreach ($users as $user) {
    if ($user['status'] == 'aktif') $activeUsers++;
    if ($user['level'] == 'admin') $adminCount++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management User - Smart Parking</title>
    <style>
        :root {
            --apple-bg: #f5f5f7;
            --apple-card: #ffffff;
            --apple-blue: #0071e3;
            --apple-red: #ff3b30;
            --apple-green: #34c759;
            --apple-text: #1d1d1f;
            --apple-secondary-text: #86868b;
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

        /* Stats Grid */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px; margin-bottom: 32px;
        }
        .stat-card {
            background: var(--apple-card); padding: 24px; border-radius: var(--radius);
            box-shadow: 0 8px 30px rgba(0,0,0,0.03);
            border: 1px solid rgba(0,0,0,0.01);
            display: flex; flex-direction: column;
        }
        .stat-card h3 { font-size: 28px; font-weight: 700; margin-bottom: 4px; color: var(--apple-blue); }
        .stat-card p { color: var(--apple-secondary-text); font-size: 14px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Buttons */
        .btn {
            padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 600;
            cursor: pointer; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); border: none; 
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-primary { background: var(--apple-blue); color: white; }
        .btn-primary:hover { transform: scale(1.02); background: #0077ed; box-shadow: 0 4px 12px rgba(0,113,227,0.3); }
        .btn-outline { background: #f2f2f7; color: var(--apple-text); border: 1px solid transparent; }
        .btn-outline:hover { background: #e5e5ea; }
        .btn-danger { background: rgba(255, 59, 48, 0.1); color: var(--apple-red); }
        .btn-danger:hover { background: var(--apple-red); color: white; }

        /* Card & Controls */
        .card {
            background: var(--apple-card); border-radius: var(--radius);
            padding: 30px; box-shadow: 0 8px 30px rgba(0,0,0,0.03); margin-bottom: 24px;
        }
        .filter-header {
            display: flex; justify-content: space-between; align-items: center; 
            margin-bottom: 24px; flex-wrap: wrap; gap: 16px;
        }
        .filter-controls { display: flex; gap: 12px; flex-grow: 1; max-width: 600px; }
        
        .form-control {
            width: 100%; padding: 12px 16px; border-radius: 12px;
            border: 1px solid #e5e5ea; background: #fbfbfd;
            font-family: inherit; font-size: 14px; transition: all 0.2s;
        }
        .form-control:focus { border-color: var(--apple-blue); outline: none; background: #fff; box-shadow: 0 0 0 4px rgba(0,113,227,0.1); }

        /* Table Design */
        .table-container { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; text-align: left; }
        .table th {
            padding: 16px 12px; font-size: 11px; text-transform: uppercase;
            color: var(--apple-secondary-text); border-bottom: 1px solid #f2f2f7; font-weight: 700; letter-spacing: 1px;
        }
        .table td { padding: 16px 12px; font-size: 14px; border-bottom: 1px solid #f2f2f7; vertical-align: middle; }
        
        /* User Profile/Avatar Inisial */
        .user-info-cell { display: flex; align-items: center; gap: 12px; }
        .avatar-inisial {
            width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, var(--apple-blue), #5e5ce6);
            color: white; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 16px; flex-shrink: 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .avatar-inisial.petugas { background: linear-gradient(135deg, #34c759, #30b0c7); }
        .avatar-inisial.owner { background: linear-gradient(135deg, #ff9500, #ff3b30); }

        .status-pill {
            padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600;
        }
        .status-aktif { background: rgba(52, 199, 89, 0.12); color: #248a3d; }
        .status-nonaktif { background: rgba(255, 59, 48, 0.12); color: #d32f2f; }

        .level-badge { font-weight: 600; color: var(--apple-secondary-text); font-size: 12px; background: #f2f2f7; padding: 2px 8px; border-radius: 6px; }

        /* Modal Design */
        .modal {
            position: fixed; inset: 0; background: rgba(0,0,0,0.4);
            backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
            display: none; align-items: center; justify-content: center; z-index: 2000; padding: 24px;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white; border-radius: 28px; width: 100%; max-width: 480px;
            padding: 32px; box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
    <?php include '../includes/header_admin.php'; ?>
    
    <main>
        <div class="page-header">
            <h1>Management User</h1>
            <button class="btn btn-primary" onclick="openModal('createUserModal')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah User
            </button>
        </div>

        <?php $flash = $functions->getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <span><?php echo htmlspecialchars($flash['message']); ?></span>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <p>Total Pengguna</p>
                <h3><?php echo $totalUsers; ?></h3>
            </div>
            <div class="stat-card">
                <p>User Aktif</p>
                <h3 style="color: var(--apple-green);"><?php echo $activeUsers; ?></h3>
            </div>
            <div class="stat-card">
                <p>Administrator</p>
                <h3><?php echo $adminCount; ?></h3>
            </div>
        </div>

        <div class="card">
            <div class="filter-header">
                <div class="filter-controls">
                    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama atau username...">
                    <select id="levelFilter" class="form-control" style="width: 180px;">
                        <option value="">Semua Level</option>
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="owner">Owner</option>
                    </select>
                </div>
                <button onclick="exportToCSV()" class="btn btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Export
                </button>
            </div>

            <div class="table-container">
                <table class="table" id="usersTable">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Level</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): 
                            // Mengambil inisial dari Nama Lengkap
                            $namaArr = explode(' ', $user['nama_lengkap']);
                            $inisial = strtoupper(substr($namaArr[0], 0, 1));
                            if (count($namaArr) > 1) {
                                $inisial .= strtoupper(substr($namaArr[1], 0, 1));
                            }
                            // Class avatar berdasarkan level
                            $avatarClass = strtolower($user['level']);
                        ?>
                        <tr data-level="<?php echo $user['level']; ?>" data-status="<?php echo $user['status']; ?>">
                            <td>
                                <div class="user-info-cell">
                                    <div class="avatar-inisial <?php echo $avatarClass; ?>">
                                        <?php echo $inisial; ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--apple-text);"><?php echo htmlspecialchars($user['nama_lengkap']); ?></div>
                                        <div style="font-size: 13px; color: var(--apple-secondary-text);">@<?php echo htmlspecialchars($user['username']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="color: var(--apple-secondary-text); font-weight: 400;"><?php echo htmlspecialchars($user['email'] ?: '-'); ?></td>
                            <td><span class="level-badge"><?php echo strtoupper($user['level']); ?></span></td>
                            <td>
                                <span class="status-pill status-<?php echo $user['status']; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px;">
                                    <button class="btn btn-outline" style="padding: 6px 12px; font-size: 12px;" 
                                        onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">Edit</button>
                                    <button class="btn btn-outline" style="padding: 6px 12px; font-size: 12px;"
                                        onclick="resetPwd(<?php echo $user['id']; ?>, '<?php echo $user['username']; ?>')">Reset</button>
                                    <?php if($user['id'] != $userData['id']): ?>
                                        <button class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;"
                                            onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo $user['username']; ?>')">Hapus</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="createUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2>Tambah User Baru</h2></div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Username</label>
                    <input type="text" name="username" class="form-control" required placeholder="Ex: johndoe">
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 karakter">
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" required placeholder="Ex: John Doe">
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Level</label>
                    <select name="level" class="form-control" required>
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="owner">Owner</option>
                    </select>
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
                    <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('createUserModal')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan User</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2>Edit User</h2></div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Level</label>
                    <select name="level" id="edit_level" class="form-control">
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="owner">Owner</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
                    <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('editUserModal')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <form id="deleteForm" method="POST" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id_val">
    </form>

    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }

        function editUser(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_nama').value = user.nama_lengkap;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_level').value = user.level;
            document.getElementById('edit_status').value = user.status;
            openModal('editUserModal');
        }

        function confirmDelete(id, name) {
            if(confirm('Apakah Anda yakin ingin menghapus user ' + name + '?')) {
                document.getElementById('delete_id_val').value = id;
                document.getElementById('deleteForm').submit();
            }
        }

        function resetPwd(id, name) {
            const newPwd = prompt('Masukkan password baru untuk ' + name + ' (min 6 karakter):');
            if (newPwd && newPwd.length >= 6) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id" value="${id}">
                    <input type="hidden" name="new_password" value="${newPwd}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        const searchInput = document.getElementById('searchInput');
        const levelFilter = document.getElementById('levelFilter');
        
        function filter() {
            const val = searchInput.value.toLowerCase();
            const level = levelFilter.value;
            document.querySelectorAll('#usersTable tbody tr').forEach(tr => {
                const text = tr.innerText.toLowerCase();
                const trLevel = tr.getAttribute('data-level');
                const matchSearch = text.includes(val);
                const matchLevel = !level || trLevel === level;
                tr.style.display = (matchSearch && matchLevel) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filter);
        levelFilter.addEventListener('change', filter);

        function exportToCSV() {
            let csv = 'Nama,Username,Email,Level,Status\n';
            document.querySelectorAll('#usersTable tbody tr').forEach(tr => {
                if(tr.style.display !== 'none') {
                    const cells = tr.querySelectorAll('td');
                    csv += `"${cells[0].querySelector('div').innerText}","${cells[0].querySelectorAll('div')[1].innerText}","${cells[1].innerText}","${cells[2].innerText}","${cells[3].innerText}"\n`;
                }
            });
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('href', url);
            a.setAttribute('download', 'users_smartparking.csv');
            a.click();
        }
    </script>
</body>
</html>