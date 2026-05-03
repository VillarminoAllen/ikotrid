<?php
require_once 'auth_session.php';
eco_start_session('owner');
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header("Location: owner-login.php");
    exit();
}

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

$conn->query("
    CREATE TABLE IF NOT EXISTS shop_products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        shop_id INT NOT NULL,
        owner_user_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        availability_status VARCHAR(40) NOT NULL DEFAULT 'Available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$allowed_pages = ['dashboard', 'overview', 'transactions', 'products', 'shop-profile'];
$page = isset($_GET['page']) ? $_GET['page'] : 'overview';
if (!in_array($page, $allowed_pages, true)) {
    $page = 'dashboard';
}
if ($page === 'overview') {
    $page = 'dashboard';
}

$owner_id = (int) $_SESSION['id'];
$owner_name = isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Junkshop Owner';
$flash_message = isset($_SESSION['owner_flash_success']) ? $_SESSION['owner_flash_success'] : '';
unset($_SESSION['owner_flash_success']);

$shop_result = $conn->query("SELECT * FROM junk_shops WHERE owner_user_id = $owner_id ORDER BY id ASC LIMIT 1");
$owner_shop = $shop_result && $shop_result->num_rows > 0 ? $shop_result->fetch_assoc() : null;

if (isset($_POST['update_shop_profile']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $name = $conn->real_escape_string(trim($_POST['shop_name']));
    $address = $conn->real_escape_string(trim($_POST['shop_address']));
    $phone = $conn->real_escape_string(trim($_POST['shop_phone']));
    $hours = $conn->real_escape_string(trim($_POST['shop_hours']));
    $status = $conn->real_escape_string(trim($_POST['shop_status']));
    $lat = (float) $_POST['shop_lat'];
    $lng = (float) $_POST['shop_lng'];

    if ($name !== '' && $address !== '' && $phone !== '' && $hours !== '' && $status !== '') {
        $conn->query("
            UPDATE junk_shops
            SET name='$name',
                address='$address',
                phone='$phone',
                hours='$hours',
                status='$status',
                approval_status='Pending',
                lat=$lat,
                lng=$lng
            WHERE id=$shop_id AND owner_user_id=$owner_id
            LIMIT 1
        ");

        $conn->query("
            UPDATE waste_transactions
            SET junk_shop_name='$name'
            WHERE junk_shop_id=$shop_id
        ");

        $_SESSION['owner_flash_success'] = 'Shop profile updated successfully. Your location is pending admin approval before users can see it on the map.';
    }

    header("Location: owner.php?page=shop-profile");
    exit();
}

if (isset($_POST['add_shop_product']) && $owner_shop) {
    $shop_id = (int) $owner_shop['id'];
    $item_name = $conn->real_escape_string(trim($_POST['item_name']));
    $category = $conn->real_escape_string(trim($_POST['category']));
    $price_per_kg = isset($_POST['price_per_kg']) ? (float) $_POST['price_per_kg'] : 0;
    $availability_status = $conn->real_escape_string(trim($_POST['availability_status']));

    if ($item_name !== '' && $category !== '' && $price_per_kg >= 0 && $availability_status !== '') {
        $conn->query("
            INSERT INTO shop_products (shop_id, owner_user_id, item_name, category, price_per_kg, availability_status)
            VALUES ($shop_id, $owner_id, '$item_name', '$category', $price_per_kg, '$availability_status')
        ");
        $_SESSION['owner_flash_success'] = 'Product added to your junkshop listing.';
    }

    header("Location: owner.php?page=products");
    exit();
}

if (isset($_GET['delete_product']) && $owner_shop) {
    $product_id = (int) $_GET['delete_product'];
    $shop_id = (int) $owner_shop['id'];

    if ($product_id > 0) {
        $conn->query("DELETE FROM shop_products WHERE id=$product_id AND shop_id=$shop_id AND owner_user_id=$owner_id LIMIT 1");
        $_SESSION['owner_flash_success'] = 'Product removed from your junkshop listing.';
    }

    header("Location: owner.php?page=products");
    exit();
}

if (isset($_GET['accept_transaction']) && $owner_shop) {
    $transaction_id = (int) $_GET['accept_transaction'];
    $shop_id = (int) $owner_shop['id'];

    if ($transaction_id > 0) {
        $transaction_result = $conn->query("SELECT user_id, item_name, junk_shop_name FROM waste_transactions WHERE id=$transaction_id AND junk_shop_id=$shop_id LIMIT 1");
        $transaction = $transaction_result && $transaction_result->num_rows > 0 ? $transaction_result->fetch_assoc() : null;

        $conn->query("
            UPDATE waste_transactions
            SET status='Accepted'
            WHERE id=$transaction_id AND junk_shop_id=$shop_id AND status='Pending'
            LIMIT 1
        ");

        if ($transaction && $conn->affected_rows > 0) {
            $recipient_user_id = (int) $transaction['user_id'];
            $notification_title = $conn->real_escape_string('Transaction accepted');
            $notification_message = $conn->real_escape_string($transaction['junk_shop_name'] . ' accepted your ' . $transaction['item_name'] . ' waste request.');
            $notification_link = $conn->real_escape_string('user.php?page=geolocation');

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('user', $recipient_user_id, '$notification_title', '$notification_message', '$notification_link')
            ");
        }

        $_SESSION['owner_flash_success'] = $conn->affected_rows > 0 ? 'Transaction accepted successfully.' : 'That transaction was already completed.';
    }

    header("Location: owner.php?page=transactions");
    exit();
}

if (isset($_GET['decline_transaction']) && $owner_shop) {
    $transaction_id = (int) $_GET['decline_transaction'];
    $shop_id = (int) $owner_shop['id'];

    if ($transaction_id > 0) {
        $transaction_result = $conn->query("SELECT user_id, item_name, junk_shop_name FROM waste_transactions WHERE id=$transaction_id AND junk_shop_id=$shop_id LIMIT 1");
        $transaction = $transaction_result && $transaction_result->num_rows > 0 ? $transaction_result->fetch_assoc() : null;

        $conn->query("
            UPDATE waste_transactions
            SET status='Declined'
            WHERE id=$transaction_id AND junk_shop_id=$shop_id AND status='Pending'
            LIMIT 1
        ");

        if ($transaction && $conn->affected_rows > 0) {
            $recipient_user_id = (int) $transaction['user_id'];
            $notification_title = $conn->real_escape_string('Transaction declined');
            $notification_message = $conn->real_escape_string($transaction['junk_shop_name'] . ' declined your ' . $transaction['item_name'] . ' waste request.');
            $notification_link = $conn->real_escape_string('user.php?page=geolocation');

            $conn->query("
                INSERT INTO notifications (recipient_role, recipient_user_id, title, message, link)
                VALUES ('user', $recipient_user_id, '$notification_title', '$notification_message', '$notification_link')
            ");
        }

        $_SESSION['owner_flash_success'] = $conn->affected_rows > 0 ? 'Transaction declined successfully.' : 'That transaction was already completed.';
    }

    header("Location: owner.php?page=transactions");
    exit();
}

$transactions = [];
$shop_id = $owner_shop ? (int) $owner_shop['id'] : 0;
$owner_products = [];
if ($shop_id > 0) {
    $transactions_result = $conn->query("
        SELECT *
        FROM waste_transactions
        WHERE junk_shop_id = $shop_id
        ORDER BY created_at DESC, id DESC
    ");

    if ($transactions_result) {
        while ($row = $transactions_result->fetch_assoc()) {
            $transactions[] = $row;
        }
    }

    $owner_products_result = $conn->query("
        SELECT *
        FROM shop_products
        WHERE shop_id = $shop_id AND owner_user_id = $owner_id
        ORDER BY category ASC, item_name ASC
    ");

    if ($owner_products_result) {
        while ($row = $owner_products_result->fetch_assoc()) {
            $owner_products[] = $row;
        }
    }
}

$pending_count = 0;
$accepted_count = 0;
$declined_count = 0;
$total_earnings = 0;
$total_weight_kg = 0;
$pending_value = 0;
$recent_pending_transactions = [];
$owner_notifications = [];
$owner_unread_notification_count = 0;

foreach ($transactions as $transaction) {
    $status = strtolower((string) $transaction['status']);
    $transaction_weight = (float) $transaction['quantity_kg'];
    $transaction_total = (float) $transaction['total_amount'];

    $total_weight_kg += $transaction_weight;

    if ($status === 'pending') {
        $pending_count++;
        $pending_value += $transaction_total;
        $recent_pending_transactions[] = $transaction;
    } elseif ($status === 'accepted') {
        $accepted_count++;
        $total_earnings += $transaction_total;
    } elseif ($status === 'declined') {
        $declined_count++;
    }
}

$transaction_count = count($transactions);
$decision_count = $accepted_count + $declined_count;
$acceptance_rate = $decision_count > 0 ? (int) round(($accepted_count / $decision_count) * 100) : 0;
$average_weight_kg = $transaction_count > 0 ? $total_weight_kg / $transaction_count : 0;

$owner_notification_count_result = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE recipient_role='owner' AND recipient_user_id=$owner_id AND is_read=0");
if ($owner_notification_count_result) {
    $owner_unread_notification_count = (int) $owner_notification_count_result->fetch_assoc()['total'];
}

$owner_notification_result = $conn->query("
    SELECT title, message, link, created_at
    FROM notifications
    WHERE recipient_role='owner' AND recipient_user_id=$owner_id
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");
if ($owner_notification_result) {
    while ($row = $owner_notification_result->fetch_assoc()) {
        $owner_notifications[] = $row;
    }
}

$page_meta = [
    'dashboard' => [
        'title' => 'Dashboard',
        'subtitle' => 'Monitor requests, shop status, accepted value, and owner account activity.'
    ],
    'transactions' => [
        'title' => 'Transactions',
        'subtitle' => 'Review incoming waste requests tied to your junkshop.'
    ],
    'products' => [
        'title' => 'Products',
        'subtitle' => 'List the recyclable products your junkshop currently accepts.'
    ],
    'shop-profile' => [
        'title' => 'Shop Profile',
        'subtitle' => 'Keep your junkshop details accurate for EcoTrade users.'
    ]
];

$page_title = $page_meta[$page]['title'];
$page_subtitle = $page_meta[$page]['subtitle'];
$owner_initial = strtoupper(substr($owner_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoTrade - Owner Portal</title>
    <link rel="stylesheet" href="css/owner-style.css">
</head>
<body>
    <div class="owner-layout">
        <aside class="owner-sidebar">
            <div class="owner-brand">
                <div class="owner-brand-icon">E</div>
                <div>
                    <h2>EcoTrade</h2>
                    <p>Owner Portal</p>
                </div>
            </div>

            <nav class="owner-nav">
                <a class="<?php echo $page === 'dashboard' ? 'active' : ''; ?>" href="owner.php?page=dashboard">Dashboard</a>
                <a class="<?php echo $page === 'transactions' ? 'active' : ''; ?>" href="owner.php?page=transactions">Transactions</a>
                <a class="<?php echo $page === 'products' ? 'active' : ''; ?>" href="owner.php?page=products">Products</a>
                <a class="<?php echo $page === 'shop-profile' ? 'active' : ''; ?>" href="owner.php?page=shop-profile">Shop Profile</a>
            </nav>

            <div class="owner-sidebar-footer">
                <div class="owner-profile-mini">
                    <div class="owner-avatar"><?php echo htmlspecialchars($owner_initial); ?></div>
                    <div>
                        <strong><?php echo htmlspecialchars($owner_name); ?></strong>
                        <span>Junkshop Owner</span>
                    </div>
                </div>
                <a class="logout-link" href="logout.php?portal=owner">Log Out</a>
            </div>
        </aside>

        <main class="owner-main">
            <header class="owner-header">
                <div>
                    <p class="eyebrow">Junkshop Owner Workspace</p>
                    <h1><?php echo htmlspecialchars($page_title); ?></h1>
                    <p class="header-copy"><?php echo htmlspecialchars($page_subtitle); ?></p>
                </div>
                <details class="owner-notification-menu">
                    <summary>
                        Notifications
                        <?php if ($owner_unread_notification_count > 0): ?>
                            <span><?php echo $owner_unread_notification_count; ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="owner-notification-list">
                        <?php if (empty($owner_notifications)): ?>
                            <p>No notifications yet.</p>
                        <?php else: ?>
                            <?php foreach ($owner_notifications as $notification): ?>
                                <a href="<?php echo htmlspecialchars(!empty($notification['link']) ? $notification['link'] : 'owner.php?page=dashboard'); ?>">
                                    <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                    <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                    <em><?php echo htmlspecialchars(date('M d, h:i A', strtotime($notification['created_at']))); ?></em>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </details>
                <div class="shop-chip">
                    <span>Assigned Shop</span>
                    <strong><?php echo htmlspecialchars($owner_shop ? $owner_shop['name'] : 'No shop linked yet'); ?></strong>
                    <?php if ($owner_shop): ?>
                        <em><?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?> location</em>
                    <?php endif; ?>
                </div>
            </header>

            <?php if ($flash_message !== ''): ?>
                <div class="flash-success"><?php echo htmlspecialchars($flash_message); ?></div>
            <?php endif; ?>

            <?php if (!$owner_shop): ?>
                <section class="empty-state">
                    <h2>No junkshop linked yet</h2>
                    <p>This owner account does not have a shop profile assigned yet. Create the account again through the owner signup flow or link a shop record with this owner user ID in the database.</p>
                </section>
            <?php else: ?>
                <?php if ($page === 'dashboard'): ?>
                    <section class="owner-dashboard-hero">
                        <div>
                            <p class="eyebrow">Today At A Glance</p>
                            <h2><?php echo htmlspecialchars($owner_shop['name']); ?></h2>
                            <p><?php echo htmlspecialchars($owner_shop['address']); ?></p>
                        </div>
                        <div class="hero-status-grid">
                            <div>
                                <span>Shop Status</span>
                                <strong><?php echo htmlspecialchars($owner_shop['status']); ?></strong>
                            </div>
                            <div>
                                <span>Map Approval</span>
                                <strong><?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?></strong>
                            </div>
                            <div>
                                <span>Open Queue</span>
                                <strong><?php echo $pending_count; ?></strong>
                            </div>
                        </div>
                    </section>

                    <section class="stats-grid">
                        <article class="stat-card accent-gold">
                            <span>Pending Requests</span>
                            <strong><?php echo $pending_count; ?></strong>
                            <p>Transactions waiting for your decision.</p>
                        </article>
                        <article class="stat-card accent-green">
                            <span>Accepted Deals</span>
                            <strong><?php echo $accepted_count; ?></strong>
                            <p>Requests already confirmed by your shop.</p>
                        </article>
                        <article class="stat-card accent-red">
                            <span>Declined Deals</span>
                            <strong><?php echo $declined_count; ?></strong>
                            <p>Requests your team chose not to process.</p>
                        </article>
                        <article class="stat-card accent-blue">
                            <span>Accepted Value</span>
                            <strong>₱<?php echo number_format($total_earnings, 2); ?></strong>
                            <p>Total based on accepted transaction amounts.</p>
                        </article>
                    </section>

                    <section class="owner-metric-strip">
                        <article>
                            <span>Pending Value</span>
                            <strong>₱<?php echo number_format($pending_value, 2); ?></strong>
                        </article>
                        <article>
                            <span>Total Request Weight</span>
                            <strong><?php echo number_format($total_weight_kg, 2); ?> kg</strong>
                        </article>
                        <article>
                            <span>Average Request</span>
                            <strong><?php echo number_format($average_weight_kg, 2); ?> kg</strong>
                        </article>
                        <article>
                            <span>Acceptance Rate</span>
                            <strong><?php echo $acceptance_rate; ?>%</strong>
                        </article>
                    </section>

                    <section class="panel-grid">
                        <article class="panel-card">
                            <div class="panel-head">
                                <h2>Shop Snapshot</h2>
                                <a href="owner.php?page=shop-profile">Edit profile</a>
                            </div>
                            <dl class="shop-details">
                                <div><dt>Name</dt><dd><?php echo htmlspecialchars($owner_shop['name']); ?></dd></div>
                                <div><dt>Address</dt><dd><?php echo htmlspecialchars($owner_shop['address']); ?></dd></div>
                                <div><dt>Phone</dt><dd><?php echo htmlspecialchars($owner_shop['phone']); ?></dd></div>
                                <div><dt>Hours</dt><dd><?php echo htmlspecialchars($owner_shop['hours']); ?></dd></div>
                                <div><dt>Status</dt><dd><?php echo htmlspecialchars($owner_shop['status']); ?></dd></div>
                                <div><dt>Map Approval</dt><dd><?php echo htmlspecialchars(isset($owner_shop['approval_status']) ? $owner_shop['approval_status'] : 'Approved'); ?></dd></div>
                                <div><dt>Business Permit</dt><dd><?php echo htmlspecialchars(!empty($owner_shop['business_permit_no']) ? $owner_shop['business_permit_no'] : 'Not provided'); ?></dd></div>
                                <div><dt>Valid ID</dt><dd><?php echo htmlspecialchars((!empty($owner_shop['valid_id_type']) ? $owner_shop['valid_id_type'] : 'ID') . ' - ' . (!empty($owner_shop['valid_id_no']) ? $owner_shop['valid_id_no'] : 'Not provided')); ?></dd></div>
                                <div><dt>Business Registration</dt><dd><?php echo htmlspecialchars(!empty($owner_shop['registration_no']) ? $owner_shop['registration_no'] : 'Not provided'); ?></dd></div>
                            </dl>
                        </article>

                        <article class="panel-card">
                            <div class="panel-head">
                                <h2>Requests Needing Action</h2>
                                <a href="owner.php?page=transactions">Open queue</a>
                            </div>
                            <?php if (count($recent_pending_transactions) === 0): ?>
                                <p class="muted-copy">No pending requests need a decision right now.</p>
                            <?php else: ?>
                                <div class="compact-list">
                                    <?php foreach (array_slice($recent_pending_transactions, 0, 5) as $transaction): ?>
                                        <div class="compact-item">
                                            <div>
                                                <strong><?php echo htmlspecialchars($transaction['user_name']); ?></strong>
                                                <span><?php echo htmlspecialchars($transaction['item_name']); ?> · <?php echo number_format((float) $transaction['quantity_kg'], 2); ?> kg</span>
                                            </div>
                                            <div class="compact-actions">
                                                <b class="status-pill status-pending">Pending</b>
                                                <a class="action-link accept" href="owner.php?page=transactions&amp;accept_transaction=<?php echo (int) $transaction['id']; ?>" onclick="return confirm('Accept this transaction?')">Accept</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    </section>

                    <section class="panel-grid owner-dashboard-secondary">
                        <article class="panel-card">
                            <div class="panel-head">
                                <h2>Recent Activity</h2>
                                <a href="owner.php?page=transactions">View all</a>
                            </div>
                            <?php if ($transaction_count === 0): ?>
                                <p class="muted-copy">Transactions from users will appear here once they choose your junkshop.</p>
                            <?php else: ?>
                                <div class="activity-timeline">
                                    <?php foreach (array_slice($transactions, 0, 6) as $transaction): ?>
                                        <div class="activity-item">
                                            <span class="activity-dot status-<?php echo htmlspecialchars(strtolower((string) $transaction['status'])); ?>"></span>
                                            <div>
                                                <strong><?php echo htmlspecialchars($transaction['item_name']); ?> from <?php echo htmlspecialchars($transaction['user_name']); ?></strong>
                                                <small><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($transaction['created_at']))); ?> · ₱<?php echo number_format((float) $transaction['total_amount'], 2); ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </article>

                        <article class="panel-card quick-actions-card">
                            <div class="panel-head">
                                <h2>Quick Actions</h2>
                            </div>
                            <div class="quick-actions">
                                <a href="owner.php?page=transactions">Review Transactions</a>
                                <a href="owner.php?page=products">Manage Products</a>
                                <a href="owner.php?page=shop-profile">Update Shop Profile</a>
                                <a href="logout.php?portal=owner">Log Out</a>
                            </div>
                        </article>
                    </section>
                <?php elseif ($page === 'transactions'): ?>
                    <section class="panel-card">
                        <div class="panel-head">
                            <h2>Incoming Transactions</h2>
                            <p><?php echo count($transactions); ?> total records for <?php echo htmlspecialchars($owner_shop['name']); ?></p>
                        </div>

                        <?php if (count($transactions) === 0): ?>
                            <p class="muted-copy">No transactions found for this junkshop yet.</p>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Item</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transactions as $transaction): ?>
                                            <?php $status_key = strtolower((string) $transaction['status']); ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($transaction['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($transaction['category']); ?></td>
                                                <td><?php echo number_format((float) $transaction['quantity_kg'], 2); ?> kg</td>
                                                <td>₱<?php echo number_format((float) $transaction['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="status-pill status-<?php echo htmlspecialchars($status_key); ?>">
                                                        <?php echo htmlspecialchars($transaction['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($status_key === 'pending'): ?>
                                                        <div class="action-row">
                                                            <a class="action-link accept" href="owner.php?page=transactions&amp;accept_transaction=<?php echo (int) $transaction['id']; ?>" onclick="return confirm('Accept this transaction?')">Accept</a>
                                                            <a class="action-link decline" href="owner.php?page=transactions&amp;decline_transaction=<?php echo (int) $transaction['id']; ?>" onclick="return confirm('Decline this transaction?')">Decline</a>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="muted-copy">Completed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php elseif ($page === 'products'): ?>
                    <section class="panel-card">
                        <div class="panel-head">
                            <div>
                                <h2>Listed Products</h2>
                                <p><?php echo count($owner_products); ?> products shown to users for <?php echo htmlspecialchars($owner_shop['name']); ?></p>
                            </div>
                        </div>

                        <form class="profile-form" action="owner.php?page=products" method="POST">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="product-name">Product Name</label>
                                    <input type="text" id="product-name" name="item_name" placeholder="Plastic Bottles" required>
                                </div>
                                <div class="field">
                                    <label for="product-category">Category</label>
                                    <input type="text" id="product-category" name="category" placeholder="Plastic" required>
                                </div>
                                <div class="field">
                                    <label for="product-price">Price Per Kg</label>
                                    <input type="number" id="product-price" name="price_per_kg" min="0" step="0.01" placeholder="12.00" required>
                                </div>
                                <div class="field">
                                    <label for="product-status">Status</label>
                                    <select id="product-status" name="availability_status" required>
                                        <option value="Available">Available</option>
                                        <option value="Limited">Limited</option>
                                        <option value="Unavailable">Unavailable</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" name="add_shop_product">Add Product</button>
                        </form>

                        <?php if (count($owner_products) === 0): ?>
                            <p class="muted-copy">No products listed yet. Add products here so users can see what this junkshop accepts.</p>
                        <?php else: ?>
                            <div class="table-wrap owner-products-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($owner_products as $product): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($product['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                                <td>₱<?php echo number_format((float) $product['price_per_kg'], 2); ?>/kg</td>
                                                <td><span class="status-pill status-<?php echo strtolower(htmlspecialchars($product['availability_status'])); ?>"><?php echo htmlspecialchars($product['availability_status']); ?></span></td>
                                                <td>
                                                    <a class="action-link decline" href="owner.php?page=products&amp;delete_product=<?php echo (int) $product['id']; ?>" onclick="return confirm('Remove this product?')">Remove</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="panel-card">
                        <div class="panel-head">
                            <h2>Update Shop Profile</h2>
                            <p>Location changes need admin approval before appearing on the user map.</p>
                        </div>

                        <form class="profile-form" action="owner.php?page=shop-profile" method="POST">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="shop-name">Junkshop Name</label>
                                    <input type="text" id="shop-name" name="shop_name" value="<?php echo htmlspecialchars($owner_shop['name']); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="shop-phone">Phone Number</label>
                                    <input type="text" id="shop-phone" name="shop_phone" value="<?php echo htmlspecialchars($owner_shop['phone']); ?>" required>
                                </div>
                                <div class="field field-wide">
                                    <label for="shop-address">Address</label>
                                    <input type="text" id="shop-address" name="shop_address" value="<?php echo htmlspecialchars($owner_shop['address']); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="shop-hours">Operating Hours</label>
                                    <input type="text" id="shop-hours" name="shop_hours" value="<?php echo htmlspecialchars($owner_shop['hours']); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="shop-status">Status</label>
                                    <select id="shop-status" name="shop_status" required>
                                        <?php
                                        $status_options = ['Open', 'Closed', 'Closes 6PM', 'Pickup Full'];
                                        foreach ($status_options as $status_option):
                                        ?>
                                            <option value="<?php echo htmlspecialchars($status_option); ?>" <?php echo $owner_shop['status'] === $status_option ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($status_option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="shop-lat">Latitude</label>
                                    <input type="number" id="shop-lat" name="shop_lat" value="<?php echo htmlspecialchars($owner_shop['lat']); ?>" step="0.0000001" required>
                                </div>
                                <div class="field">
                                    <label for="shop-lng">Longitude</label>
                                    <input type="number" id="shop-lng" name="shop_lng" value="<?php echo htmlspecialchars($owner_shop['lng']); ?>" step="0.0000001" required>
                                </div>
                            </div>

                            <button type="submit" name="update_shop_profile">Save Shop Changes</button>
                        </form>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
