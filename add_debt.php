<?php
/*
[Add Debt Page]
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

$error = '';
$success = '';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get customers for dropdown
$customers_stmt = $db->prepare("SELECT * FROM customers WHERE created_by = ? ORDER BY name ASC");
$customers_stmt->execute([$_SESSION['user_id']]);
$customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_POST['customer_id'];
    $amount = $_POST['amount'];
    $description = trim($_POST['description']);
    $debt_type = $_POST['debt_type'];
    
    // Validation
    if (empty($customer_id) || empty($amount) || $amount <= 0) {
        $error = 'সব তথ্য সঠিকভাবে পূরণ করুন!';
    } else {
        // Add new debt
        $stmt = $db->prepare("INSERT INTO debts (customer_id, amount, description, debt_type, created_by) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$customer_id, $amount, $description, $debt_type, $_SESSION['user_id']])) {
            $success = 'বাকি সফলভাবে যোগ করা হয়েছে!';
            
            // Clear form
            $_POST = array();
        } else {
            $error = 'বাকি যোগ করতে সমস্যা হয়েছে!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>নতুন বাকি - হিসাব পত্র</title>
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
        <div class="max-w-2xl mx-auto">
            <!-- Page Title -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-green-600 rounded-full mb-4">
                    <i class="fas fa-hand-holding-usd text-white text-2xl"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-800 bangla-font">নতুন বাকি যোগ করুন</h2>
                <p class="text-gray-600 mt-2 bangla-font">গ্রাহকের বাকির হিসাব যোগ করুন</p>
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

                <form method="POST" action="" class="space-y-6">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="customer_id">
                            গ্রাহক নির্বাচন করুন <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-users text-gray-400"></i>
                            </span>
                            <select class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500 bangla-font appearance-none" 
                                    id="customer_id" name="customer_id" required>
                                <option value="">গ্রাহক নির্বাচন করুন</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>" <?php echo (isset($_POST['customer_id']) && $_POST['customer_id'] == $customer['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($customer['name']); ?>
                                        <?php echo $customer['village'] ? ' - ' . htmlspecialchars($customer['village']) : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </span>
                        </div>
                        <?php if (empty($customers)): ?>
                            <p class="text-red-500 text-sm mt-2 bangla-font">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                কোন গ্রাহক পাওয়া যায়নি! <a href="add_customer.php" class="text-blue-600 hover:underline">নতুন গ্রাহক যোগ করুন</a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="amount">
                                পরিমাণ (টাকা) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-taka-sign text-gray-400"></i>
                                </span>
                                <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500 bangla-font" 
                                       id="amount" name="amount" type="number" step="0.01" min="0" placeholder="০.০০" 
                                       value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="debt_type">
                                বাকির ধরন <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-exchange-alt text-gray-400"></i>
                                </span>
                                <select class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500 bangla-font appearance-none" 
                                        id="debt_type" name="debt_type" required>
                                    <option value="given" <?php echo (isset($_POST['debt_type']) && $_POST['debt_type'] == 'given') ? 'selected' : ''; ?>>বাকি দেয়া</option>
                                    <option value="taken" <?php echo (isset($_POST['debt_type']) && $_POST['debt_type'] == 'taken') ? 'selected' : ''; ?>>বাকি নেয়া</option>
                                </select>
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-chevron-down text-gray-400"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="description">
                            বিবরণ (ঐচ্ছিক)
                        </label>
                        <div class="relative">
                            <span class="absolute top-3 left-3">
                                <i class="fas fa-file-alt text-gray-400"></i>
                            </span>
                            <textarea class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500 bangla-font" 
                                      id="description" name="description" rows="3" placeholder="বাকির বিবরণ লিখুন..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                    </div>

                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-500 mt-1 mr-3"></i>
                            <div class="text-sm text-blue-700 bangla-font">
                                <p class="font-semibold mb-1">নোট:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>বাকি দেয়া = গ্রাহক আপনার কাছ থেকে বাকি নিয়েছে</li>
                                    <li>বাকি নেয়া = আপনি গ্রাহকের কাছ থেকে বাকি নিয়েছেন</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg transition-colors bangla-font">
                            <i class="fas fa-save mr-2"></i>বাকি যোগ করুন
                        </button>
                        <a href="all_debts.php" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-4 rounded-lg transition-colors text-center bangla-font">
                            <i class="fas fa-list mr-2"></i>বাকি তালিকা
                        </a>
                    </div>
                </form>
            </div>

            <!-- Quick Links -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="add_customer.php" class="bg-blue-500 hover:bg-blue-600 text-white rounded-lg p-4 text-center transition-colors bangla-font">
                    <i class="fas fa-user-plus text-2xl mb-2"></i>
                    <p class="font-semibold">নতুন গ্রাহক</p>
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
</body>
</html>
