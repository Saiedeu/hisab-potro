<?php
/*
[Google OAuth Callback]
@Project: Hisab Potro
@author: Saieed Rahman
@copyright: SidMan Solution 2026
*/

session_start();
require_once 'config/database.php';
require_once 'config/google-config.php';

// Check if authorization code is present
if (!isset($_GET['code'])) {
    header('Location: login.php?error=google_auth_failed');
    exit();
}

// Exchange authorization code for access token
$token_data = [
    'code' => $_GET['code'],
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, GOOGLE_TOKEN_URL);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
curl_close($ch);

$token_result = json_decode($response, true);

if (!isset($token_result['access_token'])) {
    header('Location: login.php?error=token_exchange_failed');
    exit();
}

// Get user information from Google
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, GOOGLE_USER_INFO_URL . '?access_token=' . $token_result['access_token']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$user_response = curl_exec($ch);
curl_close($ch);

$user_data = json_decode($user_response, true);

if (!isset($user_data['email'])) {
    header('Location: login.php?error=user_info_failed');
    exit();
}

// Database operations
$database = new Database();
$db = $database->getConnection();

// Check if user already exists with this Google ID
$stmt = $db->prepare("SELECT * FROM users WHERE google_id = ?");
$stmt->execute([$user_data['id']]);
$existing_user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing_user) {
    // User exists, log them in
    $_SESSION['user_id'] = $existing_user['id'];
    $_SESSION['user_name'] = $existing_user['name'];
    $_SESSION['user_email'] = $existing_user['email'];
    
    // Update profile image if changed
    if (isset($user_data['picture']) && $user_data['picture'] !== $existing_user['profile_image']) {
        $update_stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        $update_stmt->execute([$user_data['picture'], $existing_user['id']]);
    }
    
    header('Location: index.php');
    exit();
}

// Check if user exists with same email
$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$user_data['email']]);
$email_user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($email_user) {
    // Link Google account to existing user
    $update_stmt = $db->prepare("UPDATE users SET google_id = ?, profile_image = ? WHERE id = ?");
    $update_stmt->execute([$user_data['id'], $user_data['picture'], $email_user['id']]);
    
    $_SESSION['user_id'] = $email_user['id'];
    $_SESSION['user_name'] = $email_user['name'];
    $_SESSION['user_email'] = $email_user['email'];
    
    header('Location: index.php');
    exit();
}

// Create new user
$name = $user_data['name'] ?? 'Unknown User';
$email = $user_data['email'];
$google_id = $user_data['id'];
$profile_image = $user_data['picture'] ?? null;

$stmt = $db->prepare("INSERT INTO users (name, email, google_id, profile_image) VALUES (?, ?, ?, ?)");
if ($stmt->execute([$name, $email, $google_id, $profile_image])) {
    $user_id = $db->lastInsertId();
    
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    
    header('Location: index.php');
    exit();
} else {
    header('Location: login.php?error=user_creation_failed');
    exit();
}
?>
