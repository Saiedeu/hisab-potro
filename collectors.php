<?php
/*
[Collectors Management Page]
@Project: Hisab Potro
@author: Saieed Rahman
@copyright: SidMan Solution 2026
*/

session_start();
require_once 'config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get current user info
$user_stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$current_user = $user_stmt->fetch(PDO::FETCH_ASSOC);

if ($current_user['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Handle form submission for adding new collector
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_collector'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $collector_code = trim($_POST['collector_code']);
    $commission_rate = $_POST['commission_rate'];
    $target_amount = $_POST['target_amount'];
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($collector_code)) {
        $error = 'সব প্রয়োজনীয় তথ্য পূরণ করুন!';
    } else {
        try {
            $db->beginTransaction();
            
            // Create user account
            $user_stmt = $db->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'collector')");
            $user_stmt->execute([$name, $email, md5($password), $phone]);
            $user_id = $db->lastInsertId();
            
            // Create collector profile
            $collector_stmt = $db->prepare("INSERT INTO collectors (user_id, collector_code, commission_rate, target_amount) VALUES (?, ?, ?, ?)");
            $collector_stmt->execute([$user_id, $collector_code, $commission_rate, $target_amount]);
            
            $db->commit();
            $success = 'কালেক্টর সফলভাবে যোগ করা হয়েছে!';
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'কালেক্টর যোগ করতে সমস্যা হয়েছে: ' . $e->getMessage();
        }
    }
}

// Get collectors with performance data
$collectors_stmt = $db->prepare("
    SELECT 
        c.*,
        u.name,
        u.email,
        u.phone,
        u.is_active as user_active,
        COALESCE(SUM(p.amount), 0) as total_collected,
        COALESCE(SUM(p.commission_amount), 0) as total_commission,
        COUNT(DISTINCT p.customer_id) as customers_served,
        COUNT(p.id) as total_payments
    FROM collectors c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN payments p ON c.id = p.collector_id AND p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$collectors_stmt->execute();
$collectors = $collectors_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>কালেক্টর ব্যবস্থাপনা - হিসাব পত্র</title>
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
            <div class="inline-flex items-center justify-center w-16 h-16 bg-indigo-600 rounded-full mb-4">
                <i class="fas fa-users text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-800 bangla-font">কালেক্টর ব্যবস্থাপনা</h2>
            <p class="text-gray-600 mt-2 bangla-font">আপনার টিমের কালেক্টরদের পরিচালনা করুন</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Add Collector Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-xl p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 bangla-font">নতুন কালেক্টর যোগ করুন</h3>
                    
                    <?php if (isset($error)): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 bangla-font">
                            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($success)): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 bangla-font">
                            <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="space-y-4">
                        <input type="hidden" name="add_collector" value="1">
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="name">
                                পূর্ণ নাম <span class="text-red-500">*</span>
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="name" name="name" type="text" required>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="email">
                                ইমেল <span class="text-red-500">*</span>
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="email" name="email" type="email" required>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="phone">
                                ফোন নম্বর
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="phone" name="phone" type="tel">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="password">
                                পাসওয়ার্ড <span class="text-red-500">*</span>
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="password" name="password" type="password" required minlength="6">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="collector_code">
                                কালেক্টর কোড <span class="text-red-500">*</span>
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="collector_code" name="collector_code" type="text" placeholder="COL001" required>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="commission_rate">
                                কমিশন হার (%)
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="commission_rate" name="commission_rate" type="number" step="0.01" min="0" max="100" value="0">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="target_amount">
                                মাসিক টার্গেট (টাকা)
                            </label>
                            <input class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 bangla-font" 
                                   id="target_amount" name="target_amount" type="number" step="0.01" min="0" value="0">
                        </div>

                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg transition-colors bangla-font">
                            <i class="fas fa-user-plus mr-2"></i>কালেক্টর যোগ করুন
                        </button>
                    </form>
                </div>
            </div>

            <!-- Collectors List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-xl p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 bangla-font">কালেক্টর তালিকা</h3>
                    
                    <?php if (empty($collectors)): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-users text-gray-300 text-5xl mb-4"></i>
                            <p class="text-gray-500 bangla-font">কোন কালেক্টর পাওয়া যায়নি</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($collectors as $collector): ?>
                                <div class="border border-gray-200 rounded-xl p-5 hover:shadow-lg transition-shadow">
                                    <div class="flex justify-between items-start">
                                        <div class="flex items-center">
                                            <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-purple-500 rounded-full flex items-center justify-center text-white font-bold text-lg">
                                                <?php echo mb_substr($collector['name'], 0, 1); ?>
                                            </div>
                                            <div class="ml-4">
                                                <h4 class="font-bold text-gray-800 bangla-font"><?php echo htmlspecialchars($collector['name']); ?></h4>
                                                <p class="text-sm text-gray-600 bangla-font">কোড: <?php echo htmlspecialchars($collector['collector_code']); ?></p>
                                                <p class="text-sm text-gray-600 bangla-font"><?php echo htmlspecialchars($collector['email']); ?></p>
                                                <?php if ($collector['phone']): ?>
                                                    <p class="text-sm text-gray-600 bangla-font"><?php echo htmlspecialchars($collector['phone']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="px-3 py-1 rounded-full text-sm bangla-font <?php echo $collector['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo $collector['is_active'] ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <div class="text-center">
                                            <p class="text-2xl font-bold text-blue-600">৳<?php echo number_format($collector['total_collected'], 2); ?></p>
                                            <p class="text-xs text-gray-600 bangla-font">সংগ্রহ (৩০ দিন)</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-2xl font-bold text-green-600">৳<?php echo number_format($collector['total_commission'], 2); ?></p>
                                            <p class="text-xs text-gray-600 bangla-font">কমিশন</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-2xl font-bold text-purple-600"><?php echo $collector['customers_served']; ?></p>
                                            <p class="text-xs text-gray-600 bangla-font">গ্রাহক</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-2xl font-bold text-orange-600"><?php echo $collector['total_payments']; ?></p>
                                            <p class="text-xs text-gray-600 bangla-font">পেমেন্ট</p>
                                        </div>
                                    </div>

                                    <div class="mt-4 flex justify-between items-center text-sm text-gray-600">
                                        <div>
                                            <span class="bangla-font">কমিশন হার: </span>
                                            <span class="font-bold"><?php echo $collector['commission_rate']; ?>%</span>
                                        </div>
                                        <div>
                                            <span class="bangla-font">টার্গেট: </span>
                                            <span class="font-bold">৳<?php echo number_format($collector['target_amount'], 2); ?></span>
                                        </div>
                                        <div class="flex space-x-2">
                                            <button onclick="viewCollectorDetails(<?php echo $collector['id']; ?>)" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button onclick="editCollector(<?php echo $collector['id']; ?>)" class="text-green-600 hover:text-green-800">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="toggleCollector(<?php echo $collector['id']; ?>, <?php echo $collector['is_active']; ?>)" class="text-orange-600 hover:text-orange-800">
                                                <i class="fas fa-<?php echo $collector['is_active'] ? 'ban' : 'check'; ?>"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        function viewCollectorDetails(id) {
            // Implementation for viewing collector details
            alert('কালেক্টরের বিস্তারিত দেখার ফিচার শীঘ্রই আসছে!');
        }

        function editCollector(id) {
            // Implementation for editing collector
            alert('কালেক্টর এডিট ফিচার শীঘ্রই আসছে!');
        }

        function toggleCollector(id, currentStatus) {
            if (confirm('আপনি কি নিশ্চিত যে কালেক্টরের স্ট্যাটাস পরিবর্তন করতে চান?')) {
                window.location.href = 'toggle_collector.php?id=' + id;
            }
        }
    </script>
</body>
</html>
