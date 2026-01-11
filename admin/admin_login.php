<?php

session_start();
header('Content-Type: text/html; charset=utf-8');

require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $db->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    
    $stmt = $db->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            
            // Log the login activity
            $log_stmt = $db->prepare("INSERT INTO admin_activity_logs (admin_id, admin_username, action_type, description, ip_address, user_agent) VALUES (?, ?, 'login', 'Admin logged in successfully', ?, ?)");
            $log_stmt->bind_param('isss', $admin['id'], $admin['username'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']);
            $log_stmt->execute();
            
            header("Location: admin.php");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MACINTERNAL - පරිපාලක ඇතුල්වීම</title>
    <link rel="icon" type="image/png" href="../assets/images/tl.png">

    <style>
body {
    font-family: 'Iskoola Pota', 'Noto Sans Sinhala', Arial, sans-serif;
    background: linear-gradient(135deg, #0a192f 0%, #0d2b4b 40%, #143e25 70%, #000000 100%);
    color: #e0e0e0;
    margin: 0;
    padding: 20px;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    box-sizing: border-box;
}

/* Simplified background elements */
.bg-particles {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: -1;
    pointer-events: none;
}

.particle {
    position: absolute;
    background-color: rgba(100, 255, 218, 0.1);
    border-radius: 50%;
    animation: float 20s infinite linear;
}

@keyframes float {
    0% {
        transform: translateY(0) translateX(0);
    }
    100% {
        transform: translateY(-100px) translateX(50px);
    }
}

.login-container {
    width: 380px;
    padding: 40px 35px;
    background: rgba(25, 30, 40, 0.9);
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
    display: flex;
    flex-direction: column;
    animation: fadeIn 0.5s ease-out;
    backdrop-filter: blur(5px);
    border: 1px solid rgba(100, 255, 218, 0.1);
    position: relative;
    overflow: hidden;
    z-index: 1;
    box-sizing: border-box;
}

@keyframes fadeIn {
    from { 
        opacity: 0; 
        transform: translateY(20px);
    }
    to { 
        opacity: 1; 
        transform: translateY(0);
    }
}

h2 {
    text-align: center;
    color: #64ffda;
    margin: 0 0 28px 0;
    font-size: 1.5em;
    font-weight: 600;
    letter-spacing: 1px;
    padding: 0;
    width: 100%;
}

.form-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 0;
    width: 100%;
    box-sizing: border-box;
    position: relative;
}

form {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 16px;
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #64ffda;
    font-size: 1em;
    width: 100%;
    box-sizing: border-box;
}

input[type="text"], input[type="password"] {
    width: 100%;
    padding: 14px;
    border: 1px solid #333;
    border-radius: 8px;
    background: rgba(20, 25, 35, 0.8);
    color: #e0e0e0;
    font-size: 1em;
    transition: all 0.2s ease;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3);
    box-sizing: border-box;
    margin: 0;
    font-family: inherit;
}

input[type="text"]:focus, input[type="password"]:focus {
    border-color: #64ffda;
    box-shadow: 0 0 8px rgba(100, 255, 218, 0.3), inset 0 2px 4px rgba(0, 0, 0, 0.3);
    outline: none;
}

.password-container {
    position: relative;
    width: 100%;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #64ffda;
    cursor: pointer;
    padding: 5px;
    width: auto;
    font-size: 0.9em;
    transition: color 0.2s ease;
}

.toggle-password:hover {
    color: #4ecca3;
    background: none;
    transform: translateY(-50%);
    box-shadow: none;
}

.toggle-password:active {
    transform: translateY(-50%);
}

button[type="submit"] {
    width: 100%;
    padding: 14px;
    background: linear-gradient(90deg, #1a2a3a 0%, #143e25 100%);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 1.1em;
    font-weight: bold;
    cursor: pointer;
    margin-top: 10px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
    transition: all 0.2s ease;
    position: relative;
    overflow: hidden;
    z-index: 1;
    box-sizing: border-box;
}

button[type="submit"]:hover {
    background: linear-gradient(90deg, #143e25 0%, #1a2a3a 100%);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
}

button[type="submit"]:active {
    transform: translateY(0);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
}

.error {
    background: rgba(220, 53, 69, 0.15);
    color: #ff6b6b;
    border-left: 4px solid #ff6b6b;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 1em;
    animation: shake 0.3s;
    width: 100%;
    box-shadow: 0 4px 10px rgba(220, 53, 69, 0.2);
    box-sizing: border-box;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-3px); }
    75% { transform: translateX(3px); }
}

/* Loading state */
.loading {
    opacity: 0.7;
    pointer-events: none;
}

.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid transparent;
    border-top: 2px solid #64ffda;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@media (max-width: 480px) {
    body {
        padding: 15px;
    }
    
    .login-container {
        width: 100%;
        max-width: 340px;
        padding: 30px 25px;
    }
    
    h2 {
        font-size: 1.3em;
        margin-bottom: 24px;
    }
    
    input[type="text"], input[type="password"] {
        padding: 12px;
        padding-right: 40px;
    }
    
    button[type="submit"] {
        padding: 12px;
        margin-top: 8px;
    }
    
    .toggle-password {
        right: 8px;
        padding: 4px;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    .login-container {
        animation: none;
    }
    
    .particle {
        animation: none;
        opacity: 0.1;
    }
    
    input[type="text"]:focus, input[type="password"]:focus {
        transform: none;
    }
    
    button[type="submit"]:hover {
        transform: none;
    }
    
    .error {
        animation: none;
    }
}
    </style>
</head>
<body>
    <div class="login-container">
        <h2>MACINTERNAL - පරිපාලක ඇතුල්වීම</h2>
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form action="admin_login.php" method="post" id="loginForm">
            <div class="form-group">
                <label for="username">පරිශීලක නාමය</label>
                <input type="text" id="username" name="username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">මුරපදය</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" class="toggle-password" aria-label="Show password">
                        <span class="show-text">👁️</span>
                        <span class="hide-text" style="display: none;">🔒</span>
                    </button>
                </div>
            </div>
            <button type="submit" id="loginBtn">ඇතුල් වන්න</button>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Create minimal background particles (reduced count)
        const container = document.createElement('div');
        container.className = 'bg-particles';
        document.body.appendChild(container);
        
        const particleCount = 8; // Reduced from 20
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            
            // Random properties with reduced motion
            const size = Math.random() * 8 + 2; // Smaller particles
            const posX = Math.random() * 100;
            const posY = Math.random() * 100;
            const delay = Math.random() * 3;
            const duration = Math.random() * 15 + 20; // Slower animation
            
            // Apply styles
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            particle.style.left = `${posX}%`;
            particle.style.top = `${posY}%`;
            particle.style.animationDelay = `${delay}s`;
            particle.style.animationDuration = `${duration}s`;
            
            // Add to container
            container.appendChild(particle);
        }

        // Toggle password visibility
        const togglePassword = document.querySelector('.toggle-password');
        const passwordInput = document.getElementById('password');
        const showText = document.querySelector('.show-text');
        const hideText = document.querySelector('.hide-text');

        togglePassword.addEventListener('click', function() {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            showText.style.display = isPassword ? 'none' : 'inline';
            hideText.style.display = isPassword ? 'inline' : 'none';
            
            // Add focus back to password field
            passwordInput.focus();
        });

        // Allow space bar to toggle password visibility when focused on toggle button
        togglePassword.addEventListener('keydown', function(e) {
            if (e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                togglePassword.click();
            }
        });

        // Form submission handling
        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');

        loginForm.addEventListener('submit', function(e) {
            // Simple validation
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                return;
            }
            
            // Show loading state
            loginBtn.classList.add('loading');
            loginBtn.disabled = true;
            loginBtn.innerHTML = 'ප්‍රවේශ වෙමින්...';
        });

        // Enter key support
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const focused = document.activeElement;
                if (focused && (focused.type === 'text' || focused.type === 'password')) {
                    loginForm.requestSubmit();
                }
            }
        });

        // Auto-focus username field
        document.getElementById('username').focus();

        // Check for reduced motion preference
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.body.classList.add('reduced-motion');
        }
    });

    // Handle page visibility changes to reduce animations when tab is not active
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            document.body.classList.add('reduced-motion');
        } else {
            document.body.classList.remove('reduced-motion');
        }
    });
    </script>
</body>
</html>