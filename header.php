<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-brand">
        🇳🇵 Accounting System
        <span>नेपाली लेखा</span>
    </div>
    <div class="nav-menu">
        <a href="dashboard.php" <?php echo $current_page == 'dashboard.php' ? 'class="active"' : ''; ?>>📊 Dashboard</a>
        <a href="ledgers.php" <?php echo strpos($current_page, 'ledger') !== false ? 'class="active"' : ''; ?>>📒 Ledgers</a>
        <a href="vouchers.php" <?php echo strpos($current_page, 'voucher') !== false ? 'class="active"' : ''; ?>>📝 Vouchers</a>
        <a href="logout.php" class="logout-link">⬅ Logout</a>
    </div>
    <div class="nav-user">
        <span class="nav-user-badge">
            <?php echo htmlspecialchars($_SESSION['full_name']); ?> · <?php echo htmlspecialchars($_SESSION['user_type']); ?>
        </span>
    </div>
</nav>
