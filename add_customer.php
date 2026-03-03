<?php
/*
[Add Customer Page]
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $village = trim($_POST['village']);
    
    // Validation
    if (empty($name)) {
        $error = 'গ্রাহকের নাম আবশ্যক!';
    } else {
        // Check if customer already exists
        $stmt = $db->prepare("SELECT id FROM customers WHERE name = ? AND created_by = ?");
        $stmt->execute([$name, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            $error = 'এই নামে একজন গ্রাহক ইতিমধ্যে আছে!';
        } else {
            // Add new customer
            $stmt = $db->prepare("INSERT INTO customers (name, phone, address, village, created_by) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $phone, $address, $village, $_SESSION['user_id']])) {
                $success = 'গ্রাহক সফলভাবে যোগ করা হয়েছে!';
                
                // Clear form
                $_POST = array();
            } else {
                $error = 'গ্রাহক যোগ করতে সমস্যা হয়েছে!';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>নতুন গ্রাহক - হিসাব পত্র</title>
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
                <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-full mb-4">
                    <i class="fas fa-user-plus text-white text-2xl"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-800 bangla-font">নতুন গ্রাহক যোগ করুন</h2>
                <p class="text-gray-600 mt-2 bangla-font">ফার্মেসিতে নতুন গ্রাহকের তথ্য যোগ করুন</p>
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
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="name">
                                গ্রাহকের নাম <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-user text-gray-400"></i>
                                </span>
                                <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 bangla-font" 
                                       id="name" name="name" type="text" placeholder="গ্রাহকের পূর্ণ নাম" 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="phone">
                                ফোন নম্বর
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-phone text-gray-400"></i>
                                </span>
                                <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 bangla-font" 
                                       id="phone" name="phone" type="tel" placeholder="০১৭১২-৩৪৫৬৭৮" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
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
                            <input class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 bangla-font" 
                                   id="village" name="village" type="text" placeholder="গ্রামের নাম বা এলাকা" 
                                   value="<?php echo isset($_POST['village']) ? htmlspecialchars($_POST['village']) : ''; ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 bangla-font" for="address">
                            সম্পূর্ণ ঠিকানা
                        </label>
                        <div class="relative">
                            <span class="absolute top-3 left-3">
                                <i class="fas fa-home text-gray-400"></i>
                            </span>
                            <textarea class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 bangla-font" 
                                      id="address" name="address" rows="3" placeholder="বাড়ির সম্পূর্ণ ঠিকানা"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                        </div>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-colors bangla-font">
                            <i class="fas fa-save mr-2"></i>গ্রাহক যোগ করুন
                        </button>
                        <a href="customers.php" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-4 rounded-lg transition-colors text-center bangla-font">
                            <i class="fas fa-list mr-2"></i>গ্রাহক তালিকা
                        </a>
                    </div>
                </form>
            </div>

            <!-- Quick Links -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="add_debt.php" class="bg-green-500 hover:bg-green-600 text-white rounded-lg p-4 text-center transition-colors bangla-font">
                    <i class="fas fa-hand-holding-usd text-2xl mb-2"></i>
                    <p class="font-semibold">নতুন বাকি যোগ করুন</p>
                </a>
                <a href="index.php" class="bg-purple-500 hover:bg-purple-600 text-white rounded-lg p-4 text-center transition-colors bangla-font">
                    <i class="fas fa-dashboard text-2xl mb-2"></i>
                    <p class="font-semibold">ড্যাশবোর্ডে ফিরুন</p>
                </a>
            </div>
        </div>
    </main>
</body>
</html>
