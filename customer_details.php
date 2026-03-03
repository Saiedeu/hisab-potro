<?php
/*
[Customer Details Page]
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

// Get customer ID
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($customer_id === 0) {
    header('Location: customers.php');
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get customer details
$customer_stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND created_by = ?");
$customer_stmt->execute([$customer_id, $_SESSION['user_id']]);
$customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header('Location: customers.php');
    exit();
}

// Get customer's debts
$debts_stmt = $db->prepare("
    SELECT * FROM debts 
    WHERE customer_id = ? 
    ORDER BY created_at DESC
");
$debts_stmt->execute([$customer_id]);
$debts = $debts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary
$summary_stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN debt_type = 'given' THEN amount ELSE 0 END), 0) as total_given,
        COALESCE(SUM(CASE WHEN debt_type = 'taken' THEN amount ELSE 0 END), 0) as total_taken,
        COUNT(*) as total_transactions
    FROM debts 
    WHERE customer_id = ?
");
$summary_stmt->execute([$customer_id]);
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

$net_balance = $summary['total_given'] - $summary['total_taken'];
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>গ্রাহকের বিবরণ - হিসাব পত্র</title>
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
                    <a href="customers.php" class="flex items-center space-x-3">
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
        <!-- Customer Info Card -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-blue-500 rounded-full flex items-center justify-center text-white font-bold text-2xl bangla-font">
                        <?php echo mb_substr($customer['name'], 0, 1); ?>
                    </div>
                    <div class="ml-4">
                        <h2 class="text-2xl font-bold text-gray-800 bangla-font"><?php echo htmlspecialchars($customer['name']); ?></h2>
                        <?php if ($customer['village']): ?>
                            <p class="text-gray-600 bangla-font">
                                <i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($customer['village']); ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($customer['phone']): ?>
                            <p class="text-gray-600 bangla-font">
                                <i class="fas fa-phone mr-1"></i><?php echo htmlspecialchars($customer['phone']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex space-x-2">
                    <a href="add_debt.php?customer=<?php echo $customer['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-plus mr-2"></i>নতুন বাকি
                    </a>
                    <a href="customers.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-list mr-2"></i>সব গ্রাহক
                    </a>
                </div>
            </div>

            <?php if ($customer['address']): ?>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 bangla-font">
                        <i class="fas fa-home mr-2"></i>
                        <strong>ঠিকানা:</strong> <?php echo htmlspecialchars($customer['address']); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm bangla-font">মোট লেনদেন</p>
                        <p class="text-2xl font-bold text-gray-800 bangla-font"><?php echo $summary['total_transactions']; ?></p>
                    </div>
                    <i class="fas fa-exchange-alt text-blue-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm bangla-font">বাকি দেয়া</p>
                        <p class="text-2xl font-bold text-green-600 bangla-font">৳<?php echo number_format($summary['total_given'], 2); ?></p>
                    </div>
                    <i class="fas fa-arrow-up text-green-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm bangla-font">বাকি নেয়া</p>
                        <p class="text-2xl font-bold text-red-600 bangla-font">৳<?php echo number_format($summary['total_taken'], 2); ?></p>
                    </div>
                    <i class="fas fa-arrow-down text-red-500 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm bangla-font">নেট বাকি</p>
                        <p class="text-2xl font-bold <?php echo $net_balance >= 0 ? 'text-green-600' : 'text-red-600'; ?> bangla-font">
                            ৳<?php echo number_format(abs($net_balance), 2); ?>
                        </p>
                    </div>
                    <i class="fas fa-balance-scale text-purple-500 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Transaction History -->
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-6 bangla-font">লেনদেনের ইতিহাস</h3>
            
            <?php if (empty($debts)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-history text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-500 bangla-font">কোন লেনদেন পাওয়া যায়নি</p>
                    <a href="add_debt.php?customer=<?php echo $customer['id']; ?>" class="mt-4 inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-plus mr-2"></i>প্রথম লেনদেন যোগ করুন
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b-2 border-gray-200">
                                <th class="text-left py-3 px-4 bangla-font">তারিখ</th>
                                <th class="text-left py-3 px-4 bangla-font">বিবরণ</th>
                                <th class="text-center py-3 px-4 bangla-font">ধরন</th>
                                <th class="text-right py-3 px-4 bangla-font">পরিমাণ</th>
                                <th class="text-center py-3 px-4 bangla-font">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($debts as $debt): ?>
                                <tr class="border-b hover:bg-gray-50 transition-colors">
                                    <td class="py-3 px-4 bangla-font"><?php echo date('d/m/Y h:i A', strtotime($debt['created_at'])); ?></td>
                                    <td class="py-3 px-4 bangla-font"><?php echo htmlspecialchars($debt['description'] ?: 'N/A'); ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-3 py-1 rounded-full text-sm bangla-font <?php echo $debt['debt_type'] == 'given' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $debt['debt_type'] == 'given' ? 'বাকি দেয়া' : 'বাকি নেয়া'; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right bangla-font font-bold <?php echo $debt['debt_type'] == 'given' ? 'text-green-600' : 'text-red-600'; ?>">
                                        ৳<?php echo number_format($debt['amount'], 2); ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button onclick="editDebt(<?php echo $debt['id']; ?>)" class="text-blue-600 hover:text-blue-800 mr-2">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteDebt(<?php echo $debt['id']; ?>)" class="text-red-600 hover:text-red-800">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- JavaScript -->
    <script>
        function editDebt(id) {
            // Implementation for edit debt
            alert('এডিট ফিচার শীঘ্রই আসছে!');
        }

        function deleteDebt(id) {
            if (confirm('আপনি কি নিশ্চিত যে এই লেনদেনটি মুছে ফেলতে চান?')) {
                window.location.href = 'delete_debt.php?id=' + id;
            }
        }
    </script>
</body>
</html>
