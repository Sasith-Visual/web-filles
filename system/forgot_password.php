
<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Set language
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'si';
$_SESSION['lang'] = $lang;

// Language strings
$strings = [
    'si' => [
        'title' => 'MACINTERNAL - මුරපදය ප්‍රතිසාධනය',
        'step1_title' => 'ගිණුම සත්‍යාපනය',
        'step2_title' => 'නව මුරපදය සකසන්න',
        'success_title' => 'සාර්ථකයි!',
        'username' => 'පරිශීලක නාමය',
        'id_number' => 'හැඳුනුම්පත් අංකය',
        'shares' => 'ඔබ සතුව ඇති කොටස් සංඛ්‍යාව',
        'email' => 'විද්‍යුත් තැපෑල',
        'reference' => 'ඔබව යොමු කල පුද්ගලයාගේ යොමු අංකය (ISN)',
        'captcha_label' => '',
        'refresh_captcha' => 'නව රූපයක්',
        'verify_button' => 'සත්‍යාපනය කරන්න',
        'new_password' => 'නව මුරපදය',
        'confirm_password' => 'මුරපදය තහවුරු කරන්න',
        'update_button' => 'මුරපදය යාවත්කාලීන කරන්න',
        'login_link' => 'පිවිසුම් පිටුවට යන්න',
        'required_fields' => 'සියලුම ක්ෂේත්‍ර පුරවන්න.',
        'captcha_error' => 'කෑප්චා කේතය වැරදියි.',
        'verification_failed' => 'සත්‍යාපනය අසාර්ථකයි. තොරතුරු අපගේ වාර්තා සමඟ ගැලපේ නම්, ඔබට මුරපදය ප්‍රතිසාධනය කළ හැකිය.',
        'password_mismatch' => 'මුරපද නොගැලපේ.',
        'password_length' => 'මුරපදය අකුරු 8කට නොඅඩු විය යුතුය.',
        'password_strength' => 'මුරපදයේ අවම වශයෙන් එක් විශාල අකුරක් සහ එක් අංකයක්වත් අඩංගු විය යුතුය.',
        'success_message' => 'මුරපදය සාර්ථකව යාවත්කාලීන කරන ලදී! දැන් ඔබට ඔබේ නව මුරපදය සමඟ පුරනය විය හැකිය.',
        'too_many_attempts' => 'බොහෝ උත්සාහයන්. කරුණාකර විනාඩි %dකින් නැවත උත්සාහ කරන්න.',
        'session_expired' => 'සැසිය කල් ඉකුත් වී ඇත. කරුණාකර නැවත ආරම්භ කරන්න.',
        'security_token' => 'ආරක්ෂක ටෝකනය වැරදියි.',
        'back_to_login' => 'පිවිසුම් පිටුවට ආපසු යන්න'
    ],
    'en' => [
        'title' => 'MACINTERNAL - Password Reset',
        'step1_title' => 'Account Verification',
        'step2_title' => 'Set New Password',
        'success_title' => 'Success!',
        'username' => 'Username',
        'id_number' => 'ID Number',
        'shares' => 'Number of Shares',
        'email' => 'Email Address',
        'reference' => 'Reference Number Of The person who referred you  (ISN)',
        'captcha_label' => '',
        'refresh_captcha' => 'New Image',
        'verify_button' => 'Verify Account',
        'new_password' => 'New Password',
        'confirm_password' => 'Confirm Password',
        'update_button' => 'Update Password',
        'login_link' => 'Go to Login Page',
        'required_fields' => 'Please fill all fields.',
        'captcha_error' => 'CAPTCHA code is incorrect.',
        'verification_failed' => 'Verification failed. If the information matches our records, you will be able to reset your password.',
        'password_mismatch' => 'Passwords do not match.',
        'password_length' => 'Password must be at least 8 characters.',
        'password_strength' => 'Password must contain at least one uppercase letter and one number.',
        'success_message' => 'Password updated successfully! You can now login with your new password.',
        'too_many_attempts' => 'Too many attempts. Please try again in %d minutes.',
        'session_expired' => 'Session expired. Please start over.',
        'security_token' => 'Security token invalid.',
        'back_to_login' => 'Back to Login'
    ]
];

$t = $strings[$lang];

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate limiting settings
$MAX_ATTEMPTS = 5;
$ATTEMPT_WINDOW = 900; // 15 minutes
$LOCKOUT_TIME = 1800; // 30 minutes

// Initialize session variables
if (!isset($_SESSION['reset_attempts'])) {
    $_SESSION['reset_attempts'] = 0;
    $_SESSION['reset_first_attempt'] = time();
    $_SESSION['reset_lockout'] = 0;
}

// Check lockout
if ($_SESSION['reset_lockout'] > time()) {
    $lockout_remaining = ceil(($_SESSION['reset_lockout'] - time()) / 60);
    $msg = sprintf($t['too_many_attempts'], $lockout_remaining);
    $show_step = 1;
} else {
    $_SESSION['reset_lockout'] = 0;
}

// Reset attempts if window expired
if (time() - $_SESSION['reset_first_attempt'] > $ATTEMPT_WINDOW) {
    $_SESSION['reset_attempts'] = 0;
    $_SESSION['reset_first_attempt'] = time();
}

$msg = '';
$show_step = 1;
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $msg = $t['security_token'];
    } else {
        $step = $_POST['step'] ?? '1';

        if ($step === '1') {
            if ($_SESSION['reset_attempts'] >= $MAX_ATTEMPTS) {
                $_SESSION['reset_lockout'] = time() + $LOCKOUT_TIME;
                $lockout_remaining = ceil($LOCKOUT_TIME / 60);
                $msg = sprintf($t['too_many_attempts'], $lockout_remaining);
            } else {
                // Simple CAPTCHA (no image for simplicity)
                $captcha_answer = strtolower(trim($_SESSION['captcha_answer'] ?? ''));
                $captcha_input = strtolower(trim($_POST['captcha'] ?? ''));
                
                if (empty($captcha_input) || $captcha_input !== $captcha_answer) {
                    $msg = $t['captcha_error'];
                    $_SESSION['reset_attempts']++;
                } else {
                    $username = trim($_POST['username'] ?? '');
                    $id_number = trim($_POST['id_number'] ?? '');
                    $shares_raw = trim($_POST['shares'] ?? '');
                    $email = trim($_POST['email'] ?? '');
                    $reference = trim($_POST['reference_number'] ?? '');

                    if (empty($username) || empty($id_number) || empty($shares_raw) || empty($email) || empty($reference)) {
                        $msg = $t['required_fields'];
                        $_SESSION['reset_attempts']++;
                    } else {
                        $shares = is_numeric($shares_raw) ? (int)$shares_raw : null;
                        $email_norm = mb_strtolower($email);

                        // Database lookup
                        $stmt = $conn->prepare("SELECT id, id_number, shares, email, reference_number FROM users WHERE username = ? LIMIT 1");
                        $stmt->bind_param("s", $username);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();

                        if ($user) {
                            // Compare values
                            $match_id = (string)$user['id_number'] === (string)$id_number;
                            $match_shares = $shares !== null && ((int)$user['shares'] === $shares);
                            $match_email = mb_strtolower(trim($user['email'] ?? '')) === $email_norm;
                            $match_ref = (string)($user['reference_number'] ?? '') === (string)$reference;

                            if ($match_id && $match_shares && $match_email && $match_ref) {
                                // Success
                                $_SESSION['reset_user_id'] = (int)$user['id'];
                                $_SESSION['reset_verified'] = true;
                                $_SESSION['reset_token'] = bin2hex(random_bytes(32));
                                $_SESSION['reset_expires'] = time() + 1800;
                                
                                $_SESSION['reset_attempts'] = 0;
                                $_SESSION['reset_first_attempt'] = time();
                                
                                $show_step = 2;
                            } else {
                                $msg = $t['verification_failed'];
                                $_SESSION['reset_attempts']++;
                            }
                        } else {
                            $msg = $t['verification_failed'];
                            $_SESSION['reset_attempts']++;
                        }
                    }
                }
            }
        } elseif ($step === '2') {
            // Verify reset session
            if (empty($_SESSION['reset_user_id']) || empty($_SESSION['reset_verified']) || 
                empty($_SESSION['reset_token']) || $_SESSION['reset_expires'] < time()) {
                session_destroy();
                header("Location: forgot_password.php?expired=1&lang=" . $lang);
                exit();
            }

            $new_password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $user_id = $_SESSION['reset_user_id'];

            if (empty($new_password) || empty($confirm_password)) {
                $msg = $t['required_fields'];
            } elseif ($new_password !== $confirm_password) {
                $msg = $t['password_mismatch'];
            } elseif (strlen($new_password) < 8) {
                $msg = $t['password_length'];
            } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
                $msg = $t['password_strength'];
            } else {
                // Hash and update password
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hash, $user_id);
                
                if ($stmt->execute()) {
                    // Log the reset
                    $log_stmt = $conn->prepare("INSERT INTO password_reset_logs (user_id, reset_time, ip_address) VALUES (?, NOW(), ?)");
                    $log_stmt->bind_param("is", $user_id, $_SERVER['REMOTE_ADDR']);
                    $log_stmt->execute();
                    
                    // Clear session
                    session_unset();
                    session_destroy();
                    session_start();
                    
                    $success_msg = $t['success_message'];
                    $show_step = 3;
                } else {
                    $msg = "Database error. Please try again.";
                }
            }
        }
    }
}

// Generate simple CAPTCHA
if (empty($_SESSION['captcha_answer'])) {
    $captcha_questions = [
        'si' => [
            ['q' => 'පැය 24කින් දින කීයක්?', 'a' => '1'],
            ['q' => 'සතියක දින කීයක් තිබේද?', 'a' => '7'],
            ['q' => '2 + 3 = ?', 'a' => '5'],
            ['q' => 'අකුරු 26කින් වචනයක්?', 'a' => 'ඉංග්‍රීසි'],
            ['q' => 'පළමු අංකය?', 'a' => '1']
        ],
        'en' => [
            ['q' => 'How many days in 24 hours?', 'a' => '1'],
            ['q' => 'Days in a week?', 'a' => '7'],
            ['q' => '2 + 3 = ?', 'a' => '5'],
            ['q' => 'Word with 26 letters?', 'a' => 'alphabet'],
            ['q' => 'First number?', 'a' => '1']
        ]
    ];
    
    $random_q = $captcha_questions[$lang][array_rand($captcha_questions[$lang])];
    $_SESSION['captcha_question'] = $random_q['q'];
    $_SESSION['captcha_answer'] = strtolower($random_q['a']);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['title']; ?></title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --accent-color: #2196F3;
            --error-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --text-color: #333;
            --light-gray: #f5f5f5;
            --white: #ffffff;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Roboto', 'Iskoola Pota', Arial, sans-serif;
            background: linear-gradient(135deg, #1b522d 0%, #183340 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            line-height: 1.6;
        }
        
        .reset-container {
            width: 100%;
            max-width: 500px;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: slideUp 0.5s ease;
            position: relative;
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .language-switcher {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 10;
        }
        
        .lang-btn {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }
        
        .lang-btn:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .lang-btn.active {
            background: var(--primary-color);
            color: white;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), #0d5a4a);
            padding: 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 30px 30px;
            animation: float 20s linear infinite;
        }
        
        @keyframes float {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            position: relative;
            z-index: 2;
        }
        
        .logo img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
            position: relative;
            z-index: 2;
        }
        
        .content {
            padding: 40px;
        }
        
        .step-title {
            font-size: 22px;
            color: var(--primary-color);
            margin-bottom: 30px;
            font-weight: 600;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }
        
        .step-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--accent-color);
            border-radius: 2px;
        }
        
        .form-group {
            margin-bottom: 25px;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-color);
            font-size: 14px;
        }
        
        .required::after {
            content: ' *';
            color: var(--error-color);
        }
        
        input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: var(--transition);
            font-family: inherit;
        }
        
        input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(24, 118, 97, 0.1);
        }
        
        input.error {
            border-color: var(--error-color);
        }
        
        .captcha-container {
            background: var(--light-gray);
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
            border-left: 4px solid var(--accent-color);
        }
        
        .captcha-question {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .captcha-note {
            font-size: 12px;
            color: #666;
            margin-top: 10px;
            font-style: italic;
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-color), #0d5a4a);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }
        
        .btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        
        .btn:hover::after {
            left: 100%;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(24, 118, 97, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn-secondary {
            background: #6c757d;
            margin-top: 15px;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .error-message {
            background: rgba(231, 76, 60, 0.1);
            border-left: 4px solid var(--error-color);
            color: var(--error-color);
        }
        
        .success-message {
            background: rgba(46, 204, 113, 0.1);
            border-left: 4px solid var(--success-color);
            color: var(--success-color);
        }
        
        .info-message {
            background: rgba(52, 152, 219, 0.1);
            border-left: 4px solid var(--accent-color);
            color: var(--accent-color);
        }
        
        .message-icon {
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .password-strength {
            height: 5px;
            background: #e0e0e0;
            border-radius: 3px;
            margin-top: 10px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: var(--transition);
            border-radius: 3px;
        }
        
        .strength-weak { width: 33%; background: var(--error-color); }
        .strength-medium { width: 66%; background: var(--warning-color); }
        .strength-strong { width: 100%; background: var(--success-color); }
        
        .success-container {
            text-align: center;
            padding: 40px;
            animation: zoomIn 0.5s ease;
        }
        
        @keyframes zoomIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--success-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            color: white;
            font-size: 40px;
            animation: bounce 1s ease infinite alternate;
        }
        
        @keyframes bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-10px); }
        }
        
        .success-container h2 {
            color: var(--success-color);
            margin-bottom: 20px;
            font-size: 28px;
        }
        
        .success-container p {
            color: var(--text-color);
            margin-bottom: 30px;
            font-size: 16px;
        }
        
        .login-link {
            display: inline-block;
            padding: 12px 30px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .login-link:hover {
            background: #0d5a4a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .btn-secondary {
    background: #6c757d;
    color: white;
    border: none;
    border-radius: 10px;
    padding: 16px;
    width: 100%;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 15px;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: block;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}
        
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #eee;
        }
        
        @media (max-width: 768px) {
            .content {
                padding: 30px;
            }
            
            .header {
                padding: 25px;
            }
            
            .step-title {
                font-size: 20px;
            }
            
            input {
                padding: 12px;
                font-size: 15px;
            }
            
            .btn {
                padding: 14px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .content {
                padding: 20px;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 20px;
            }
            
            .step-title {
                font-size: 18px;
            }
            
            .language-switcher {
                position: static;
                text-align: center;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="language-switcher">
            <button class="lang-btn <?php echo $lang == 'si' ? 'active' : ''; ?>" 
                    onclick="switchLanguage('si')">සිංහල</button>
            <button class="lang-btn <?php echo $lang == 'en' ? 'active' : ''; ?>" 
                    onclick="switchLanguage('en')">English</button>
        </div>
        
        <div class="header">
            <div class="logo">
                <img src="https://raw.githubusercontent.com/Sasiya123/macinternal-assets/main/main_logo.jpg" alt="MACINTERNAL">
            </div>
            <h1><?php echo $t['title']; ?></h1>
            <p><?php echo $lang == 'si' ? 'ගිණුම් ආරක්ෂාව සඳහා මුරපදය ප්‍රතිසාධනය' : 'Password Reset for Account Security'; ?></p>
        </div>
        
        <div class="content">
            <?php if ($show_step === 1): ?>
                <h2 class="step-title"><?php echo $t['step1_title']; ?></h2>
                
                <?php if ($msg): ?>
                    <div class="message error-message">
                        <span class="message-icon">⚠️</span>
                        <span><?php echo htmlspecialchars($msg); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="info-message message">
                    <span class="message-icon">ℹ️</span>
                    <span><?php echo $lang == 'si' ? 'කරුණාකර ඔබගේ ගිණුම් තොරතුරු සපයන්න. සියලුම ක්ෂේත්‍ර අවශ්‍ය වේ.' : 'Please provide your account information. All fields are required.'; ?></span>
                </div>
                
                <form method="post" id="verifyForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="step" value="1">
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['username']; ?></label>
                        <input type="text" name="username" required 
                               placeholder="<?php echo $lang == 'si' ? 'ඔබගේ පරිශීලක නාමය ඇතුළත් කරන්න' : 'Enter your username'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['id_number']; ?></label>
                        <input type="text" name="id_number" required 
                               placeholder="<?php echo $lang == 'si' ? 'ඔබගේ හැඳුනුම්පත් අංකය' : 'Your ID number'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['shares']; ?></label>
                        <input type="number" name="shares" required min="0"
                               placeholder="<?php echo $lang == 'si' ? 'කොටස් සංඛ්‍යාව' : 'Number of shares'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['email']; ?></label>
                        <input type="email" name="email" required 
                               placeholder="<?php echo $lang == 'si' ? 'විද්‍යුත් තැපශල ලිපිනය' : 'Email address'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['reference']; ?></label>
                        <input type="text" name="reference_number" required 
                               placeholder="<?php echo $lang == 'si' ? 'යොමු අංකය' : 'Reference number'; ?>">
                    </div>
                    
                    <div class="captcha-container">
                        <div class="captcha-question"><?php echo $_SESSION['captcha_question']; ?></div>
                        <input type="text" name="captcha" required 
                               placeholder="<?php echo $t['captcha_label']; ?>">
                        <div class="captcha-note">
                            <?php echo $lang == 'si' ? 'සුරක්ෂිතතාව සඳහා කේතය ඇතුළත් කරන්න' : 'Enter code for security verification'; ?>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn"><?php echo $t['verify_button']; ?></button>
                    
                    <a href="login.php?lang=<?php echo $lang; ?>" class="btn btn-secondary">
                        ← <?php echo $t['back_to_login']; ?>
                    </a>
                </form>
                
            <?php elseif ($show_step === 2): ?>
                <h2 class="step-title"><?php echo $t['step2_title']; ?></h2>
                
                <?php if ($msg): ?>
                    <div class="message error-message">
                        <span class="message-icon">⚠️</span>
                        <span><?php echo htmlspecialchars($msg); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="info-message message">
                    <span class="message-icon">🔒</span>
                    <span><?php echo $lang == 'si' ? 'කරුණාකර ඔබගේ නව මුරපදය සැකසන්න. මුරපදය ශක්තිමත් විය යුතුය.' : 'Please set your new password. Password must be strong.'; ?></span>
                </div>
                
                <form method="post" id="passwordForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="step" value="2">
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['new_password']; ?></label>
                        <input type="password" name="password" id="password" required 
                               placeholder="<?php echo $lang == 'si' ? 'අවම වශයෙන් අකුරු 8ක්' : 'At least 8 characters'; ?>">
                        <div class="password-strength">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <div id="passwordRules" style="font-size: 12px; color: #666; margin-top: 5px;"></div>
                    </div>
                    
                    <div class="form-group">
                        <label class="required"><?php echo $t['confirm_password']; ?></label>
                        <input type="password" name="confirm_password" id="confirmPassword" required 
                               placeholder="<?php echo $lang == 'si' ? 'මුරපදය නැවත ඇතුළත් කරන්න' : 'Re-enter password'; ?>">
                        <div id="confirmMessage" style="font-size: 12px; margin-top: 5px;"></div>
                    </div>
                    
                    <button type="submit" class="btn"><?php echo $t['update_button']; ?></button>
                </form>
                
            <?php elseif ($show_step === 3): ?>
                <div class="success-container">
                    <div class="success-icon">✓</div>
                    <h2><?php echo $t['success_title']; ?></h2>
                    <p><?php echo $success_msg; ?></p>
                    <a href="login.php?lang=<?php echo $lang; ?>" class="login-link">
                        <?php echo $t['login_link']; ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <p><?php echo $lang == 'si' ? '© ' . date('Y') . ' MACINTERNAL. සියලුම හිමිකම් ඇවිරිණි.' : '© ' . date('Y') . ' MACINTERNAL. All rights reserved.'; ?></p>
            <p><?php echo $lang == 'si' ? 'ගිණුම් ආරක්ෂාව' : 'Account Security'; ?></p>
        </div>
    </div>
<script>
    function switchLanguage(lang) {
        window.location.href = 'forgot_password.php?lang=' + lang;
    }
    
    // Password strength checker
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirmPassword');
    const strengthBar = document.getElementById('strengthBar');
    const rulesDiv = document.getElementById('passwordRules');
    const confirmMessage = document.getElementById('confirmMessage');
    
    <?php if ($lang == 'si'): ?>
    const strengthText = {
        weak: 'දුර්වල',
        medium: 'මධ්‍යම',
        strong: 'ශක්තිමත්'
    };
    const rulesText = {
        length: 'අකුරු 8+',
        uppercase: 'විශාල අකුරක්',
        number: 'අංකයක්',
        match: 'මුරපද ගැලපේ',
        mismatch: 'මුරපද නොගැලපේ'
    };
    <?php else: ?>
    const strengthText = {
        weak: 'Weak',
        medium: 'Medium',
        strong: 'Strong'
    };
    const rulesText = {
        length: '8+ characters',
        uppercase: 'Uppercase letter',
        number: 'Number',
        match: 'Passwords match',
        mismatch: 'Passwords don\'t match'
    };
    <?php endif; ?>
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            let rules = [];
            
            // Length check
            if (password.length >= 8) {
                strength += 1;
                rules.push('✓ ' + rulesText.length);
            } else {
                rules.push('✗ ' + rulesText.length);
            }
            
            // Uppercase check
            if (/[A-Z]/.test(password)) {
                strength += 1;
                rules.push('✓ ' + rulesText.uppercase);
            } else {
                rules.push('✗ ' + rulesText.uppercase);
            }
            
            // Number check
            if (/[0-9]/.test(password)) {
                strength += 1;
                rules.push('✓ ' + rulesText.number);
            } else {
                rules.push('✗ ' + rulesText.number);
            }
            
            // Update strength bar
            strengthBar.className = 'strength-bar';
            if (strength === 1) {
                strengthBar.classList.add('strength-weak');
                strengthBar.setAttribute('title', strengthText.weak);
            } else if (strength === 2) {
                strengthBar.classList.add('strength-medium');
                strengthBar.setAttribute('title', strengthText.medium);
            } else if (strength === 3) {
                strengthBar.classList.add('strength-strong');
                strengthBar.setAttribute('title', strengthText.strong);
            }
            
            // Update rules display
            rulesDiv.innerHTML = rules.join('<br>');
        });
        
        // Confirm password check
        confirmInput.addEventListener('input', function() {
            if (passwordInput.value === this.value) {
                confirmMessage.innerHTML = '✓ ' + rulesText.match;
                confirmMessage.style.color = '#2ecc71';
            } else {
                confirmMessage.innerHTML = '✗ ' + rulesText.mismatch;
                confirmMessage.style.color = '#e74c3c';
            }
        });
    }
    
    // Form submission prevention
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<?php echo $lang == "si" ? "කරමින්..." : "Processing..."; ?>';
                
                // Add loading animation
                submitBtn.style.position = 'relative';
                const loader = document.createElement('div');
                loader.style.position = 'absolute';
                loader.style.top = '0';
                loader.style.left = '0';
                loader.style.width = '0%';
                loader.style.height = '100%';
                loader.style.background = 'rgba(255,255,255,0.3)';
                loader.style.transition = 'width 2s linear';
                submitBtn.appendChild(loader);
                
                setTimeout(() => {
                    loader.style.width = '100%';
                }, 10);
            }
        });
    });
    
    // Prevent form resubmission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    
    // =============================================
    // BACK BUTTON PREVENTION FOR STEP 2 - 100% WORKING
    // =============================================
    <?php if ($show_step === 2): ?>
    
    // COMPLETE BACK BUTTON PREVENTION SYSTEM
    (function() {
        // STEP 1: Replace current history state
        if (window.history && window.history.replaceState) {
            window.history.replaceState({page: 'password_reset_blocked'}, '', window.location.href);
        }
        
        // STEP 2: Add multiple null states to create a barrier
        setTimeout(function() {
            if (window.history && window.history.pushState) {
                // Add first barrier
                window.history.pushState({page: 'barrier1'}, '', null);
                
                // Add second barrier after a delay
                setTimeout(function() {
                    window.history.pushState({page: 'barrier2'}, '', null);
                }, 50);
                
                // Add third barrier
                setTimeout(function() {
                    window.history.pushState({page: 'barrier3'}, '', null);
                }, 100);
            }
        }, 100);
        
        // STEP 3: Intercept ALL back button presses
        window.addEventListener('popstate', function(event) {
            // Check if we have any barrier state
            if (history.state && 
               (history.state.page === 'barrier1' || 
                history.state.page === 'barrier2' || 
                history.state.page === 'barrier3')) {
                
                // IMMEDIATELY redirect to dashboard
                window.location.replace('login.php');
                
                // Prevent any further processing
                event.preventDefault();
                event.stopImmediatePropagation();
                return false;
            }
            
            // If not a barrier state (somehow), still redirect
            window.location.replace('login.php');
            return false;
        });
        
        // STEP 4: Override browser navigation methods
        const originalBack = window.history.back;
        const originalGo = window.history.go;
        
        window.history.back = function() {
            window.location.replace('login.php');
            return false;
        };
        
        window.history.go = function(delta) {
            if (delta < 0) { // Going back
                window.location.replace('login.php');
                return false;
            }
            return originalGo.apply(this, arguments);
        };
        
    })();
    
    // Add custom back button
    document.addEventListener('DOMContentLoaded', function() {
        // Create back button
        const backButton = document.createElement('button');
        backButton.type = 'button';
        backButton.className = 'btn-secondary';
        backButton.innerHTML = '← <?php echo $lang == "si" ? "ආපසු" : "Back"; ?>';
        
        // Style for back button
        backButton.style.cssText = `
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 16px;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: block;
        `;
        
        // Hover effects
        backButton.addEventListener('mouseover', function() {
            this.style.background = '#5a6268';
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 10px rgba(0,0,0,0.2)';
        });
        
        backButton.addEventListener('mouseout', function() {
            this.style.background = '#6c757d';
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
        
        // Click handler - use location.replace to prevent back navigation
        backButton.addEventListener('click', function() {
            window.location.replace('login.php<?php echo $lang; ?>');
        });
        
        // Add to form
        const form = document.getElementById('passwordForm');
        if (form) {
            const updateButton = form.querySelector('button[type="submit"]');
            if (updateButton) {
                updateButton.parentNode.insertBefore(backButton, updateButton.nextSibling);
            } else {
                form.appendChild(backButton);
            }
        }
    });
    
    // REMOVE Chrome warnings completely
    window.addEventListener('beforeunload', function(e) {
        // DO NOTHING - this prevents the Chrome warning
        // Don't call preventDefault() or set returnValue
    });
    
    <?php endif; ?>
    
    <?php if ($show_step === 1): ?>
    // For step 1, remove Chrome warnings too
    window.addEventListener('beforeunload', function(e) {
        // DO NOTHING - no warnings
    });
    <?php endif; ?>
    
    // Additional security: Block right-click context menu on step 2
    <?php if ($show_step === 2): ?>
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });
    
    // Prevent F5 refresh on step 2
    document.addEventListener('keydown', function(e) {
        if (e.key === 'F5' || (e.ctrlKey && e.key === 'r')) {
            e.preventDefault();
            return false;
        }
    });
    <?php endif; ?>
</script>
</body>
</html>
