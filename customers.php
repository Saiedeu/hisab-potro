<?php
/*
[Customers Search Page]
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
$village_filter = isset($_GET['village']) ? trim($_GET['village']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["created_by = ?"];
$params = [$_SESSION['user_id']];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($village_filter)) {
    $where_conditions[] = "village LIKE ?";
    $params[] = "%$village_filter%";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total count
$count_stmt = $db->prepare("SELECT COUNT(*) as total FROM customers $where_clause");
$count_stmt->execute($params);
$total_customers = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_customers / $limit);

// Get customers with debt summary
$customers_stmt = $db->prepare("
    SELECT c.*, 
           COALESCE(SUM(CASE WHEN d.debt_type = 'given' THEN d.amount ELSE 0 END), 0) as total_given,
           COALESCE(SUM(CASE WHEN d.debt_type = 'taken' THEN d.amount ELSE 0 END), 0) as total_taken,
           (COALESCE(SUM(CASE WHEN d.debt_type = 'given' THEN d.amount ELSE 0 END), 0) - 
            COALESCE(SUM(CASE WHEN d.debt_type = 'taken' THEN d.amount ELSE 0 END), 0)) as net_balance
    FROM customers c
    LEFT JOIN debts d ON c.id = d.customer_id
    $where_clause
    GROUP BY c.id
    ORDER BY c.name ASC
    LIMIT ? OFFSET ?
");
$params_with_pagination = array_merge($params, [$limit, $offset]);
$customers_stmt->execute($params_with_pagination);
$customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique villages for filter
$villages_stmt = $db->prepare("SELECT DISTINCT village FROM customers WHERE created_by = ? AND village != '' ORDER BY village ASC");
$villages_stmt->execute([$_SESSION['user_id']]);
$villages = $villages_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>গ্রাহক তালিকা - হিসাব পত্র</title>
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
            <div class="inline-flex items-center justify-center w-16 h-16 bg-purple-600 rounded-full mb-4">
                <i class="fas fa-search text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-800 bangla-font">গ্রাহক খুঁজুন</h2>
            <p class="text-gray-600 mt-2 bangla-font">নাম, ফোন বা গ্রাম দিয়ে গ্রাহক খুঁজুন</p>
        </div>

        <!-- Search and Filter Card -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <form method="GET" action="" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="search">
                            গ্রাহকের নাম বা ফোন নম্বর
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-search text-gray-400"></i>
                            </span>
                            <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 bangla-font" 
                                   id="search" name="search" type="text" placeholder="নাম বা ফোন নম্বর লিখুন..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="village">
                            গ্রাম/এলাকা
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-map-marker-alt text-gray-400"></i>
                            </span>
                            <select class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-500 bangla-font appearance-none" 
                                    id="village" name="village">
                                <option value="">সব গ্রাম</option>
                                <?php foreach ($villages as $village): ?>
                                    <option value="<?php echo htmlspecialchars($village); ?>" <?php echo $village_filter == $village ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($village); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex space-x-4">
                    <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-search mr-2"></i>খুঁজুন
                    </button>
                    <a href="customers.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-times mr-2"></i>মুছুন
                    </a>
                    <a href="add_customer.php" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-user-plus mr-2"></i>নতুন গ্রাহক
                    </a>
                </div>
            </form>
        </div>

        <!-- Results Summary -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
            <div class="flex justify-between items-center">
                <p class="text-gray-700 bangla-font">
                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                    <?php echo $total_customers; ?> জন গ্রাহক পাওয়া গেছে
                    <?php if (!empty($search) || !empty($village_filter)): ?>
                        - ফিল্টার: 
                        <?php if (!empty($search)) echo '"' . htmlspecialchars($search) . '" '; ?>
                        <?php if (!empty($village_filter)) echo 'গ্রাম: "' . htmlspecialchars($village_filter) . '"'; ?>
                    <?php endif; ?>
                </p>
                <div class="flex space-x-2">
                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm bangla-font">
                        <i class="fas fa-arrow-up mr-1"></i>বাকি দেয়া
                    </span>
                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm bangla-font">
                        <i class="fas fa-arrow-down mr-1"></i>বাকি নেয়া
                    </span>
                </div>
            </div>
        </div>

        <!-- Customers List -->
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <?php if (empty($customers)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-users text-gray-300 text-6xl mb-4"></i>
                    <p class="text-gray-500 text-lg bangla-font">কোন গ্রাহক পাওয়া যায়নি</p>
                    <a href="add_customer.php" class="mt-4 inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition-colors bangla-font">
                        <i class="fas fa-user-plus mr-2"></i>প্রথম গ্রাহক যোগ করুন
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($customers as $customer): ?>
                        <div class="border border-gray-200 rounded-xl p-5 hover:shadow-lg transition-shadow">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex items-center">
                                    <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-blue-500 rounded-full flex items-center justify-center text-white font-bold text-lg bangla-font">
                                        <?php echo mb_substr($customer['name'], 0, 1); ?>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="font-bold text-gray-800 bangla-font"><?php echo htmlspecialchars($customer['name']); ?></h3>
                                        <?php if ($customer['village']): ?>
                                            <p class="text-sm text-gray-600 bangla-font">
                                                <i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($customer['village']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if ($customer['phone']): ?>
                                <p class="text-sm text-gray-600 mb-3 bangla-font">
                                    <i class="fas fa-phone mr-1"></i><?php echo htmlspecialchars($customer['phone']); ?>
                                </p>
                            <?php endif; ?>

                            <div class="border-t pt-3 space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600 bangla-font">বাকি দেয়া:</span>
                                    <span class="font-bold text-green-600 bangla-font">৳<?php echo number_format($customer['total_given'], 2); ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600 bangla-font">বাকি নেয়া:</span>
                                    <span class="font-bold text-red-600 bangla-font">৳<?php echo number_format($customer['total_taken'], 2); ?></span>
                                </div>
                                <div class="flex justify-between items-center pt-2 border-t">
                                    <span class="text-sm font-semibold text-gray-700 bangla-font">নেট বাকি:</span>
                                    <span class="font-bold text-lg <?php echo $customer['net_balance'] >= 0 ? 'text-green-600' : 'text-red-600'; ?> bangla-font">
                                        ৳<?php echo number_format(abs($customer['net_balance']), 2); ?>
                                        <?php if ($customer['net_balance'] >= 0): ?>
                                            <i class="fas fa-arrow-up text-xs"></i>
                                        <?php else: ?>
                                            <i class="fas fa-arrow-down text-xs"></i>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="mt-4 flex space-x-2">
                                <a href="customer_details.php?id=<?php echo $customer['id']; ?>" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white text-sm font-bold py-2 px-3 rounded-lg transition-colors text-center bangla-font">
                                    <i class="fas fa-eye mr-1"></i>বিস্তারিত
                                </a>
                                <a href="add_debt.php?customer=<?php echo $customer['id']; ?>" class="flex-1 bg-green-500 hover:bg-green-600 text-white text-sm font-bold py-2 px-3 rounded-lg transition-colors text-center bangla-font">
                                    <i class="fas fa-plus mr-1"></i>বাকি
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
                                   class="px-3 py-2 <?php echo $i == $page ? 'bg-purple-600 text-white' : 'bg-gray-200 hover:bg-gray-300 text-gray-700'; ?> rounded-lg transition-colors bangla-font">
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
</body>
</html>
