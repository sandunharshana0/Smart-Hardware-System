<?php
// Shop, notification, and access helpers

function getCurrentUserShopId() {
    return $_SESSION['shop_id'] ?? null;
}

function getActiveShops() {
    global $conn;
    $shops = array();
    $result = $conn->query("SELECT * FROM shops WHERE status = 'active' ORDER BY name");
    if ($result) {
        $shops = $result->fetch_all(MYSQLI_ASSOC);
    }
    return $shops;
}

function getShopById($shopId) {
    global $conn;
    $shopId = (int)$shopId;
    if ($shopId <= 0) {
        return null;
    }

    $stmt = $conn->prepare("SELECT * FROM shops WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    $result = $stmt->get_result();
    $shop = $result->fetch_assoc();
    $stmt->close();

    return $shop ?: null;
}

function getShopName($shopId) {
    $shop = getShopById($shopId);
    return $shop ? $shop['name'] : 'All Shops';
}

function canAccessShop($shopId) {
    if (!isLoggedIn()) {
        return false;
    }

    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'customer') {
        return true;
    }

    $currentShopId = getCurrentUserShopId();
    return $currentShopId !== null && (int)$currentShopId === (int)$shopId;
}

function createNotification($userId, $type, $title, $message, $relatedTable = null, $relatedId = null, $shopId = null) {
    global $conn;

    $stmt = $conn->prepare("INSERT INTO notifications (user_id, shop_id, type, title, message, related_table, related_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissssi", $userId, $shopId, $type, $title, $message, $relatedTable, $relatedId);
    $stmt->execute();
    $stmt->close();
}

function getSupplierUserId($supplierId) {
    global $conn;

    $supplierId = (int)$supplierId;
    if ($supplierId <= 0) {
        return null;
    }

    $stmt = $conn->prepare("SELECT user_id FROM suppliers WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $supplierId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return !empty($row['user_id']) ? (int)$row['user_id'] : null;
}

function createRoleNotification($roles, $type, $title, $message, $shopId = null, $relatedTable = null, $relatedId = null) {
    global $conn;

    $roles = (array)$roles;
    if (empty($roles)) {
        return;
    }

    $escapedRoles = array_map(function ($role) use ($conn) {
        return "'" . $conn->real_escape_string($role) . "'";
    }, $roles);

    $query = "SELECT id FROM users WHERE role IN (" . implode(',', $escapedRoles) . ")";

    if ($shopId !== null) {
        $query .= " AND (shop_id = " . (int)$shopId . " OR role = 'admin')";
    }

    $result = $conn->query($query);
    $userIds = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();

    foreach ($userIds as $row) {
        createNotification((int)$row['id'], $type, $title, $message, $relatedTable, $relatedId, $shopId);
    }
}

function notifySupplierForOrder($orderId, $type, $title, $message) {
    global $conn;

    $orderId = (int)$orderId;
    $stmt = $conn->prepare("SELECT supplier_id, shop_id FROM orders WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        return;
    }

    $supplierUserId = getSupplierUserId((int)$order['supplier_id']);
    if ($supplierUserId) {
        createNotification($supplierUserId, $type, $title, $message, 'orders', $orderId, $order['shop_id']);
    }
}

function notifyShopUsersForOrder($orderId, $type, $title, $message) {
    global $conn;

    $orderId = (int)$orderId;
    $stmt = $conn->prepare("SELECT shop_id FROM orders WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($order) {
        createRoleNotification(['owner', 'staff'], $type, $title, $message, $order['shop_id'], 'orders', $orderId);
    }
}

function notifyPaymentStatusChange($saleId, $paymentStatus, $shopId = null, $customerId = null) {
    global $conn;

    $saleId = (int)$saleId;
    $paymentStatus = str_replace('_', ' ', $paymentStatus);

    if ($shopId === null || $customerId === null) {
        $stmt = $conn->prepare("SELECT shop_id, customer_id FROM sales WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $saleId);
        $stmt->execute();
        $sale = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$sale) {
            return;
        }

        $shopId = $shopId ?? $sale['shop_id'];
        $customerId = $customerId ?? $sale['customer_id'];
    }

    createRoleNotification(
        ['owner', 'staff'],
        'payment_update',
        'Payment Status Updated',
        'Sale #' . $saleId . ' payment status is now: ' . ucfirst($paymentStatus) . '.',
        $shopId,
        'sales',
        $saleId
    );

    if ((int)$customerId > 0) {
        $stmt = $conn->prepare("SELECT u.id FROM users u JOIN customers c ON u.id = c.user_id WHERE c.id = ? LIMIT 1");
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            createNotification(
                (int)$user['id'],
                'payment_update',
                'Payment Status Updated',
                'Your sale #' . $saleId . ' payment status is now: ' . ucfirst($paymentStatus) . '.',
                'sales',
                $saleId,
                $shopId
            );
        }
    }
}

function getUnreadNotificationCount($userId) {
    global $conn;

    $stmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return (int)($row['unread_count'] ?? 0);
}

function getUserNotifications($userId, $limit = 50) {
    global $conn;

    $limit = (int)$limit;
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $notifications;
}

function markAllNotificationsRead($userId) {
    global $conn;

    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}

function getShopFilterSql($column = 'shop_id', $tableAlias = '') {
    if (!isLoggedIn()) {
        return '1=1';
    }

    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'customer') {
        return '1=1';
    }

    $prefix = $tableAlias !== '' ? $tableAlias . '.' : '';
    $shopId = (int)(getCurrentUserShopId() ?? 0);
    return $prefix . $column . ' = ' . $shopId;
}

function getProductIcon($categoryName, $productName = '', $sizeClass = 'fa-4x') {
    $icon = 'fa-tools';
    $color = 'text-warning';

    $name = strtolower($productName);
    $cat = strtolower($categoryName ?? '');

    // Specific product name matches
    if (strpos($name, 'hammer') !== false) { $icon = 'fa-hammer'; $color = 'text-brown'; }
    elseif (strpos($name, 'drill') !== false) { $icon = 'fa-screwdriver-wrench'; $color = 'text-danger'; }
    elseif (strpos($name, 'screwdriver') !== false) { $icon = 'fa-screwdriver'; $color = 'text-info'; }
    elseif (strpos($name, 'cement') !== false) { $icon = 'fa-fill-drip'; $color = 'text-secondary'; }
    elseif (strpos($name, 'paint') !== false) { $icon = 'fa-paint-roller'; $color = 'text-success'; }
    elseif (strpos($name, 'wire') !== false || strpos($name, 'bulb') !== false) { $icon = 'fa-bolt'; $color = 'text-warning'; }
    elseif (strpos($name, 'pipe') !== false) { $icon = 'fa-faucet-drip'; $color = 'text-info'; }
    elseif (strpos($name, 'helmet') !== false) { $icon = 'fa-hard-hat'; $color = 'text-primary'; }
    elseif (strpos($name, 'glove') !== false) { $icon = 'fa-mitten'; $color = 'text-primary'; }
    elseif (strpos($name, 'rod') !== false || strpos($name, 'nail') !== false) { $icon = 'fa-hashtag'; $color = 'text-secondary'; }
    elseif (strpos($name, 'pump') !== false) { $icon = 'fa-water'; $color = 'text-info'; }
    elseif (strpos($name, 'grinder') !== false) { $icon = 'fa-gears'; $color = 'text-danger'; }

    // Category fallbacks if no specific icon set
    if ($icon === 'fa-tools') {
        if (strpos($cat, 'elect') !== false) { $icon = 'fa-bolt'; $color = 'text-danger'; }
        elseif (strpos($cat, 'paint') !== false) { $icon = 'fa-brush'; $color = 'text-success'; }
        elseif (strpos($cat, 'plumb') !== false) { $icon = 'fa-faucet'; $color = 'text-info'; }
        elseif (strpos($cat, 'build') !== false) { $icon = 'fa-trowel-bricks'; $color = 'text-secondary'; }
        elseif (strpos($cat, 'safe') !== false) { $icon = 'fa-user-shield'; $color = 'text-primary'; }
        elseif (strpos($cat, 'hard') !== false) { $icon = 'fa-hammer'; $color = 'text-brown'; }
    }

    return "<i class=\"fas $icon $sizeClass $color opacity-75\"></i>";
}
?>
