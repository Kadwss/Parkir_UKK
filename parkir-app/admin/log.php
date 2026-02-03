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

// Database connection
$db = new Database();
$conn = $db->getConnection();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filter
$filter_user = $_GET['user'] ?? 'all';
$filter_date = $_GET['date'] ?? '';

// Build query conditions
$conditions = [];
$params = [];

if ($filter_user != 'all') {
    $conditions[] = "l.user_id = ?";
    $params[] = $filter_user;
}

if ($filter_date) {
    $conditions[] = "DATE(l.waktu) = ?";
    $params[] = $filter_date;
}

$whereClause = $conditions ? "WHERE " . implode(' AND ', $conditions) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM log_aktifitas l $whereClause";
$countStmt = $conn->prepare($countSql);
$countStmt->execute($params);
$totalLogs = $countStmt->fetch()['total'];

// Get logs
$logsSql = "SELECT l.*, u.username, u.nama_lengkap, u.level 
           FROM log_aktifitas l 
           JOIN users u ON l.user_id = u.id 
           $whereClause 
           ORDER BY l.waktu DESC 
           LIMIT ? OFFSET ?";

$logsStmt = $conn->prepare($logsSql);
$paramsWithLimit = array_merge($params, [$limit, $offset]);
$logsStmt->execute($paramsWithLimit);
$logs = $logsStmt->fetchAll();

// Get users for filter
$usersSql = "SELECT id, username, nama_lengkap FROM users WHERE status = 'aktif' ORDER BY username";
$usersStmt = $conn->query($usersSql);
$users = $usersStmt->fetchAll();

// Calculate total pages
$totalPages = ceil($totalLogs / $limit);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktifitas - Smart Parking System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header_admin.php'; ?>
    
    <main class="dashboard">
        <div class="container">
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">Log Aktifitas Sistem</h2>
                    <button class="btn btn-outline btn-sm" onclick="clearLogs()">
                        <svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor" style="margin-right: 6px;">
                            <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        Hapus Log Lama
                    </button>
                </div>
                
                <div style="padding: var(--spacing-lg);">
                    <!-- Filter Form -->
                    <form method="GET" action="" class="filter-form">
                        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-md); margin-bottom: var(--spacing-lg);">
                            <div>
                                <label class="form-label">Pengguna</label>
                                <select name="user" class="form-control">
                                    <option value="all">Semua Pengguna</option>
                                    <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" 
                                        <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['nama_lengkap']); ?> (<?php echo htmlspecialchars($user['username']); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="date" value="<?php echo $filter_date; ?>" 
                                       class="form-control">
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary">Filter Log</button>
                            <a href="log.php" class="btn btn-outline">Reset Filter</a>
                        </div>
                    </form>
                    
                    <!-- Summary -->
                    <div class="alert alert-info">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <span>Menampilkan <?php echo number_format($totalLogs); ?> log aktifitas</span>
                    </div>
                </div>
            </div>
            
            <!-- Log Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Daftar Aktifitas</h3>
                    <div style="font-size: 14px; color: var(--gray-6);">
                        Halaman <?php echo $page; ?> dari <?php echo $totalPages; ?>
                    </div>
                </div>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Waktu</th>
                                <th>Pengguna</th>
                                <th>Level</th>
                                <th>Aktivitas</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada data log</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo $log['id']; ?></td>
                                <td>
                                    <span title="<?php echo date('Y-m-d H:i:s', strtotime($log['waktu'])); ?>">
                                        <?php echo date('d/m/Y H:i', strtotime($log['waktu'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($log['nama_lengkap']); ?></div>
                                        <div style="font-size: 12px; color: var(--gray-6);">
                                            @<?php echo htmlspecialchars($log['username']); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span style="
                                        padding: 4px 8px;
                                        border-radius: 12px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        background-color: <?php 
                                            echo $log['level'] == 'admin' ? 'var(--primary-color)' : 
                                                   ($log['level'] == 'petugas' ? 'var(--success-color)' : 'var(--warning-color)');
                                        ?>;
                                        color: white;
                                    ">
                                        <?php echo ucfirst($log['level']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="max-width: 400px; overflow: hidden; text-overflow: ellipsis;">
                                        <?php echo htmlspecialchars($log['aktivitas']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo $log['ip_address'] ?: '-'; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div style="padding: var(--spacing-md); border-top: 1px solid var(--gray-2);">
                    <div style="display: flex; justify-content: center; align-items: center; gap: var(--spacing-md);">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?><?php echo $filter_user != 'all' ? '&user=' . $filter_user : ''; ?><?php echo $filter_date ? '&date=' . $filter_date : ''; ?>" 
                           class="btn btn-outline btn-sm">
                            ← Sebelumnya
                        </a>
                        <?php endif; ?>
                        
                        <div style="display: flex; gap: 8px;">
                            <?php 
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            for ($i = $startPage; $i <= $endPage; $i++):
                            ?>
                            <a href="?page=<?php echo $i; ?><?php echo $filter_user != 'all' ? '&user=' . $filter_user : ''; ?><?php echo $filter_date ? '&date=' . $filter_date : ''; ?>" 
                               class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : 'btn-outline'; ?>">
                                <?php echo $i; ?>
                            </a>
                            <?php endfor; ?>
                        </div>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?><?php echo $filter_user != 'all' ? '&user=' . $filter_user : ''; ?><?php echo $filter_date ? '&date=' . $filter_date : ''; ?>" 
                           class="btn btn-outline btn-sm">
                            Berikutnya →
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <script>
    function clearLogs() {
        if (confirm('Hapus log aktifitas yang lebih dari 30 hari?')) {
            fetch('../api/clear_logs.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Log lama berhasil dihapus');
                        location.reload();
                    } else {
                        alert('Gagal menghapus log: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan');
                });
        }
    }
    
    // Auto-refresh logs every 30 seconds
    setInterval(() => {
        fetch(window.location.href)
            .then(response => response.text())
            .then(html => {
                // Could update the table without full page reload
                console.log('Logs refreshed');
            });
    }, 30000);
    </script>
    
    <script src="../js/script.js"></script>
</body>
</html>