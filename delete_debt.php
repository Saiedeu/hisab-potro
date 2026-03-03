<?php
/*
[Delete Debt Handler]
@Project: Hisab Potro
@author: Saieed Rahman
@copyright: SidMan Solution 2026
*/

session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get debt ID
$debt_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($debt_id === 0) {
    header('Location: all_debts.php');
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Verify debt belongs to user or customer created by user
$verify_stmt = $db->prepare("
    SELECT d.id, d.customer_id 
    FROM debts d 
    JOIN customers c ON d.customer_id = c.id 
    WHERE d.id = ? AND (d.created_by = ? OR c.created_by = ?)
");
$verify_stmt->execute([$debt_id, $_SESSION['user_id'], $_SESSION['user_id']]);
$debt = $verify_stmt->fetch(PDO::FETCH_ASSOC);

if (!$debt) {
    $_SESSION['error'] = 'এই লেনদেনটি মুছে ফেলার অনুমতি নেই!';
    header('Location: all_debts.php');
    exit();
}

// Delete the debt
$delete_stmt = $db->prepare("DELETE FROM debts WHERE id = ?");
if ($delete_stmt->execute([$debt_id])) {
    $_SESSION['success'] = 'লেনদেনটি সফলভাবে মুছে ফেলা হয়েছে!';
} else {
    $_SESSION['error'] = 'লেনদেন মুছে ফেলতে সমস্যা হয়েছে!';
}

// Redirect back to referring page
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'all_debts.php';
header('Location: ' . $referer);
exit();
?>
