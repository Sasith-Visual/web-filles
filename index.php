<?php
session_start();
$base_url = 'http://localhost/htdocs'; // Change to your domain

// Security: Regenerate session ID
session_regenerate_id(true);

// Redirect logic (user or guest)
if (isset($_SESSION['user_id'])) {
    $redirect_url = $base_url . '/system/dashboard.php';
} else {
    $redirect_url = $base_url . '/system/login.php';
}

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MACiNTERNAL — Redirecting</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #0b1020 0%, #0a1a2a 50%, #0b1020 100%);
            color: #fff;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .background-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }
        
        .particle {
            position: absolute;
            background: rgba(0, 212, 196, 0.1);
            border-radius: 50%;
            animation: float 15s infinite linear;
        }
        
        @keyframes float {
            0% {
                transform: translateY(0) translateX(0) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.8;
            }
            90% {
                opacity: 0.8;
            }
            100% {
                transform: translateY(-100vh) translateX(100px) rotate(360deg);
                opacity: 0;
            }
        }
        
        .container {
            position: relative;
            z-index: 10;
            text-align: center;
            width: 100%;
            max-width: 800px;
            padding: 20px;
        }
        
        .logo-container {
            position: relative;
            margin-bottom: 40px;
        }
        
        .logo-circle {
            width: 180px;
            height: 180px;
            margin: 0 auto 30px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, rgba(0, 212, 196, 0.9), rgba(0, 150, 200, 0.7));
            box-shadow: 0 0 40px rgba(0, 212, 196, 0.5);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 4s infinite ease-in-out;
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 0 40px rgba(0, 212, 196, 0.5);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 0 60px rgba(0, 212, 196, 0.8);
            }
        }
        
        .logo-inner {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(11, 16, 32, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo-image {
            width: 80px;
            height: 80px;
            object-fit: contain;
            filter: drop-shadow(0 0 10px rgba(0, 212, 196, 0.8));
            animation: logoPulse 3s infinite ease-in-out;
        }
        
        @keyframes logoPulse {
            0%, 100% {
                transform: scale(1);
                filter: drop-shadow(0 0 10px rgba(0, 212, 196, 0.8));
            }
            50% {
                transform: scale(1.05);
                filter: drop-shadow(0 0 15px rgba(0, 212, 196, 1));
            }
        }
        
        .logo-ring {
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            border-radius: 50%;
            border: 2px solid transparent;
            border-top: 2px solid #00d4c4;
            border-right: 2px solid #00d4c4;
            animation: rotate 8s infinite linear;
        }
        
        @keyframes rotate {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
        
        .logo-ring:nth-child(2) {
            top: -20px;
            left: -20px;
            right: -20px;
            bottom: -20px;
            border-top: 2px solid rgba(0, 212, 196, 0.7);
            border-right: 2px solid rgba(0, 212, 196, 0.7);
            animation: rotate 12s infinite linear reverse;
        }
        
        .logo-ring:nth-child(3) {
            top: -30px;
            left: -30px;
            right: -30px;
            bottom: -30px;
            border-top: 2px solid rgba(0, 212, 196, 0.4);
            border-right: 2px solid rgba(0, 212, 196, 0.4);
            animation: rotate 16s infinite linear;
        }
        
        .title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(to right, #00d4c4, #00a8ff);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 20px rgba(0, 212, 196, 0.5);
            letter-spacing: 3px;
            animation: titleGlow 3s infinite alternate;
        }
        
        @keyframes titleGlow {
            0% {
                text-shadow: 0 0 20px rgba(0, 212, 196, 0.5);
            }
            100% {
                text-shadow: 0 0 30px rgba(0, 212, 196, 0.8), 0 0 40px rgba(0, 212, 196, 0.4);
            }
        }
        
        .subtitle {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 40px;
            letter-spacing: 1px;
        }
        
        .progress-container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto 30px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            height: 8px;
            overflow: hidden;
            position: relative;
        }
        
        .progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(to right, #00d4c4, #00a8ff);
            border-radius: 10px;
            transition: width 0.3s ease;
            box-shadow: 0 0 10px rgba(0, 212, 196, 0.5);
        }
        
        .countdown {
            font-size: 1.5rem;
            font-weight: 600;
            color: #00d4c4;
            margin-bottom: 20px;
            text-shadow: 0 0 10px rgba(0, 212, 196, 0.5);
        }
        
        .loading-dots {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
        }
        
        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #00d4c4;
            opacity: 0.6;
            animation: dotPulse 1.5s infinite ease-in-out;
        }
        
        .dot:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .dot:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes dotPulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.6;
            }
            50% {
                transform: scale(1.2);
                opacity: 1;
            }
        }
        
        .hint {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.5);
            margin-top: 30px;
            font-style: italic;
        }
        
        @media (max-width: 768px) {
            .title {
                font-size: 2.5rem;
            }
            
            .logo-circle {
                width: 140px;
                height: 140px;
            }
            
            .logo-inner {
                width: 100px;
                height: 100px;
            }
            
            .logo-image {
                width: 60px;
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="background-particles" id="particles"></div>
    
    <div class="container">
        <div class="logo-container">
            <div class="logo-circle">
                <div class="logo-inner">
                    <!-- Replace with your logo path -->
                    <img src="assets/images/tl.png" alt="MACiNTERNAL Logo" class="logo-image">
                </div>
                <div class="logo-ring"></div>
                <div class="logo-ring"></div>
                <div class="logo-ring"></div>
            </div>
        </div>
        
        <h1 class="title">MACiNTERNAL</h1>
        <p class="subtitle">සියලු සේවාවන් එක් තැනකින් 🏢</p>
        
        <div class="progress-container">
            <div class="progress-bar" id="progressBar"></div>
        </div>
        
        <div class="countdown" id="countdown">යොමු කරමින් 🧍...</div>
        
        <div class="loading-dots">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>
        
        <p class="hint">M-0002 Nexus Update</p>
    </div>

    <script>
        // Performance optimization for 60fps animations
        const particlesContainer = document.getElementById('particles');
        const progressBar = document.getElementById('progressBar');
        const countdownElement = document.getElementById('countdown');
        
        // Create background particles
        function createParticles() {
            const particleCount = 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // Random properties
                const size = Math.random() * 10 + 5;
                const posX = Math.random() * 100;
                const delay = Math.random() * 15;
                const duration = Math.random() * 10 + 15;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}%`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.animationDuration = `${duration}s`;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Countdown and redirect logic
        function startCountdown() {
            const REDIRECT_URL = "<?php echo $redirect_url; ?>";
            let timeLeft = 5;
            let progress = 0;
            
            const interval = setInterval(() => {
                timeLeft--;
                progress += 20;
                
                // Update progress bar
                progressBar.style.width = `${progress}%`;
                
                // Update countdown text
                if (timeLeft > 0) {
                    countdownElement.textContent = `යොමු කරමින් ${timeLeft}...`;
                } else {
                    countdownElement.textContent = "දැන් යොමු කරමින්...";
                    clearInterval(interval);
                    
                    // Use replace to prevent back navigation to this page
                    setTimeout(() => {
                        window.location.replace(REDIRECT_URL);
                    }, 500);
                }
            }, 1000);
        }
        
        // Initialize everything when page loads
        window.addEventListener('load', () => {
            createParticles();
            
            // Start countdown after a brief delay for visual effect
            setTimeout(() => {
                startCountdown();
            }, 1000);
        });
        
        // Optimize animations for performance
        if ('requestAnimationFrame' in window) {
            // Use requestAnimationFrame for smoother animations
            let lastTime = 0;
            const vendors = ['ms', 'moz', 'webkit', 'o'];
            
            for (let x = 0; x < vendors.length && !window.requestAnimationFrame; ++x) {
                window.requestAnimationFrame = window[vendors[x] + 'RequestAnimationFrame'];
                window.cancelAnimationFrame = window[vendors[x] + 'CancelAnimationFrame'] || 
                                           window[vendors[x] + 'CancelRequestAnimationFrame'];
            }
            
            if (!window.requestAnimationFrame) {
                window.requestAnimationFrame = function(callback) {
                    const currTime = new Date().getTime();
                    const timeToCall = Math.max(0, 16 - (currTime - lastTime));
                    const id = window.setTimeout(() => {
                        callback(currTime + timeToCall);
                    }, timeToCall);
                    lastTime = currTime + timeToCall;
                    return id;
                };
            }
            
            if (!window.cancelAnimationFrame) {
                window.cancelAnimationFrame = function(id) {
                    clearTimeout(id);
                };
            }
        }
    </script>
</body>
</html>