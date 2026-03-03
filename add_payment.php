<?php
/*
[Add Payment Page]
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

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get customers for dropdown
$customers_stmt = $db->prepare("SELECT * FROM customers WHERE created_by = ? ORDER BY name ASC");
$customers_stmt->execute([$_SESSION['user_id']]);
$customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get collectors for dropdown
$collectors_stmt = $db->prepare("
    SELECT c.*, u.name 
    FROM collectors c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.is_active = 1
");
$collectors_stmt->execute();
$collectors = $collectors_stmt->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_POST['customer_id'];
    $debt_id = $_POST['debt_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $payment_details = trim($_POST['payment_details']);
    $description = trim($_POST['description']);
    $collector_id = !empty($_POST['collector_id']) ? $_POST['collector_id'] : null;
    $payment_date = $_POST['payment_date'];
    
    // Validation
    if (empty($customer_id) || empty($debt_id) || empty($amount) || $amount <= 0) {
        $error = 'সব তথ্য সঠিকভাবে পূরণ করুন!';
    } else {
        try {
            $db->beginTransaction();
            
            // Get debt info
            $debt_stmt = $db->prepare("SELECT * FROM debts WHERE id = ?");
            $debt_stmt->execute([$debt_id]);
            $debt = $debt_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$debt) {
                throw new Exception('ঋণ তথ্য পাওয়া যায়নি!');
            }
            
            // Calculate commission
            $commission_amount = 0;
            if ($collector_id) {
                $collector_stmt = $db->prepare("SELECT commission_rate FROM collectors WHERE id = ?");
                $collector_stmt->execute([$collector_id]);
                $collector = $collector_stmt->fetch(PDO::FETCH_ASSOC);
                if ($collector) {
                    $commission_amount = ($amount * $collector['commission_rate']) / 100;
                }
            }
            
            // Generate receipt number
            $receipt_no = 'RCP' . date('Ymd') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
            
            // Add payment
            $payment_stmt = $db->prepare("
                INSERT INTO payments (debt_id, customer_id, amount, payment_method, payment_details, description, collector_id, commission_amount, receipt_no, payment_date, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $payment_stmt->execute([$debt_id, $customer_id, $amount, $payment_method, $payment_details, $description, $collector_id, $commission_amount, $receipt_no, $payment_date, $_SESSION['user_id']]);
            
            // Update debt status
            $paid_amount_stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as paid FROM payments WHERE debt_id = ?");
            $paid_amount_stmt->execute([$debt_id]);
            $paid_amount = $paid_amount_stmt->fetch(PDO::FETCH_ASSOC)['paid'];
            
            $status = 'pending';
            if ($paid_amount >= $debt['amount']) {
                $status = 'paid';
            } elseif ($paid_amount > 0) {
                $status = 'partial';
            }
            
            $update_debt_stmt = $db->prepare("UPDATE debts SET status = ?, updated_at = NOW() WHERE id = ?");
            $update_debt_stmt->execute([$status, $debt_id]);
            
            // Add notification
            $notification_stmt = $db->prepare("
                INSERT INTO notifications (user_id, customer_id, type, title, message) 
                VALUES (?, ?, 'payment_received', 'পেমেন্ট গৃহীত হয়েছে', ?)
            ");
            $customer_stmt = $db->prepare("SELECT name FROM customers WHERE id = ?");
            $customer_stmt->execute([$customer_id]);
            $customer_name = $customer_stmt->fetch(PDO::FETCH_ASSOC)['name'];
            
            $message = "{$customer_name} এর কাছ থেকে ৳{$amount} পেমেন্ট গৃহীত হয়েছে। রশিদ নম্বর: {$receipt_no}";
            $notification_stmt->execute([$_SESSION['user_id'], $customer_id, $message]);
            
            $db->commit();
            $success = "পেমেন্ট সফলভাবে যোগ করা হয়েছে! রশিদ নম্বর: {$receipt_no}";
            
            // Clear form
            $_POST = array();
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'পেমেন্ট যোগ করতে সমস্যা হয়েছে: ' . $e->getMessage();
        }
    }
}

// Get customer debts for dropdown
$customer_debts = [];
if (isset($_POST['customer_id']) && !empty($_POST['customer_id'])) {
    $debts_stmt = $db->prepare("
        SELECT d.*, 
               (d.amount - COALESCE(SUM(p.amount), 0)) as remaining_amount
        FROM debts d 
        LEFT JOIN payments p ON d.id = p.debt_id 
        WHERE d.customer_id = ? AND d.debt_type = 'given' AND d.status != 'paid'
        GROUP BY d.id
        HAVING remaining_amount > 0
        ORDER BY d.created_at ASC
    ");
    $debts_stmt->execute([$_POST['customer_id']]);
    $customer_debts = $debts_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পেমেন্ট যোগ করুন - হিসাব পত্র</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        .bangla-font { font-family: 'Hind Siliguri', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-green-50 to-blue-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <a href="index.php" class="flex items-center space-x-3">
                        <i class="fas fa-arrow-left text-gray-600 hover:text-gray-800"></i>
                        <i class="fas fa-calculator text-green-600 text-2xl"></i>
                        <h1 class="text-2xl font-bold text-gray-800 bangla-font">হিসাব পত্র</h1>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600 bangla-font">স্বাগতম, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="index.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-home mr-2"></i>হোম
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Page Title -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-teal-600 rounded-full mb-4">
                    <i class="fas fa-money-bill-wave text-white text-2xl"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-800 bangla-font">পেমেন্ট যোগ করুন</h2>
                <p class="text-gray-600 mt-2 bangla-font">গ্রাহকের পেমেন্টের হিসাব যোগ করুন</p>
            </div>

            <!-- Form Card -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 bangla-font">
                        <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 bangla-font">
                        <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="paymentForm" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="customer_id">
                                গ্রাহক নির্বাচন করুন <span class="text-red-500">*</span>
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                    id="customer_id" name="customer_id" required onchange="loadCustomerDebts()">
                                <option value="">গ্রাহক নির্বাচন করুন</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>" <?php echo (isset($_POST['customer_id']) && $_POST['customer_id'] == $customer['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($customer['name']); ?>
                                        <?php echo $customer['village'] ? ' - ' . htmlspecialchars($customer['village']) : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="debt_id">
                                ঋণ নির্বাচন করুন <span class="text-red-500">*</span>
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                    id="debt_id" name="debt_id" required>
                                <option value="">প্রথমে গ্রাহক নির্বাচন করুন</option>
                                <?php foreach ($customer_debts as $debt): ?>
                                    <option value="<?php echo $debt['id']; ?>" data-remaining="<?php echo $debt['remaining_amount']; ?>">
                                        <?php echo date('d/m/Y', strtotime($debt['created_at'])); ?> - ৳<?php echo number_format($debt['remaining_amount'], 2); ?> (বাকি)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="amount">
                                পেমেন্টের পরিমাণ <span class="text-red-500">*</span>
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                   id="amount" name="amount" type="number" step="0.01" min="0" placeholder="০.০০" required>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="payment_method">
                                পেমেন্টের মাধ্যম
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                    id="payment_method" name="payment_method">
                                <option value="cash">নগদ</option>
                                <option value="bank">ব্যাংক</option>
                                <option value="mobile">মোবাইল ব্যাংকিং</option>
                                <option value="check">চেক</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="payment_date">
                                পেমেন্টের তারিখ
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                   id="payment_date" name="payment_date" type="date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="collector_id">
                                কালেক্টর (ঐচ্ছিক)
                            </label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                    id="collector_id" name="collector_id" onchange="calculateCommission()">
                                <option value="">কালেক্টর নির্বাচন করুন</option>
                                <?php foreach ($collectors as $collector): ?>
                                    <option value="<?php echo $collector['id']; ?>" data-commission="<?php echo $collector['commission_rate']; ?>">
                                        <?php echo htmlspecialchars($collector['name']); ?> (<?php echo $collector['commission_rate']; ?>%)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="payment_details">
                                পেমেন্টের বিবরণ
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                   id="payment_details" name="payment_details" type="text" placeholder="ট্রানজেকশন ID, চেক নম্বর ইত্যাদি">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="description">
                            নোট (ঐচ্ছিক)
                        </label>
                        <textarea class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-teal-500 bangla-font" 
                                  id="description" name="description" rows="3" placeholder="অতিরিক্ত তথ্য..."></textarea>
                    </div>

                    <!-- Commission Display -->
                    <div id="commissionInfo" class="hidden bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-500 mt-1 mr-3"></i>
                            <div class="text-sm text-blue-700 bangla-font">
                                <p class="font-semibold">কমিশন হিসাব:</p>
                                <p>কমিশনের পরিমাণ: <span id="commissionAmount" class="font-bold">৳0.00</span></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" class="flex-1 bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 px-4 rounded-lg transition-colors bangla-font">
                            <i class="fas fa-save mr-2"></i>পেমেন্ট যোগ করুন
                        </button>
                        <a href="payments_history.php" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-4 rounded-lg transition-colors text-center bangla-font">
                            <i class="fas fa-history mr-2"></i>পেমেন্ট ইতিহাস
                        </a>
                    </div>
                </form>
            </div>

            <!-- Quick Links -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="add_debt.php" class="bg-green-500 hover:bg-green-600 text-white rounded-lg p-4 text-center transition-colors bangla-font">
                    <i class="fas fa-hand-holding-usd text-2xl mb-2"></i>
                    <p class="font-semibold">নতুন ঋণ</p>
                </a>
                <a href="customers.php" class="bg-purple-500 hover:bg-purple-600 text-white rounded-lg p-4 text-center transition-colors bangla-font">
                    <i class="fas fa-search text-2xl mb-2"></i>
                    <p class="font-semibold">গ্রাহক খুঁজুন</p>
                </a>
                <a href="index.php" class="bg-orange-500 hover:bg-orange-600 text-white rounded-lg p-4 text-center transition-colors bangla-font">
                    <i class="fas fa-dashboard text-2xl mb-2"></i>
                    <p class="font-semibold">ড্যাশবোর্ড</p>
                </a>
            </div>
        </div>
    </main>

    <script>
        function loadCustomerDebts() {
            const customerId = document.getElementById('customer_id').value;
            if (customerId) {
                document.getElementById('paymentForm').submit();
            }
        }

        function calculateCommission() {
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const collectorSelect = document.getElementById('collector_id');
            const selectedOption = collectorSelect.options[collectorSelect.selectedIndex];
            const commissionRate = parseFloat(selectedOption?.dataset.commission) || 0;
            
            if (collectorSelect.value && amount > 0) {
                const commission = (amount * commissionRate) / 100;
                document.getElementById('commissionAmount').textContent = '৳' + commission.toFixed(2);
                document.getElementById('commissionInfo').classList.remove('hidden');
            } else {
                document.getElementById('commissionInfo').classList.add('hidden');
            }
        }

        // Calculate commission when amount changes
        document.getElementById('amount').addEventListener('input', calculateCommission);
    </script>
</body>
</html>
