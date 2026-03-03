<?php
/*
[All Debts Page]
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

// Search and filter variables
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$debt_type = isset($_GET['debt_type']) ? $_GET['debt_type'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["(d.created_by = ? OR c.created_by = ?)"];
$params = [$_SESSION['user_id'], $_SESSION['user_id']];

if (!empty($search)) {
    $where_conditions[] = "(c.name LIKE ? OR c.phone LIKE ? OR c.village LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($debt_type)) {
    $where_conditions[] = "d.debt_type = ?";
    $params[] = $debt_type;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(d.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(d.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total count
$count_stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM debts d 
    JOIN customers c ON d.customer_id = c.id 
    $where_clause
");
$count_stmt->execute($params);
$total_debts = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_debts / $limit);

// Get debts with customer info
$debts_stmt = $db->prepare("
    SELECT d.*, c.name as customer_name, c.phone, c.village 
    FROM debts d 
    JOIN customers c ON d.customer_id = c.id 
    $where_clause
    ORDER BY d.created_at DESC
    LIMIT ? OFFSET ?
");
$params_with_pagination = array_merge($params, [$limit, $offset]);
$debts_stmt->execute($params_with_pagination);
$debts = $debts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics
$summary_stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN d.debt_type = 'given' THEN d.amount ELSE 0 END), 0) as total_given,
        COALESCE(SUM(CASE WHEN d.debt_type = 'taken' THEN d.amount ELSE 0 END), 0) as total_taken,
        COUNT(*) as total_transactions
    FROM debts d 
    JOIN customers c ON d.customer_id = c.id 
    $where_clause
");
$summary_stmt->execute($params);
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>সব লেনদেন - হিসাব পত্র</title>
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
        <!-- Page Title -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-orange-600 rounded-full mb-4">
                <i class="fas fa-list text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-800 bangla-font">সব লেনদেন</h2>
            <p class="text-gray-600 mt-2 bangla-font">সমস্ত বাকির হিসাব দেখুন</p>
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
                        <p class="text-2xl font-bold text-purple-600 bangla-font">
                            ৳<?php echo number_format($summary['total_given'] - $summary['total_taken'], 2); ?>
                        </p>
                    </div>
                    <i class="fas fa-balance-scale text-purple-500 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Search and Filter Card -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <form method="GET" action="" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="search">
                            গ্রাহক খুঁজুন
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-search text-gray-400"></i>
                            </span>
                            <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 bangla-font" 
                                   id="search" name="search" type="text" placeholder="নাম, ফোন বা গ্রাম..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="debt_type">
                            লেনদেনের ধরন
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-exchange-alt text-gray-400"></i>
                            </span>
                            <select class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 bangla-font appearance-none" 
                                    id="debt_type" name="debt_type">
                                <option value="">সব</option>
                                <option value="given" <?php echo $debt_type == 'given' ? 'selected' : ''; ?>>বাকি দেয়া</option>
                                <option value="taken" <?php echo $debt_type == 'taken' ? 'selected' : ''; ?>>বাকি নেয়া</option>
                            </select>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="date_from">
                            তারিখ থেকে
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-calendar text-gray-400"></i>
                            </span>
                            <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 bangla-font" 
                                   id="date_from" name="date_from" type="date" 
                                   value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="date_to">
                            তারিখ পর্যন্ত
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-calendar text-gray-400"></i>
                            </span>
                            <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 bangla-font" 
                                   id="date_to" name="date_to" type="date" 
                                   value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </div>
                </div>

                <div class="flex space-x-4">
                    <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-search mr-2"></i>খুঁজুন
                    </button>
                    <a href="all_debts.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-times mr-2"></i>মুছুন
                    </a>
                    <a href="add_debt.php" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-plus mr-2"></i>নতুন লেনদেন
                    </a>
                </div>
            </form>
        </div>

        <!-- Results Summary -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
            <div class="flex justify-between items-center">
                <p class="text-gray-700 bangla-font">
                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                    <?php echo $total_debts; ?> টি লেনদেন পাওয়া গেছে
                    <?php if (!empty($search) || !empty($debt_type) || !empty($date_from) || !empty($date_to)): ?>
                        - ফিল্টার প্রয়োগ করা হয়েছে
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Debts List -->
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <?php if (empty($debts)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-history text-gray-300 text-6xl mb-4"></i>
                    <p class="text-gray-500 text-lg bangla-font">কোন লেনদেন পাওয়া যায়নি</p>
                    <a href="add_debt.php" class="mt-4 inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-plus mr-2"></i>প্রথম লেনদেন যোগ করুন
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b-2 border-gray-200">
                                <th class="text-left py-3 px-4 bangla-font">তারিখ</th>
                                <th class="text-left py-3 px-4 bangla-font">গ্রাহক</th>
                                <th class="text-left py-3 px-4 bangla-font">গ্রাম</th>
                                <th class="text-left py-3 px-4 bangla-font">ফোন</th>
                                <th class="text-left py-3 px-4 bangla-font">বিবরণ</th>
                                <th class="text-center py-3 px-4 bangla-font">ধরন</th>
                                <th class="text-right py-3 px-4 bangla-font">পরিমাণ</th>
                                <th class="text-center py-3 px-4 bangla-font">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($debts as $debt): ?>
                                <tr class="border-b hover:bg-gray-50 transition-colors">
                                    <td class="py-3 px-4 bangla-font"><?php echo date('d/m/Y', strtotime($debt['created_at'])); ?></td>
                                    <td class="py-3 px-4 bangla-font font-medium">
                                        <a href="customer_details.php?id=<?php echo $debt['customer_id']; ?>" class="text-blue-600 hover:text-blue-800">
                                            <?php echo htmlspecialchars($debt['customer_name']); ?>
                                        </a>
                                    </td>
                                    <td class="py-3 px-4 bangla-font"><?php echo htmlspecialchars($debt['village'] ?: 'N/A'); ?></td>
                                    <td class="py-3 px-4 bangla-font"><?php echo htmlspecialchars($debt['phone'] ?: 'N/A'); ?></td>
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
                                        <a href="customer_details.php?id=<?php echo $debt['customer_id']; ?>" class="text-blue-600 hover:text-blue-800 mr-2" title="গ্রাহকের বিবরণ">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button onclick="deleteDebt(<?php echo $debt['id']; ?>)" class="text-red-600 hover:text-red-800" title="মুছুন">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="mt-8 flex justify-center">
                        <nav class="flex space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                                   class="px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors bangla-font">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                                   class="px-3 py-2 <?php echo $i == $page ? 'bg-orange-600 text-white' : 'bg-gray-200 hover:bg-gray-300 text-gray-700'; ?> rounded-lg transition-colors bangla-font">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                                   class="px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors bangla-font">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- JavaScript -->
    <script>
        function deleteDebt(id) {
            if (confirm('আপনি কি নিশ্চিত যে এই লেনদেনটি মুছে ফেলতে চান?')) {
                window.location.href = 'delete_debt.php?id=' + id;
            }
        }
    </script>
</body>
</html>
