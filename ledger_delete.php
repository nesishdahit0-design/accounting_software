<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

if (!isset($_GET['id'])) {
    header('Location: ledgers.php');
    exit();
}

$ledger_id = $_GET['id'];

try {
    $stmt = $conn->prepare("DELETE FROM ledgers WHERE ledger_id = ?");
    $stmt->execute([$ledger_id]);
    
    $_SESSION['success'] = 'Ledger deleted successfully!';
} catch(PDOException $e) {
    $_SESSION['error'] = 'Error: ' . $e->getMessage();
}

header('Location: ledgers.php');
exit();
?>
