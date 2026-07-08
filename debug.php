<?php
include 'includes/auth.php';
include 'includes/db.php';

if (php_sapi_name() !== 'cli' && !hasRole('admin')) {
    http_response_code(403);
    exit('Forbidden: Access restricted to CLI or Administrators only.');
}

echo "<h2>Debug Information</h2>";
echo "<hr>";

// Check database connection
echo "<h3>Database Connection</h3>";
if ($conn) {
    echo "✅ Connected to MySQL<br>";
    $result = $conn->query("SELECT VERSION()");
    $row = $result->fetch_assoc();
    echo "MySQL Version: " . $row['VERSION()'] . "<br>";
} else {
    echo "❌ Database connection failed<br>";
}

// Check users in database
echo "<h3>Users in Database</h3>";
$users = $conn->query("SELECT id, full_name, email, role FROM users");
if ($users && $users->num_rows > 0) {
    echo "✅ Found " . $users->num_rows . " users<br>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    while ($user = $users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['full_name'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No users found<br>";
}

// Check session
echo "<h3>Session Information</h3>";
if (isset($_SESSION['user_id'])) {
    echo "✅ Session Active<br>";
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
    echo "User Name: " . $_SESSION['user_name'] . "<br>";
    echo "Role: " . $_SESSION['role'] . "<br>";
} else {
    echo "❌ No session active<br>";
}


// Test base URL
echo "<h3>Base URL</h3>";
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$basePath = dirname($_SERVER['SCRIPT_NAME']);
$baseURL = $protocol . '://' . $host . $basePath;
echo "Base URL: " . $baseURL . "<br>";

echo "<hr>";
echo "<p><a href='login.php'>Go to Login</a> | <a href='index.php'>Go to Home</a></p>";
?>
