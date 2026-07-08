<?php
include 'includes/auth.php';
include 'includes/db.php';

if (php_sapi_name() !== 'cli' && !hasRole('admin')) {
    http_response_code(403);
    exit('Forbidden: Access restricted to CLI or Administrators only.');
}

// Check notifications table again
echo "\nNotifications Table Columns:\n";
$res = $conn->query("DESCRIBE notifications");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "Error: " . $conn->error;
}

// Check if any other tables are missing shop_id or user_id
$tables = ['sales', 'products', 'suppliers', 'customers'];
foreach ($tables as $table) {
    echo "\n$table Table Columns:\n";
    $res = $conn->query("DESCRIBE $table");
    while ($row = $res->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}
?>
