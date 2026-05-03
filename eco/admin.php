<?php
// 1. SECURE THE GATE - Start secure session to check login state
require_once 'auth_session.php';
eco_start_session('admin');

// Kick out users who aren't logged in as Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin-login.php");
    exit();
}

include 'db.php';

$conn->query("
    CREATE TABLE IF NOT EXISTS archived_waste_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        original_item_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS junk_shops (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        address VARCHAR(255) NOT NULL,
        phone VARCHAR(80) NOT NULL,
        hours VARCHAR(120) NOT NULL,
        status VARCHAR(80) NOT NULL DEFAULT 'Open',
        lat DECIMAL(10,7) NOT NULL,
        lng DECIMAL(10,7) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$owner_column_check = $conn->query("SHOW COLUMNS FROM junk_shops LIKE 'owner_user_id'");
if ($owner_column_check && $owner_column_check->num_rows === 0) {
    $conn->query("ALTER TABLE junk_shops ADD owner_user_id INT DEFAULT NULL AFTER id");
}

$approval_column_check = $conn->query("SHOW COLUMNS FROM junk_shops LIKE 'approval_status'");
if ($approval_column_check && $approval_column_check->num_rows === 0) {
    $conn->query("ALTER TABLE junk_shops ADD approval_status VARCHAR(40) NOT NULL DEFAULT 'Approved' AFTER status");
}

$credential_columns = [
    'business_permit_no' => "ALTER TABLE junk_shops ADD business_permit_no VARCHAR(120) DEFAULT '' AFTER approval_status",
    'valid_id_type' => "ALTER TABLE junk_shops ADD valid_id_type VARCHAR(120) DEFAULT '' AFTER business_permit_no",
    'valid_id_no' => "ALTER TABLE junk_shops ADD valid_id_no VARCHAR(120) DEFAULT '' AFTER valid_id_type",
    'registration_no' => "ALTER TABLE junk_shops ADD registration_no VARCHAR(120) DEFAULT '' AFTER valid_id_no"
];

foreach ($credential_columns as $column => $alter_sql) {
    $column_check = $conn->query("SHOW COLUMNS FROM junk_shops LIKE '$column'");
    if ($column_check && $column_check->num_rows === 0) {
        $conn->query($alter_sql);
    }
}

$conn->query("
    CREATE TABLE IF NOT EXISTS owner_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        shop_id INT DEFAULT NULL,
        fullname VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY owner_accounts_user_id_unique (user_id),
        UNIQUE KEY owner_accounts_email_unique (email)
    )
");

$owner_account_approval_check = $conn->query("SHOW COLUMNS FROM owner_accounts LIKE 'approval_status'");
if ($owner_account_approval_check && $owner_account_approval_check->num_rows === 0) {
    $conn->query("ALTER TABLE owner_accounts ADD approval_status VARCHAR(40) NOT NULL DEFAULT 'Pending' AFTER email");
}

$conn->query("
    INSERT IGNORE INTO owner_accounts (user_id, shop_id, fullname, email, approval_status)
    SELECT
        users.id,
        (SELECT junk_shops.id FROM junk_shops WHERE junk_shops.owner_user_id = users.id ORDER BY junk_shops.id ASC LIMIT 1),
        users.fullname,
        users.email,
        'Approved'
    FROM users
    WHERE users.role='owner'
");

$conn->query("
    CREATE TABLE IF NOT EXISTS waste_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_name VARCHAR(255) NOT NULL,
        junk_shop_id INT DEFAULT NULL,
        junk_shop_name VARCHAR(255) NOT NULL,
        item_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        quantity_kg DECIMAL(10,2) NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status VARCHAR(80) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipient_role VARCHAR(40) NOT NULL,
        recipient_user_id INT DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255) DEFAULT '',
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$image_column_check = $conn->query("SHOW COLUMNS FROM waste_items LIKE 'image'");
$has_image_column = $image_column_check && $image_column_check->num_rows > 0;

$price_updated_column_check = $conn->query("SHOW COLUMNS FROM waste_items LIKE 'updated_at'");
if ($price_updated_column_check && $price_updated_column_check->num_rows === 0) {
    $conn->query("ALTER TABLE waste_items ADD updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
}

$allowed_pages = [
    'overview',
    'users',
    'listing-exchange',
    'archive',
    'transactions',
    'market-rates',
    'collection-centers'
];

$page = isset($_GET['page']) ? $_GET['page'] : 'overview';
if (!in_array($page, $allowed_pages, true)) {
    $page = 'overview';
}

$page_titles = [
    'overview' => 'Overview',
    'users' => 'Users',
    'listing-exchange' => 'Listing & Exchange',
    'archive' => 'Archive',
    'transactions' => 'Transactions',
    'market-rates' => 'Market Rates & Pricing',
    'collection-centers' => 'Collection Centers'
];

$page_title = $page_titles[$page];

// 2. CREATE ITEM
if (isset($_POST['add_item'])) {
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $price = $_POST['price_per_kg'];

    $sql = "INSERT INTO waste_items (item_name, category, price_per_kg) VALUES ('$item_name', '$category', '$price')";
    
    $conn->query($sql);
    $_SESSION['admin_flash_success'] = 'Product added successfully.';
    header("Location: admin.php?page=listing-exchange");
    exit();
}

// 3. DELETE ITEM
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id > 0) {
        $conn->query("DELETE FROM waste_items WHERE id=$id LIMIT 1");
    }

    header("Location: admin.php?page=listing-exchange");
    exit();
}

// 3A. ARCHIVE ITEM
if (isset($_GET['archive'])) {
    $id = (int) $_GET['archive'];

    if ($id > 0) {
        $item_result = $conn->query("SELECT id, item_name, category, price_per_kg FROM waste_items WHERE id=$id LIMIT 1");

        if ($item_result && $item_result->num_rows > 0) {
            $item = $item_result->fetch_assoc();
            $original_item_id = (int) $item['id'];
            $item_name = $conn->real_escape_string($item['item_name']);
            $category = $conn->real_escape_string($item['category']);
            $price = (float) $item['price_per_kg'];

            $conn->query("
                INSERT INTO archived_waste_items (original_item_id, item_name, category, price_per_kg)
                VALUES ($original_item_id, '$item_name', '$category', $price)
            ");

            if ($conn->affected_rows > 0) {
                $conn->query("DELETE FROM waste_items WHERE id=$id LIMIT 1");
            }
        }
    }

    header("Location: admin.php?page=archive");
    exit();
}

// 3B. REDEPLOY ARCHIVED ITEM
if (isset($_GET['redeploy'])) {
    $archive_id = (int) $_GET['redeploy'];

    if ($archive_id > 0) {
        $archive_item_result = $conn->query("SELECT id, item_name, category, price_per_kg FROM archived_waste_items WHERE id=$archive_id LIMIT 1");

        if ($archive_item_result && $archive_item_result->num_rows > 0) {
            $archive_item = $archive_item_result->fetch_assoc();
            $item_name = $conn->real_escape_string($archive_item['item_name']);
            $category = $conn->real_escape_string($archive_item['category']);
            $price = (float) $archive_item['price_per_kg'];

            $conn->query("
                INSERT INTO waste_items (item_name, category, price_per_kg)
                VALUES ('$item_name', '$category', $price)
            ");

            if ($conn->affected_rows > 0) {
                $conn->query("DELETE FROM archived_waste_items WHERE id=$archive_id LIMIT 1");
                $_SESSION['admin_flash_success'] = 'Product redeployed successfully.';
            }
        }
    }

    header("Location: admin.php?page=listing-exchange");
    exit();
}

// 4. UPDATE ITEM
if (isset($_POST['update_item'])) {
    $id = (int) $_POST['id'];
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $price = $_POST['price_per_kg'];

    $sql = "UPDATE waste_items SET item_name='$item_name', category='$category', price_per_kg='$price', updated_at=CURRENT_TIMESTAMP WHERE id=$id";

    $conn->query($sql);
    header("Location: admin.php?page=listing-exchange");
    exit();
}

if (isset($_GET['approve_owner'])) {
    $owner_account_id = (int) $_GET['approve_owner'];

    if ($owner_account_id > 0) {
        $owner_result = $conn->query("SELECT user_id, shop_id, fullname FROM owner_accounts WHERE id=$owner_account_id LIMIT 1");
        $owner_account = $owner_result && $owner_result->num_rows > 0 ? $owner_result->fetch_assoc() : null;

        $conn->query("UPDATE owner_accounts SET approval_status='Approved' WHERE id=$owner_account_id LIMIT 1");

        if ($owner_account) {
            $owner_user_id = (int) $owner_account['user_id'];
            $shop_id = (int) $owner_account['shop_id'];
            $notification_title = $conn->real_escape_string('Owner account approved');
            $notification_message = $conn->real_escape_string('Your owner account has been approved. You can now log in to the owner portal.');
            $notification_link = $conn->real_escape_string('owner-login.php');

            if ($shop_id > 0) {
                $conn->query("UPDATE junk_shops SET approval_status='Approved' WHERE id=$shop_id LIMIT 1");
            }

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('owner', $owner_user_id, '$notification_title', '$notification_message', '$notification_link')
            ");
        }

        $_SESSION['admin_flash_success'] = 'Owner account approved successfully.';
    }

    header("Location: admin.php?page=users");
    exit();
}

if (isset($_GET['decline_owner'])) {
    $owner_account_id = (int) $_GET['decline_owner'];

    if ($owner_account_id > 0) {
        $owner_result = $conn->query("SELECT user_id, shop_id FROM owner_accounts WHERE id=$owner_account_id LIMIT 1");
        $owner_account = $owner_result && $owner_result->num_rows > 0 ? $owner_result->fetch_assoc() : null;

        $conn->query("UPDATE owner_accounts SET approval_status='Declined' WHERE id=$owner_account_id LIMIT 1");

        if ($owner_account) {
            $owner_user_id = (int) $owner_account['user_id'];
            $shop_id = (int) $owner_account['shop_id'];
            $notification_title = $conn->real_escape_string('Owner account declined');
            $notification_message = $conn->real_escape_string('Your owner account was declined by the admin.');
            $notification_link = $conn->real_escape_string('owner-login.php');

            if ($shop_id > 0) {
                $conn->query("UPDATE junk_shops SET approval_status='Declined' WHERE id=$shop_id LIMIT 1");
            }

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('owner', $owner_user_id, '$notification_title', '$notification_message', '$notification_link')
            ");
        }

        $_SESSION['admin_flash_success'] = 'Owner account declined.';
    }

    header("Location: admin.php?page=users");
    exit();
}

if (isset($_GET['approve_transaction'])) {
    $transaction_id = (int) $_GET['approve_transaction'];

    if ($transaction_id > 0) {
        $conn->query("UPDATE waste_transactions SET status='Accepted' WHERE id=$transaction_id LIMIT 1");
        $_SESSION['admin_flash_success'] = 'Transaction accepted successfully.';
    }

    header("Location: admin.php?page=transactions");
    exit();
}

if (isset($_GET['reject_transaction'])) {
    $transaction_id = (int) $_GET['reject_transaction'];

    if ($transaction_id > 0) {
        $conn->query("UPDATE waste_transactions SET status='Rejected' WHERE id=$transaction_id LIMIT 1");
        $_SESSION['admin_flash_success'] = 'Transaction rejected successfully.';
    }

    header("Location: admin.php?page=transactions");
    exit();
}

// 5. FETCH DATA FOR EDITING (Check if we are in EDIT state)
$edit_state = false;
$id = 0; $item_name = ''; $category = ''; $price = '';

if (isset($_GET['edit'])) {
    $edit_state = true;
    $id = (int) $_GET['edit'];
    $res = $conn->query("SELECT * FROM waste_items WHERE id=$id");
    if ($res && $res->num_rows > 0) {
        $n = $res->fetch_array();
        $item_name = $n['item_name'];
        $category = $n['category'];
        $price = $n['price_per_kg'];
    } else {
        $edit_state = false;
    }
}

// 6. FETCH LIVE STATS FOR THE NEW DASHBOARD CARDS
// Fetch total users registered in the 'users' table
$user_res = $conn->query("SELECT COUNT(*) AS total FROM users");
$user_count = $user_res->fetch_assoc()['total'];

// Fetch total active listings registered in the 'waste_items' table
$listing_res = $conn->query("SELECT COUNT(*) AS total FROM waste_items");
$listing_count = $listing_res->fetch_assoc()['total'];

// Pending requests now come from saved user transactions
$pending_res = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Pending'");
$pending_requests = $pending_res ? (int) $pending_res->fetch_assoc()['total'] : 0;
$transaction_total_res = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions");
$transaction_total = $transaction_total_res ? (int) $transaction_total_res->fetch_assoc()['total'] : 0;
$approved_total_res = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Accepted'");
$approved_total = $approved_total_res ? (int) $approved_total_res->fetch_assoc()['total'] : 0;
$approval_rate = $transaction_total > 0 ? (int) round(($approved_total / $transaction_total) * 100) : 0;

// 7. FETCH ITEMS FOR THE TABLES & LISTS
// For the pricing card loop
$price_list = $conn->query("SELECT * FROM waste_items ORDER BY category ASC");
$items = [];
while ($row = $price_list->fetch_assoc()) {
    $items[] = $row;
}

// For the full inventory table (your original table)
$result = $conn->query("SELECT * FROM waste_items ORDER BY id DESC");
$admin_items = [];
while ($row = $result->fetch_assoc()) {
    $admin_items[] = $row;
}

$archive_result = $conn->query("SELECT * FROM archived_waste_items ORDER BY archived_at DESC, id DESC");
$archived_items = [];
if ($archive_result) {
    while ($row = $archive_result->fetch_assoc()) {
        $archived_items[] = $row;
    }
}

$users_result = $conn->query("
    SELECT
        users.id,
        users.fullname,
        users.email,
        users.role,
        owner_accounts.id AS owner_account_id,
        owner_accounts.approval_status AS owner_approval_status
    FROM users
    LEFT JOIN owner_accounts ON owner_accounts.user_id = users.id
    ORDER BY users.id ASC
");
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}

$admin_notifications = [];
$admin_unread_notification_count = 0;
$admin_notification_count_result = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE recipient_role='admin' AND is_read=0");
if ($admin_notification_count_result) {
    $admin_unread_notification_count = (int) $admin_notification_count_result->fetch_assoc()['total'];
}

$admin_notification_result = $conn->query("
    SELECT title, message, link, created_at
    FROM notifications
    WHERE recipient_role='admin'
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");
if ($admin_notification_result) {
    while ($row = $admin_notification_result->fetch_assoc()) {
        $admin_notifications[] = $row;
    }
}

$junk_shops = [];
$junk_shop_result = $conn->query("SELECT * FROM junk_shops ORDER BY id DESC");
if ($junk_shop_result) {
    while ($row = $junk_shop_result->fetch_assoc()) {
        $junk_shops[] = $row;
    }
}

$recent_transactions = [];
$transaction_result = $conn->query("SELECT * FROM waste_transactions ORDER BY created_at DESC, id DESC LIMIT 8");
if ($transaction_result) {
    while ($row = $transaction_result->fetch_assoc()) {
        $recent_transactions[] = $row;
    }
}

$collection_centers = [];

foreach ($junk_shops as $shop) {
    $collection_centers[] = [
        'name' => $shop['name'],
        'area' => $shop['address'],
        'status' => $shop['status'],
        'schedule' => $shop['hours'],
        'lat' => (float) $shop['lat'],
        'lng' => (float) $shop['lng']
    ];
}

$admin_name = isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Admin';
$avatar_letter = strtoupper(substr($admin_name, 0, 1));
$archive_count = count($archived_items);
$admin_flash_success = isset($_SESSION['admin_flash_success']) ? $_SESSION['admin_flash_success'] : '';
unset($_SESSION['admin_flash_success']);

// 8. LOAD THE PRESENTATION LAYER
include 'admin.html';
?>
