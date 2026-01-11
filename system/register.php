<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
header('Content-Type: text/html; charset=utf-8');

include '../includes/config.php';

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

$errors = [];
$success = false;

// Generate unique referral code like ISN-12345678
function generateReferralCode($db) {
    while (true) {
        // Create 8-digit random number
        $random = mt_rand(10000000, 99999999);
        $code = "ISN-" . $random;

        // Check if already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE referral_code = ? LIMIT 1");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            // Unique → return
            $stmt->close();
            return $code;
        }

        $stmt->close();
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $db->real_escape_string(trim($_POST['username'] ?? ''));
    $full_name = $db->real_escape_string(trim($_POST['full_name'] ?? ''));
    $home_address = $db->real_escape_string(trim($_POST['home_address'] ?? ''));
    $email = $db->real_escape_string(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $id_number = $db->real_escape_string(trim($_POST['id_number'] ?? ''));
    $phone_number = $db->real_escape_string(trim($_POST['phone_number'] ?? ''));
    $phone_number2 = $db->real_escape_string(trim($_POST['phone_number2'] ?? ''));
    $referral_code = $db->real_escape_string(trim($_POST['referral_code'] ?? '')); // entered by user
    $shares = isset($_POST['shares']) ? (int)$_POST['shares'] : 0;
    $agreement = isset($_POST['agreement']) ? 1 : 0;

    if (empty($username)) { $errors[] = "පරිශීලක නාමය අවශ්‍යයි"; }
    if (empty($full_name)) { $errors[] = "සම්පූර්ණ නම අවශ්‍යයි"; }
    if (empty($email)) { $errors[] = "ඊමේල් ලිපිනය අවශ්‍යයි"; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "වලංගු ඊමේල් ලිපිනයක් ඇතුළත් කරන්න"; }
    if (empty($password)) { $errors[] = "මුරපදය අවශ්‍යයි"; }
    if (strlen($password) < 8) { $errors[] = "මුරපදය අක්ෂර 8කට වඩා දිගු විය යුතුය"; }
    if ($password !== $confirm_password) { $errors[] = "මුරපද ගැලපෙන්නේ නැත"; }
    if (empty($id_number)) { $errors[] = "ජාතික හැඳුනුම්පත් අංකය අවශ්‍යයි"; }
    if (empty($phone_number)) { $errors[] = "දුරකථන අංකය අවශ්‍යයි"; }
    if (empty($referral_code)) { $errors[] = "Referral Code එක අවශ්‍යයි"; }
    if (!$agreement) { $errors[] = "ඔබ පරිශීලක ගිවිසුම අනුමත කළ යුතුය"; }

    // Check for duplicate username or email
    $check_user = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_user->bind_param("ss", $username, $email);
    $check_user->execute();
    $check_user->store_result();
    if ($check_user->num_rows > 0) {
        $errors[] = "පරිශීලක නාමය හෝ ඊමේල් ලිපිනය දැනටමත් භාවිතයේ පවතී";
    }
    $check_user->close();

    // ✅ Validate referral_code exists
    $check_referral = $db->prepare("SELECT id FROM users WHERE referral_code = ?");
    $check_referral->bind_param("s", $referral_code);
    $check_referral->execute();
    $check_referral->store_result();
    if ($check_referral->num_rows == 0) {
        $errors[] = "වලංගු referral code එකක් ඇතුළත් කරන්න";
    }
    $check_referral->close();

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $shares_value = $shares * 5000;

        // ✅ Generate new referral_code for this user
        $new_referral_code = generateReferralCode($db);


        // ✅ Save referral_code input into reference_number column
        $stmt = $db->prepare("INSERT INTO users 
            (username, full_name, home_address, email, password, id_number, phone_number, phone_number2, referral_code, reference_number, shares, balance) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param("ssssssssssid", 
            $username, $full_name, $home_address, $email, $hashed_password, $id_number,
            $phone_number, $phone_number2, $new_referral_code, $referral_code, $shares, $shares_value
        );

        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors[] = "ලියාපදිංචි වීමේ දෝෂයක්: " . $stmt->error;
        }
        $stmt->close();
    }
}
$db->close();
?>



<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>MACINTERNAL - ලියාපදිංචි වන්න</title>
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --error-color: #e74c3c;
            --success-color: #2ecc71;
            --text-color: #333;
            --light-gray: #f5f5f5;
            --white: #ffffff;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Iskoola Pota', Arial, sans-serif;
            background-color: #f7edf1ff;
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            background-image: linear-gradient(135deg, #1f2937 0%, #166534 100%);
        }
        
        .register-container {
            width: 100%;
            max-width: 600px;
            padding: 30px;
            background: #aef1ddff

;
            border-radius: 10px;
            box-shadow: var(--shadow);
            transform: translateY(0);
            opacity: 1;
            transition: var(--transition);
            animation: fadeInUp 0.5s ease;
        }
        
        .logo-container {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .logo-container img {
            max-width: 180px;
            height: auto;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }
        
        h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 25px;
            font-size: 28px;
            position: relative;
            padding-bottom: 10px;
        }
        
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: var(--secondary-color);
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: var(--primary-color);
            font-size: 15px;
        }
        
        input[type="text"], 
        input[type="email"], 
        input[type="password"], 
        input[type="number"], 
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: var(--transition);
        }
        
        input[type="text"]:focus, 
        input[type="email"]:focus, 
        input[type="password"]:focus, 
        input[type="number"]:focus, 
        textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(24, 118, 97, 0.2);
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        button {
            width: 100%;
            padding: 15px;
            background-color: var(--primary-color);
            color: var(--white);
            border: none;
            border-radius: 6px;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        button:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .error {
            color: var(--error-color);
            background-color: rgba(231, 76, 60, 0.1);
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid var(--error-color);
            animation: shake 0.5s ease;
        }
        
        .error p {
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .error p::before {
            content: '!';
            display: inline-block;
            margin-right: 8px;
            background-color: var(--error-color);
            color: white;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            text-align: center;
            line-height: 18px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .success {
            color: var(--success-color);
            background-color: rgba(46, 204, 113, 0.1);
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid var(--success-color);
            text-align: center;
        }
        
        .success a {
            color: var(--primary-color);
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }
        
        .success a:hover {
            text-decoration: underline;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: var(--text-color);
            font-size: 15px;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: bold;
            transition: var(--transition);
            position: relative;
        }
        
        .login-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--primary-color);
            transition: var(--transition);
        }
        
        .login-link a:hover::after {
            width: 100%;
        }
        
        .two-columns {
            display: flex;
            gap: 15px;
        }
        
        .two-columns .form-group {
            flex: 1;
        }
        
        .password-strength {
            height: 5px;
            background-color: #eee;
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            background-color: #e74c3c;
            transition: var(--transition);
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 38px;
            cursor: pointer;
            color: #777;
            user-select: none;
        }
        
        .agreement-container {
            margin: 20px 0;
            padding: 15px;
            background-color: rgba(24, 118, 97, 0.05);
            border-radius: 6px;
            border: 1px solid rgba(24, 118, 97, 0.2);
        }
        
        .agreement-checkbox {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .agreement-checkbox input {
            margin-right: 10px;
            width: 18px;
            height: 18px;
        }
        
        .agreement-checkbox label {
            margin-bottom: 0;
            font-size: 15px;
            color: var(--text-color);
        }
        
        .view-agreement {
            color: var(--primary-color);
            text-decoration: underline;
            cursor: pointer;
            font-size: 14px;
            display: inline-block;
            margin-top: 5px;
        }
        
        .view-agreement:hover {
            text-decoration: none;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            z-index: 1000;
            overflow-y: auto;
            padding: 20px;
        }
        
        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 8px;
            max-width: 800px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 24px;
            color: #777;
            cursor: pointer;
        }
        
        .modal-title {
            color: var(--primary-color);
            margin-bottom: 20px;
            text-align: center;
            font-size: 24px;
        }
        
        .agreement-text {
            max-height: 60vh;
            overflow-y: auto;
            padding: 10px;
            border: 1px solid #eee;
            border-radius: 5px;
            margin-bottom: 20px;
            line-height: 1.7;
        }
        
        @media only screen and (max-width: 768px) {
            .register-container {
                padding: 25px;
                margin: 20px;
            }
            
            h2 {
                font-size: 24px;
            }
            
            .two-columns {
                flex-direction: column;
                gap: 0;
            }
            
            .modal-content {
                margin: 20px auto;
                padding: 20px;
            }
        }
        
        @media only screen and (max-width: 480px) {
            .register-container {
                padding: 20px;
            }
            
            h2 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            input[type="text"], 
            input[type="email"], 
            input[type="password"], 
            input[type="number"], 
            textarea {
                padding: 12px;
                font-size: 15px;
            }
            
            button {
                padding: 14px;
            }
            
            .modal-content {
                padding: 15px;
            }
            
            .modal-title {
                font-size: 20px;
            }
        }
        
        @media only screen and (max-width: 360px) {
            .register-container {
                padding: 15px;
            }
            
            h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo-container">
            <img src="../assets/images/main_logo.jpg" alt="MACINTERNAL Logo" width="80" height="80" style="border-radius: 50%; margin-bottom: 20px;">
        </div>
        <h2>MACINTERNAL - ලියාපදිංචි වන්න</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success">
                <p>ඔබ සාර්ථකව ලියාපදිංචි වී ඇත! පරිපාලක අනුමතිය සඳහා රැඳී සිටින්න.</p>
                <a href="login.php">ඇතුල් වන්න</a>
            </div>
        <?php else: ?>
            <form action="register.php" method="post" id="registerForm">
                <div class="form-group">
                    <label for="username">🙋‍♂️ නම</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="full_name">👨🏻‍💻 සම්පූර්ණ නම</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="home_address">🏠 නිවසේ ලිපිනය</label>
                    <textarea id="home_address" name="home_address" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="email">📧 ඊමේල් ලිපිනය</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="two-columns">
                    <div class="form-group">
                        <label for="password">🔑 රහස්‍ය අංකය</label>
                        <input type="password" id="password" name="password" required>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                        </div>
                        <span class="password-toggle" id="togglePassword">👁️</span>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">🗝️ නැවත තහවුරු කරන්න</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <span class="password-toggle" id="toggleConfirmPassword">👁️</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="id_number">🪪 ජාතික හැඳුනුම්පත් අංකය</label>
                    <input type="text" id="id_number" name="id_number" required>
                </div>
                
                <div class="two-columns">
                    <div class="form-group">
                        <label for="phone_number">📱 දුරකථන අංකය (ජංගම) </label>
                        <input type="text" id="phone_number" name="phone_number" required>
                    </div>
                    <div class="form-group">
                        <label for="phone_number2">📱 දුරකථන අංකය (නිවසේ) </label>
                        <input type="text" id="phone_number2" name="phone_number2">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="referral_code">👬 යොමුකරන සාමාජිකයාගේ ISN- අංකය (Referral code) </label>
                    <input type="text" id="referral_code" name="referral_code" 
       value="ISN-" maxlength="12" required>

                    <small style="color: #666; display: block; margin-top: 5px;">ඔබව ආරාධනා කළ සාමාජිකයාගේ ISN- අංකය  </small>
                </div>
                
                <div class="form-group">
                    <label for="shares">📈 කොටස් ගණන   <small style="color: brown ">  ( එක කොටසක මිල = රු. 5000.93708 )</small> </label>
                    <input type="number" id="shares" name="shares" min="1" value="1">
                </div>
                
                <div class="agreement-container">
                    <div class="agreement-checkbox">
                        <input type="checkbox" id="agreement" name="agreement" required>
                        <label for="agreement">මම MACiNTERNAL පරිශීලක ගිවිසුම කියවා එයට එකඟ වෙමි</label>
                    </div>
                    <span class="view-agreement" id="viewAgreement">ගිවිසුම කියවන්න</span>
                </div>
                
                <button type="submit" id="submitBtn">ලියාපදිංචි වන්න</button>
            </form>
            
            <div class="login-link">
                දැනටමත් ගිණුමක් තිබේද? <a href="login.php">ඇතුල් වන්න</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Agreement Modal -->
    <div class="modal" id="agreementModal">
        <div class="modal-content">
            <span class="close-modal" id="closeModal">&times;</span>
            <h2 class="modal-title">MACINTERNAL පරිශීලක ගිවිසුම</h2>
            <div class="agreement-text">
                <h3>1. හැඳින්වීම</h3>
                <p>මෙම ගිවිසුම MACINTERNAL සමාගම සහ එහි සේවා භාවිතා කරන පරිශීලකයා අතර ඇති වන ගිවිසුම වේ. මෙම සේවා භාවිතා කිරීමෙන් ඔබ මෙම ගිවිසුමේ නියමයන්ට එකඟ වන බව පිළිගනු ලැබේ.</p>
                
                <h3>2. ගිණුම් ආරක්ෂාව</h3>
                <p>පරිශීලකයා තම ගිණුම් තොරතුරු ආරක්ෂිතව තබා ගැනීමට වගබලා ගත යුතුය. ගිණුම් තොරතුරු අනවසරයෙන් භාවිතා වීමක් සිදුවුවහොත් MACINTERNAL සමාගම වගකීම් නොදරනු ඇත.</p>
                
                <h3>3. වගකීම් සීමා කිරීම්</h3>
                <p>MACINTERNAL සමාගම ඕනෑම සේවා අඛණ්ඩතාවයක් හෝ ගුණාත්මකභාවයක් සහතික නොකරයි. සේවා භාවිතයේදී ඇතිවන ඕනෑම සෘජු හෝ වක්රය අලාභයක් සඳහා සමාගම වගකීම් නොදරයි.</p>
                
                <h3>4. පරිශීලකයාගේ වගකීම්</h3>
                <p>පරිශීලකයා තමන් විසින් ඉදිරිපත් කරන ලද සියලුම තොරතුරු නිවැරදි හා සත්‍ය බව සහතික කරයි. අසත්‍ය තොරතුරු ඉදිරිපත් කිරීමේදී ගිණුම අක්‍රීය කිරීමට සමාගමට අයිතිය ඇත.</p>
                
                <h3>5. ගිවිසුම වෙනස් කිරීම්</h3>
                <p>MACINTERNAL සමාගම කාලයක් තුළ මෙම ගිවිසුමේ නියමයන් වෙනස් කිරීමට අයිතිය ඇත. වෙනස් කරන ලද නියමයන් අදාළ වෙබ් අඩවියේ පළ කිරීමෙන් පසු ඒවා ක්‍රියාත්මක වේ.</p>
                
                <h3>6. නීතිගත කිරීම</h3>
                <p>මෙම ගිවිසුම ශ්‍රී ලංකාවේ නීතිවලට යටත් වන අතර, ඕනෑම විවාදයක් ශ්‍රී ලංකාවේ අදාළ අධිකරණවලට යටත් වේ.</p>
                
                <p style="margin-top: 20px; font-weight: bold;">මෙම ගිවිසුම කියවා තේරුම් ගැනීමෙන් පසු ඔබ එයට එකඟ වන බව පිළිගනු ලැබේ.</p>
            </div>
            <button id="agreeButton" style="width: auto; padding: 10px 20px; margin: 0 auto; display: block;">මම එකඟ වෙමි</button>
        </div>
    </div>

    <script>
        

        const refInput = document.getElementById('referral_code');

refInput.addEventListener('input', function () {
    // Always keep beginning as ISN-
    if (!this.value.startsWith("ISN-")) {
        this.value = "ISN-";
    }

    // Remove anything that is not a digit after ISN-
    this.value = "ISN-" + this.value.slice(4).replace(/[^0-9]/g, '');
});

refInput.addEventListener('keydown', function (e) {
    // Prevent deleting ISN-
    if (this.selectionStart < 4 && (e.key === "Backspace" || e.key === "Delete")) {
        e.preventDefault();
    }
});


        // Password toggle functionality
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
        const confirmPassword = document.querySelector('#confirm_password');
        
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
        
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
        
        // Password strength indicator
        password.addEventListener('input', function() {
            const strengthBar = document.getElementById('passwordStrengthBar');
            const strength = calculatePasswordStrength(this.value);
            
            if (strength < 30) {
                strengthBar.style.backgroundColor = '#e74c3c';
            } else if (strength < 70) {
                strengthBar.style.backgroundColor = '#f39c12';
            } else {
                strengthBar.style.backgroundColor = '#2ecc71';
            }
            
            strengthBar.style.width = strength + '%';
        });
        
        function calculatePasswordStrength(password) {
            let strength = 0;
            
            // Length contributes up to 40%
            strength += Math.min(password.length * 5, 40);
            
            // Mixed case contributes up to 20%
            if (password.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) strength += 20;
            
            // Numbers contribute up to 20%
            if (password.match(/\d+/)) strength += 20;
            
            // Special chars contribute up to 20%
            if (password.match(/[^a-zA-Z0-9]/)) strength += 20;
            
            return Math.min(strength, 100);
        }
        
        // Form submission animation
        const registerForm = document.getElementById('registerForm');
        const submitBtn = document.getElementById('submitBtn');
        
        registerForm.addEventListener('submit', function(e) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'සකසමින් ...';
            
            // Add loading animation
            submitBtn.style.position = 'relative';
            submitBtn.style.overflow = 'hidden';
            
            const loader = document.createElement('span');
            loader.style.position = 'absolute';
            loader.style.top = '0';
            loader.style.left = '-100%';
            loader.style.width = '100%';
            loader.style.height = '100%';
            loader.style.background = 'linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent)';
            loader.style.transition = 'none';
            submitBtn.appendChild(loader);
            
            // Animation
            setTimeout(() => {
                loader.style.left = '100%';
                loader.style.transition = 'left 1s ease';
            }, 10);
        });
        
        // Input focus effects
        const inputs = document.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('label').style.color = '#187661';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('label').style.color = '';
            });
        });
        
        // Agreement modal functionality
        const modal = document.getElementById('agreementModal');
        const viewAgreement = document.getElementById('viewAgreement');
        const closeModal = document.getElementById('closeModal');
        const agreeButton = document.getElementById('agreeButton');
        const agreementCheckbox = document.getElementById('agreement');
        
        viewAgreement.addEventListener('click', function() {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
        
        agreeButton.addEventListener('click', function() {
            agreementCheckbox.checked = true;
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
        
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    </script>
</body>
</html>