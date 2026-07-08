<?php
include 'includes/auth.php';
include 'includes/db.php';

if (php_sapi_name() !== 'cli' && !hasRole('admin')) {
    http_response_code(403);
    exit('Forbidden: Access restricted to CLI or Administrators only.');
}

$res = $conn->query("DESCRIBE notifications");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
} else {
    echo "Error: " . $conn->error;
}
?>
