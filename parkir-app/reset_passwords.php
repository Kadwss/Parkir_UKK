<?php
// File: reset_passwords.php
echo "<h2>Reset Passwords to '123456'</h2>";

// Database connection
$host = 'localhost';
$dbname = 'parkir_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Generate hash for password '123456'
    $password_hash = password_hash('123456', PASSWORD_BCRYPT);
    
    // Update all users
    $sql = "UPDATE users SET password = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$password_hash]);
    
    echo "<p style='color: green;'>✓ Semua password direset ke '123456'</p>";
    echo "<p>Hash: $password_hash</p>";
    
    // Show updated users
    $sql = "SELECT id, username, password, level FROM users";
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll();
    
    echo "<h3>Updated Users:</h3>";
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Username</th><th>Password Hash</th><th>Level</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td style='font-size: 10px;'>{$user['password']}</td>";
        echo "<td>{$user['level']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<h3>Test Login:</h3>
<p>Gunakan username dan password '123456' untuk semua akun.</p>
<p><a href="login_fixed.php">Go to Login Page</a></p>