<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

require_once '../includes/config.php';



if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_number = $db->real_escape_string($_POST['id_number']);
    $password = $_POST['password'];
    
    // Check if user exists and is approved
    $stmt = $db->prepare("SELECT * FROM users WHERE id_number = ? AND is_approved = 1");
    $stmt->bind_param("s", $id_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "වැරදි හැදුනුම්පත් අංකයක් හෝ මුරපදයක් ";
        }
    } else {
        $error = "ගිණුමක් නැත හෝ අනුමත කර නොමැත";
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>MACINTERNAL - ඇතුල්වන්න</title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">
    <link href="https://fonts.googleapis.com/css2?family=Iskoola+Pota:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #187661;
            --secondary-color: #4CAF50;
            --error-color: #e74c3c;
            --text-color: #333;
            --light-gray: #f5f5f5;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Iskoola Pota', Arial, sans-serif;
            background-color: #183340;
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            background-image: linear-gradient(135deg, #1b522dff 0%, #4e5250ff 100%);
        }
        
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 30px;
            background: #9ce7d1ff;
            border-radius: 10px;
            box-shadow: var(--shadow);
            transform: translateY(0);
            opacity: 1;
            transition: var(--transition);
            animation: fadeInUp 0.5s ease;
        }
        
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .logo-container img {
            max-width: 150px;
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
            font-size: 24px;
            position: relative;
            padding-bottom: 10px;
        }
        
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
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
        }
        
        input[type="text"], 
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: var(--transition);
        }
        
        input[type="text"]:focus, 
        input[type="password"]:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(24, 118, 97, 0.2);
        }
        
        button {
            width: 100%;
            padding: 14px;
            background-color: var(--primary-color);
            color: var(--white);
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        button:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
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
            display: flex;
            align-items: center;
        }
        
        .error::before {
            content: '!';
            display: inline-block;
            margin-right: 10px;
            background-color: var(--error-color);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            text-align: center;
            line-height: 20px;
            font-weight: bold;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: var(--text-color);
        }
        
        .register-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: bold;
            transition: var(--transition);
            display: inline-block;
            position: relative;
        }
        
        .register-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--primary-color);
            transition: var(--transition);
        }
        
        .register-link a:hover::after {
            width: 100%;
        }
        
        /* Password toggle */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 38px;
            cursor: pointer;
            color: #777;
        }
        
        /* Responsive adjustments */
        @media only screen and (max-width: 480px) {
            .login-container {
                padding: 25px 20px;
                margin: 20px;
            }
            
            h2 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            input[type="text"], 
            input[type="password"] {
                padding: 12px;
                font-size: 15px;
            }
            
            button {
                padding: 13px;
            }
        }
        
        @media only screen and (max-width: 360px) {
            .login-container {
                padding: 20px 15px;
            }
            
            h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-container">
            <img src="https://raw.githubusercontent.com/Sasiya123/macinternal-assets/main/main_logo.jpg" alt="MACINTERNAL Logo" width="70" height="70" style="border-radius: 50%" >
        </div>
        <h2>MACiNTERNAL ඇතුල්වන්න</h2>
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form action="login.php" method="post" id="loginForm">
            <div class="form-group">
                <label for="id_number">හැඳුනුම්පත් අංකය</label>
                <input type="text" id="id_number" name="id_number" required>
            </div>
            <div class="form-group">
                <label for="password">රහස්‍ය අංකය</label>
                <input type="password" id="password" name="password" required>
                <span class="password-toggle" id="togglePassword">👁️</span>
            </div>
            <button type="submit">ඇතුල් වන්න</button>
        </form>
        <div class="register-link">
            ගිණුමක් නැතිනම්? <a href="register.php">ලියාපදිංචි වන්න</a>
        </div>
        <div class="forgot-link" style="text-align: center; margin-top: 10px; font-size: 14px;">
    <a href="forgot_password.php" style="color: #187661; text-decoration: none;">
        මුරපදය අමතක වුණාද?
    </a>
</div>
    </div>

    <script>
        // Password toggle functionality
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
        
        // Form submission animation
        const loginForm = document.getElementById('loginForm');
        
        loginForm.addEventListener('submit', function(e) {
            const button = this.querySelector('button[type="submit"]');
            button.disabled = true;
            button.innerHTML = 'ඇතුල් වෙමින් ...';
            
            // Add loading animation
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            
            const loader = document.createElement('span');
            loader.style.position = 'absolute';
            loader.style.top = '0';
            loader.style.left = '-100%';
            loader.style.width = '100%';
            loader.style.height = '100%';
            loader.style.background = 'linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent)';
            loader.style.transition = 'none';
            button.appendChild(loader);
            
            // Animation
            setTimeout(() => {
                loader.style.left = '100%';
                loader.style.transition = 'left 1s ease';
            }, 10);
        });
        
        // Input focus effects
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('label').style.color = '#187661';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('label').style.color = '';
            });
        });
    </script>
</body>
</html>