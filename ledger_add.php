<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$groups = $conn->query("SELECT * FROM account_groups ORDER BY group_name")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = trim($_POST['ledger_code']);
    $name = trim($_POST['ledger_name']);
    $group_id = $_POST['group_id'];
    $opening_balance = floatval($_POST['opening_balance']);
    $balance_type = $_POST['opening_balance_type'];

    if (empty($code) || empty($name) || empty($group_id)) {
        $error = 'सबै अनिवार्य fields भर्नुहोस्!';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO ledgers (ledger_code, ledger_name, group_id, opening_balance, opening_balance_type, current_balance) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$code, $name, $group_id, $opening_balance, $balance_type, $opening_balance]);
            $_SESSION['success'] = '"' . $name . '" Ledger सफलतापूर्वक थपियो!';
            header('Location: ledgers.php');
            exit();
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Ledger - Accounting System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-header">
            <div>
                <h1>➕ नयाँ Ledger थप्नुहोस्</h1>
                <div class="page-subtitle">नयाँ खाता दर्ता गर्नुहोस्</div>
            </div>
            <a href="ledgers.php" class="btn btn-secondary">⬅ फिर्ता जानुहोस्</a>
        </div>

        <?php if ($error): ?>
            <div class="message error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-box">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Ledger Code <span class="required">*</span></label>
                        <input type="text" name="ledger_code" placeholder="e.g. CASH001" required value="<?php echo htmlspecialchars($_POST['ledger_code'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Ledger Name <span class="required">*</span></label>
                        <input type="text" name="ledger_name" placeholder="खाताको नाम" required value="<?php echo htmlspecialchars($_POST['ledger_name'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Account Group <span class="required">*</span></label>
                    <select name="group_id" required>
                        <option value="">-- Group छान्नुहोस् --</option>
                        <?php foreach ($groups as $g): ?>
                        <option value="<?php echo $g['group_id']; ?>" <?php echo (isset($_POST['group_id']) && $_POST['group_id'] == $g['group_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($g['group_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Opening Balance</label>
                        <input type="number" step="0.01" min="0" name="opening_balance" value="<?php echo $_POST['opening_balance'] ?? '0'; ?>">
                    </div>
                    <div class="form-group">
                        <label>Balance Type</label>
                        <select name="opening_balance_type">
                            <option value="Dr">Debit (Dr)</option>
                            <option value="Cr">Credit (Cr)</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">💾 Ledger Save गर्नुहोस्</button>
                    <a href="ledgers.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
