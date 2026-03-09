<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$id = intval($_GET['id'] ?? 0);
$groups = $conn->query("SELECT * FROM account_groups ORDER BY group_name")->fetchAll();
$error = '';

$stmt = $conn->prepare("SELECT * FROM ledgers WHERE ledger_id = ?");
$stmt->execute([$id]);
$ledger = $stmt->fetch();

if (!$ledger) {
    $_SESSION['error'] = 'Ledger फेला परेन!';
    header('Location: ledgers.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = trim($_POST['ledger_code']);
    $name = trim($_POST['ledger_name']);
    $group_id = $_POST['group_id'];
    $opening_balance = floatval($_POST['opening_balance']);
    $balance_type = $_POST['opening_balance_type'];
    $current_balance = floatval($_POST['current_balance']);

    if (empty($code) || empty($name) || empty($group_id)) {
        $error = 'सबै अनिवार्य fields भर्नुहोस्!';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE ledgers SET ledger_code=?, ledger_name=?, group_id=?, opening_balance=?, opening_balance_type=?, current_balance=? WHERE ledger_id=?");
            $stmt->execute([$code, $name, $group_id, $opening_balance, $balance_type, $current_balance, $id]);
            $_SESSION['success'] = '"' . $name . '" Ledger सफलतापूर्वक अपडेट भयो!';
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
    <title>Edit Ledger - Accounting System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-header">
            <div>
                <h1>✏️ Ledger Edit गर्नुहोस्</h1>
                <div class="page-subtitle"><?php echo htmlspecialchars($ledger['ledger_name']); ?> सम्पादन गर्नुहोस्</div>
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
                        <input type="text" name="ledger_code" required value="<?php echo htmlspecialchars($_POST['ledger_code'] ?? $ledger['ledger_code']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Ledger Name <span class="required">*</span></label>
                        <input type="text" name="ledger_name" required value="<?php echo htmlspecialchars($_POST['ledger_name'] ?? $ledger['ledger_name']); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Account Group <span class="required">*</span></label>
                    <select name="group_id" required>
                        <option value="">-- Group छान्नुहोस् --</option>
                        <?php foreach ($groups as $g): ?>
                        <option value="<?php echo $g['group_id']; ?>" <?php echo ($ledger['group_id'] == $g['group_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($g['group_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Opening Balance</label>
                        <input type="number" step="0.01" min="0" name="opening_balance" value="<?php echo $ledger['opening_balance']; ?>">
                    </div>
                    <div class="form-group">
                        <label>Balance Type</label>
                        <select name="opening_balance_type">
                            <option value="Dr" <?php echo ($ledger['opening_balance_type'] == 'Dr') ? 'selected' : ''; ?>>Debit (Dr)</option>
                            <option value="Cr" <?php echo ($ledger['opening_balance_type'] == 'Cr') ? 'selected' : ''; ?>>Credit (Cr)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Current Balance</label>
                    <input type="number" step="0.01" name="current_balance" value="<?php echo $ledger['current_balance']; ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">💾 Update गर्नुहोस्</button>
                    <a href="ledgers.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
