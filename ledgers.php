<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$ledgers = $conn->query("SELECT l.*, ag.group_name FROM ledgers l LEFT JOIN account_groups ag ON l.group_id = ag.group_id ORDER BY l.ledger_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ledgers - Accounting System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-header">
            <div>
                <h1>📒 Ledgers</h1>
                <div class="page-subtitle">सबै खाताहरूको सूची</div>
            </div>
            <a href="ledger_add.php" class="btn">➕ नयाँ Ledger थप्नुहोस्</a>
        </div>

        <?php if ($success): ?>
            <div class="message success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Ledger Name</th>
                        <th>Group</th>
                        <th>Opening Balance</th>
                        <th>Current Balance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($ledgers) > 0): ?>
                        <?php foreach ($ledgers as $l): ?>
                        <tr>
                            <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:4px;font-size:13px;"><?php echo htmlspecialchars($l['ledger_code']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($l['ledger_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($l['group_name'] ?? 'N/A'); ?></td>
                            <td>
                                रु <?php echo number_format($l['opening_balance'], 2); ?>
                                <span class="balance-tag <?php echo strtolower($l['opening_balance_type'] ?? 'dr'); ?>">
                                    <?php echo htmlspecialchars($l['opening_balance_type'] ?? 'Dr'); ?>
                                </span>
                            </td>
                            <td><strong>रु <?php echo number_format($l['current_balance'], 2); ?></strong></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="ledger_edit.php?id=<?php echo $l['ledger_id']; ?>" class="btn btn-small">✏️ Edit</a>
                                    <a href="ledger_delete.php?id=<?php echo $l['ledger_id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('के यो Ledger मेट्ने?')">🗑️ Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row"><td colspan="6">📭 कुनै Ledger छैन। पहिलो Ledger थप्नुहोस्!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
