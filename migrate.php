<?php
include 'includes/auth.php';
include 'includes/db.php';

if (php_sapi_name() !== 'cli' && !hasRole('admin')) {
    http_response_code(403);
    exit('Forbidden: Access restricted to CLI or Administrators only.');
}

$queries = [
    "ALTER TABLE customers ADD COLUMN IF NOT EXISTS user_id INT AFTER id",
    "ALTER TABLE suppliers ADD COLUMN IF NOT EXISTS user_id INT AFTER id",
    "ALTER TABLE sales MODIFY COLUMN payment_status ENUM('pending','paid','not_paid') DEFAULT 'pending'",
    "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        shop_id INT DEFAULT NULL,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        related_table VARCHAR(50),
        related_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    // If notifications already exists but with wrong columns, fix it
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS user_id INT AFTER id",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS shop_id INT AFTER user_id",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS type VARCHAR(50) AFTER shop_id",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS title VARCHAR(255) AFTER type",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS related_table VARCHAR(50) AFTER is_read",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS related_id INT AFTER related_table"
];

foreach ($queries as $query) {
    if ($conn->query($query)) {
        echo "Successfully executed: " . substr($query, 0, 50) . "...\n";
    } else {
        echo "Error executing " . substr($query, 0, 50) . "... : " . $conn->error . "\n";
    }
}
?>
