<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

$vouchers = $conn->query("SELECT v.*, vt.type_name FROM vouchers v LEFT JOIN voucher_types vt ON v.voucher_type_id = vt.voucher_type_id ORDER BY v.voucher_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vouchers - Accounting System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-header">
            <div>
                <h1>📝 Vouchers</h1>
                <div class="page-subtitle">सबै भौचरहरूको सूची</div>
            </div>
            <a href="voucher_add.php" class="btn">➕ नयाँ Voucher थप्नुहोस्</a>
        </div>

        <?php if ($success): ?>
            <div class="message success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Voucher No</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Narration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vouchers) > 0): ?>
                        <?php foreach ($vouchers as $v): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($v['voucher_no']); ?></strong></td>
                            <td><?php echo htmlspecialchars($v['voucher_date']); ?></td>
                            <td><span class="type-badge"><?php echo htmlspecialchars($v['type_name'] ?? 'N/A'); ?></span></td>
                            <td><strong>रु <?php echo number_format($v['total_amount'], 2); ?></strong></td>
                            <td style="color:var(--text-muted);font-size:13px;"><?php echo htmlspecialchars($v['narration'] ?? '—'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row"><td colspan="5">📭 कुनै Voucher छैन। पहिलो Voucher थप्नुहोस्!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
