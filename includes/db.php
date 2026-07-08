<?php
// Database Connection Configuration

$host = "localhost";
$user = "app_user";
$password = "app_password";
$database = "hardware_store_system";

// Create connection
// Try localhost first, then 127.0.0.1 if it fails
try {
    $conn = @mysqli_connect($host, $user, $password, $database);
} catch (mysqli_sql_exception $e) {
    $conn = false;
}

if (!$conn) {
    $host = "127.0.0.1";
    try {
        $conn = @mysqli_connect($host, $user, $password, $database);
    } catch (mysqli_sql_exception $e) {
        $conn = false;
    }
}

// Check connection
if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

// Set charset to utf8
mysqli_set_charset($conn, "utf8");

// Return the connection object

/**
 * Self-healing Database Schema
 * This ensures the system works even if manual migrations weren't run.
 */
function tableExists($conn, $tableName) {
    $res = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $res && $res->num_rows > 0;
}

function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result && $result->num_rows > 0;
}

function ensureSchema($conn) {
    // Add missing columns to customers and suppliers
    if (tableExists($conn, 'customers')) {
        if (!columnExists($conn, 'customers', 'user_id')) $conn->query("ALTER TABLE customers ADD COLUMN user_id INT AFTER id");
        if (!columnExists($conn, 'customers', 'name')) $conn->query("ALTER TABLE customers ADD COLUMN name VARCHAR(100) AFTER user_id");
        if (!columnExists($conn, 'customers', 'email')) $conn->query("ALTER TABLE customers ADD COLUMN email VARCHAR(100) AFTER name");
        if (!columnExists($conn, 'customers', 'phone')) $conn->query("ALTER TABLE customers ADD COLUMN phone VARCHAR(15) AFTER email");
        if (!columnExists($conn, 'customers', 'address')) $conn->query("ALTER TABLE customers ADD COLUMN address TEXT AFTER phone");
    }

    if (tableExists($conn, 'owners')) {
        if (!columnExists($conn, 'owners', 'user_id')) $conn->query("ALTER TABLE owners ADD COLUMN user_id INT AFTER id");
    }

    if (tableExists($conn, 'staff')) {
        if (!columnExists($conn, 'staff', 'user_id')) $conn->query("ALTER TABLE staff ADD COLUMN user_id INT AFTER id");
    }

    if (tableExists($conn, 'suppliers')) {
        if (!columnExists($conn, 'suppliers', 'user_id')) $conn->query("ALTER TABLE suppliers ADD COLUMN user_id INT AFTER id");
        if (!columnExists($conn, 'suppliers', 'shop_id')) $conn->query("ALTER TABLE suppliers ADD COLUMN shop_id INT AFTER user_id");
        if (!columnExists($conn, 'suppliers', 'status')) $conn->query("ALTER TABLE suppliers ADD COLUMN status ENUM('active','inactive') DEFAULT 'active'");
    }
    
    // Fix sales payment_status
    if (tableExists($conn, 'sales')) {
        @$conn->query("ALTER TABLE sales MODIFY COLUMN payment_status ENUM('pending','paid','not_paid') DEFAULT 'pending'");
    }

    // Fix products table schema mismatch
    if (tableExists($conn, 'products')) {
        $res = $conn->query("DESCRIBE products");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('name', $cols) && !in_array('product_name', $cols)) {
                $conn->query("ALTER TABLE products CHANGE COLUMN name product_name VARCHAR(100) NOT NULL");
            }
            if (in_array('cost_price', $cols) && !in_array('buying_price', $cols)) {
                $conn->query("ALTER TABLE products CHANGE COLUMN cost_price buying_price DECIMAL(10,2) NOT NULL");
            }
            if (!in_array('description', $cols)) {
                $conn->query("ALTER TABLE products ADD COLUMN description TEXT AFTER reorder_level");
            }
            if (!in_array('image', $cols)) {
                $conn->query("ALTER TABLE products ADD COLUMN image VARCHAR(255) AFTER description");
            }
        }
    }

    // Fix categories table schema mismatch
    if (tableExists($conn, 'categories')) {
        $res = $conn->query("DESCRIBE categories");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('name', $cols) && !in_array('category_name', $cols)) {
                $conn->query("ALTER TABLE categories CHANGE COLUMN name category_name VARCHAR(50) NOT NULL");
            }
        }
    }

    // Fix feedback table schema mismatch
    if (tableExists($conn, 'feedback')) {
        $res = $conn->query("DESCRIBE feedback");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('review', $cols) && !in_array('message', $cols)) {
                $conn->query("ALTER TABLE feedback CHANGE COLUMN review message TEXT");
            }
            if (!in_array('shop_id', $cols)) {
                $conn->query("ALTER TABLE feedback ADD COLUMN shop_id INT AFTER customer_id");
            }
        }
    }

    // Fix shops table schema mismatch
    if (tableExists($conn, 'shops')) {
        $res = $conn->query("DESCRIBE shops");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('shop_name', $cols) && !in_array('name', $cols)) {
                $conn->query("ALTER TABLE shops CHANGE COLUMN shop_name name VARCHAR(100) NOT NULL");
            }
        }
    }

    // Fix suppliers table schema mismatch
    if (tableExists($conn, 'suppliers')) {
        $res = $conn->query("DESCRIBE suppliers");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('company_name', $cols) && !in_array('supplier_name', $cols)) {
                $conn->query("ALTER TABLE suppliers CHANGE COLUMN company_name supplier_name VARCHAR(100)");
            }
        }
    }

    // Fix sale_items table schema mismatch
    if (tableExists($conn, 'sale_items')) {
        $res = $conn->query("DESCRIBE sale_items");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('unit_price', $cols) && !in_array('price', $cols)) {
                $conn->query("ALTER TABLE sale_items CHANGE COLUMN unit_price price DECIMAL(10,2)");
            }
        }
    }

    if (tableExists($conn, 'order_items')) {
        $res = $conn->query("DESCRIBE order_items");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (!in_array('total_price', $cols)) {
                $conn->query("ALTER TABLE order_items ADD COLUMN total_price DECIMAL(10,2) GENERATED ALWAYS AS (quantity * price) STORED");
            }
        }
    }

    // Fix orders table schema mismatch
    if (tableExists($conn, 'purchase_orders')) {
        $conn->query("RENAME TABLE purchase_orders TO orders");
    }

    if (tableExists($conn, 'orders')) {
        $res = $conn->query("DESCRIBE orders");
        if ($res) {
            $cols = [];
            while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
            if (in_array('po_number', $cols) && !in_array('order_number', $cols)) {
                $conn->query("ALTER TABLE orders CHANGE COLUMN po_number order_number VARCHAR(50)");
            }
            if (in_array('staff_id', $cols) && !in_array('created_by', $cols)) {
                $conn->query("ALTER TABLE orders CHANGE COLUMN staff_id created_by INT");
            }
        }

        // Fix orders status enum
        $conn->query("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','accepted','rejected','reserved','out_of_stock','shipped','delivered','received','cancelled') DEFAULT 'pending'");
    }

    // Ensure order_items table exists
    $conn->query("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        total_price DECIMAL(10,2) AS (quantity * price) STORED
    )");

    // Ensure password_resets table exists
    $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) NOT NULL,
        code VARCHAR(10) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Ensure notifications table exists with correct schema
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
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
    )");
    
    // If notifications exists but is old schema, fix it
    $res = $conn->query("DESCRIBE notifications");
    $cols = [];
    if ($res) {
        while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
        if (!in_array('user_id', $cols)) $conn->query("ALTER TABLE notifications ADD COLUMN user_id INT AFTER id");
        if (!in_array('shop_id', $cols)) $conn->query("ALTER TABLE notifications ADD COLUMN shop_id INT AFTER user_id");
        if (!in_array('type', $cols)) $conn->query("ALTER TABLE notifications ADD COLUMN type VARCHAR(50) AFTER shop_id");
        if (!in_array('title', $cols)) $conn->query("ALTER TABLE notifications ADD COLUMN title VARCHAR(255) AFTER type");
    }

}

ensureSchema($conn);
?>
