<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$cash_total = $conn->query("SELECT SUM(current_balance) as total FROM ledgers WHERE group_id IN (SELECT group_id FROM account_groups WHERE group_name = 'Cash')")->fetch()['total'] ?? 0;
$bank_total = $conn->query("SELECT SUM(current_balance) as total FROM ledgers WHERE group_id IN (SELECT group_id FROM account_groups WHERE group_name = 'Bank')")->fetch()['total'] ?? 0;
$ledger_count = $conn->query("SELECT COUNT(*) as total FROM ledgers")->fetch()['total'];
$voucher_count = $conn->query("SELECT COUNT(*) as total FROM vouchers")->fetch()['total'];

$vouchers = $conn->query("SELECT v.*, vt.type_name FROM vouchers v LEFT JOIN voucher_types vt ON v.voucher_type_id = vt.voucher_type_id ORDER BY v.voucher_date DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Accounting System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-header">
            <div>
                <h1>📊 Dashboard</h1>
                <div class="page-subtitle">स्वागत छ, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! आजको मिति: <?php echo date('Y-m-d'); ?></div>
            </div>
        </div>

        <div class="cards">
            <div class="card">
                <span class="card-icon">💵</span>
                <h3>Cash Balance</h3>
                <p class="amount green">रु <?php echo number_format($cash_total, 2); ?></p>
            </div>
            <div class="card">
                <span class="card-icon">🏦</span>
                <h3>Bank Balance</h3>
                <p class="amount green">रु <?php echo number_format($bank_total, 2); ?></p>
            </div>
            <div class="card">
                <span class="card-icon">📒</span>
                <h3>Total Ledgers</h3>
                <p class="amount"><?php echo $ledger_count; ?></p>
            </div>
            <div class="card">
                <span class="card-icon">📝</span>
                <h3>Total Vouchers</h3>
                <p class="amount"><?php echo $voucher_count; ?></p>
            </div>
        </div>

        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; margin-top: 8px;">
            <h2 style="margin:0;">🕐 Recent Vouchers</h2>
            <a href="voucher_add.php" class="btn btn-small">➕ New Voucher</a>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Voucher No</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vouchers) > 0): ?>
                        <?php foreach ($vouchers as $v): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($v['voucher_no']); ?></strong></td>
                            <td><?php echo htmlspecialchars($v['voucher_date']); ?></td>
                            <td><span class="type-badge"><?php echo htmlspecialchars($v['type_name'] ?? 'N/A'); ?></span></td>
                            <td>रु <?php echo number_format($v['total_amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row"><td colspan="4">📭 अहिलेसम्म कुनै Voucher छैन। पहिलो Voucher थप्नुहोस्!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
