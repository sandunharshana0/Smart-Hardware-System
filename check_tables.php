<?php
include 'includes/db.php';

$tables = [
    'users', 'customers', 'suppliers', 'sales', 'products', 
    'categories', 'shops', 'sale_items', 'feedback', 'notifications', 'orders'
];

echo "Checking tables in database: " . $database . "\n\n";

foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "[OK] Table '$table' exists.\n";
        
        // Check columns
        $res = $conn->query("DESCRIBE $table");
        echo "     Columns: ";
        $cols = [];
        while($row = $res->fetch_assoc()) {
            $cols[] = $row['Field'];
        }
        echo implode(", ", $cols) . "\n";
    } else {
        echo "[MISSING] Table '$table' is missing!\n";
    }
}

// Check if there are any users
$res = $conn->query("SELECT COUNT(*) as count FROM users");
if ($res) {
    $row = $res->fetch_assoc();
    echo "\nTotal users: " . $row['count'] . "\n";
} else {
    echo "\nError checking users: " . $conn->error . "\n";
}

// Check if there are any shops
$res = $conn->query("SELECT COUNT(*) as count FROM shops");
if ($res) {
    $row = $res->fetch_assoc();
    echo "Total shops: " . $row['count'] . "\n";
} else {
    echo "Error checking shops: " . $conn->error . "\n";
}
?>
