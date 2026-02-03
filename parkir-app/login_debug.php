<?php
// File: login_debug.php
session_start();

// Database connection langsung
$host = 'localhost';
$dbname = 'parkir_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Debug: Tampilkan semua user dan password
$sql = "SELECT id, username, password, level FROM users";
$stmt = $pdo->query($sql);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Debug User Accounts</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Username</th><th>Password Hash</th><th>Level</th></tr>";
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>{$user['id']}</td>";
    echo "<td>{$user['username']}</td>";
    echo "<td>{$user['password']}</td>";
    echo "<td>{$user['level']}</td>";
    echo "</tr>";
}
echo "</table>";

// Test password verification
echo "<h2>Test Password Verification</h2>";
echo "<form method='POST'>";
echo "Username: <input type='text' name='debug_username'><br>";
echo "Password: <input type='password' name='debug_password'><br>";
echo "<input type='submit' value='Test Login'>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debug_username = $_POST['debug_username'] ?? '';
    $debug_password = $_POST['debug_password'] ?? '';
    
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$debug_username]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<h3>Debug Info:</h3>";
        echo "User found: " . htmlspecialchars($user['username']) . "<br>";
        echo "Stored hash: " . $user['password'] . "<br>";
        echo "Input password: " . htmlspecialchars($debug_password) . "<br>";
        
        // Test password_verify
        $isValid = password_verify($debug_password, $user['password']);
        echo "password_verify result: " . ($isValid ? "TRUE" : "FALSE") . "<br>";
        
        if ($isValid) {
            echo "<span style='color: green;'>✓ Password valid!</span><br>";
            echo "Level: " . $user['level'] . "<br>";
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['level'] = $user['level'];
            
            echo "<br><a href='admin/dashboard.php'>Go to Dashboard</a>";
        } else {
            echo "<span style='color: red;'>✗ Password invalid!</span><br>";
            
            // Generate new hash
            $new_hash = password_hash($debug_password, PASSWORD_BCRYPT);
            echo "New hash would be: " . $new_hash . "<br>";
            
            // Update database
            $update_sql = "UPDATE users SET password = ? WHERE id = ?";
            $update_stmt = $pdo->prepare($update_sql);
            if ($update_stmt->execute([$new_hash, $user['id']])) {
                echo "<span style='color: green;'>✓ Password updated in database!</span>";
            }
        }
    } else {
        echo "<span style='color: red;'>✗ User not found!</span>";
    }
}

// Hash generator
echo "<h2>Generate New Password Hash</h2>";
echo "<form method='POST'>";
echo "Password to hash: <input type='text' name='new_password'><br>";
echo "<input type='submit' name='generate_hash' value='Generate Hash'>";
echo "</form>";

if (isset($_POST['generate_hash'])) {
    $new_password = $_POST['new_password'] ?? '';
    $hash = password_hash($new_password, PASSWORD_BCRYPT);
    echo "Generated hash: <code>$hash</code><br>";
    echo "SQL to update: <code>UPDATE users SET password = '$hash' WHERE username = 'admin';</code>";
}
?>