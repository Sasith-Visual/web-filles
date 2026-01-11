<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 Error - Internal Server Error</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            overflow: hidden;
        }
        
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .error-container {
            text-align: center;
            max-width: 800px;
            padding: 2rem;
            background: rgba(0, 0, 0, 0.7);
            border-radius: 20px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        
        .error-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            animation: rotate 20s linear infinite;
            z-index: -1;
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: 900;
            margin-bottom: 1rem;
            text-shadow: 3px 3px 0 rgba(0, 0, 0, 0.3);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .error-title {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 0 rgba(0, 0, 0, 0.3);
        }
        
        .error-message {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .dashboard-btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(to right, #ff7e5f, #feb47b);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            margin: 10px;
            border: none;
            cursor: pointer;
        }
        
        .dashboard-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            background: linear-gradient(to right, #ff9068, #ffaa85);
        }
        
        .language-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            padding: 5px;
            display: flex;
        }
        
        .lang-btn {
            padding: 8px 15px;
            background: transparent;
            border: none;
            color: white;
            cursor: pointer;
            border-radius: 50px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .lang-btn.active {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .floating-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
        }
        
        .floating-element {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 15s infinite linear;
        }
        
        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); }
            100% { transform: translateY(-1000px) rotate(720deg); }
        }
        
        .error-animation {
            margin: 2rem auto;
            width: 200px;
            height: 200px;
            position: relative;
        }
        
        .server-icon {
            width: 120px;
            height: 120px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(255, 100, 100, 0.5);
        }
        
        .server-icon::before {
            content: '';
            position: absolute;
            width: 80px;
            height: 10px;
            background: #ff6b6b;
            top: 20px;
            left: 20px;
            border-radius: 5px;
            animation: blink 1.5s infinite;
        }
        
        .server-icon::after {
            content: '';
            position: absolute;
            width: 40px;
            height: 40px;
            border: 5px solid #ff6b6b;
            border-top: 5px solid transparent;
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation: spin 2s linear infinite;
        }
        
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.3; }
        }
        
        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }
        
        .warning-sign {
            position: absolute;
            top: -10px;
            right: -10px;
            width: 40px;
            height: 40px;
            background: #ff6b6b;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 1.5rem;
            animation: bounce 1s infinite alternate;
        }
        
        @keyframes bounce {
            0% { transform: scale(1); }
            100% { transform: scale(1.2); }
        }
        
        .security-notice {
            margin-top: 2rem;
            font-size: 0.9rem;
            opacity: 0.8;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 1rem;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .error-code {
                font-size: 5rem;
            }
            
            .error-title {
                font-size: 1.8rem;
            }
            
            .error-container {
                margin: 1rem;
                padding: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .dashboard-btn {
                width: 80%;
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
    <div class="floating-elements" id="floatingElements"></div>
    
    <div class="error-container">
        <div class="language-toggle">
            <button class="lang-btn active" id="enBtn">EN</button>
            <button class="lang-btn" id="siBtn">SI</button>
        </div>
        
        <div class="error-animation">
            <div class="server-icon">
                <div class="warning-sign">!</div>
            </div>
        </div>
        
        <h1 class="error-code">500</h1>
        <h2 class="error-title" id="errorTitle">Internal Server Error</h2>
        <p class="error-message" id="errorMessage">
            The server encountered an internal error or misconfiguration and was unable to complete your request.
        </p>
        
        <div class="action-buttons">
            <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
            <button class="dashboard-btn" onclick="history.back()" id="goBackBtn">Go Back</button>
            <button class="dashboard-btn" onclick="window.location.reload()" id="reloadBtn">Reload Page</button>
        </div>
        
        <p class="security-notice" id="securityNotice">
            For security reasons, detailed error information is not displayed. Please contact the administrator if the problem persists.
        </p>
    </div>

    <script>
        // Create floating elements
        const floatingElements = document.getElementById('floatingElements');
        for (let i = 0; i < 15; i++) {
            const element = document.createElement('div');
            element.classList.add('floating-element');
            const size = Math.random() * 30 + 10;
            element.style.width = `${size}px`;
            element.style.height = `${size}px`;
            element.style.left = `${Math.random() * 100}%`;
            element.style.animationDelay = `${Math.random() * 15}s`;
            element.style.animationDuration = `${15 + Math.random() * 15}s`;
            floatingElements.appendChild(element);
        }
        
        // Language switching functionality
        const enBtn = document.getElementById('enBtn');
        const siBtn = document.getElementById('siBtn');
        
        const translations = {
            en: {
                errorTitle: "Internal Server Error",
                errorMessage: "The server encountered an internal error or misconfiguration and was unable to complete your request.",
                dashboardBtn: "Go to Dashboard",
                goBackBtn: "Go Back",
                reloadBtn: "Reload Page",
                securityNotice: "For security reasons, detailed error information is not displayed. Please contact the administrator if the problem persists."
            },
            si: {
                errorTitle: "අභ්‍යන්තර සේවාදායක දෝෂය",
                errorMessage: "සේවාදායකය අභ්‍යන්තර දෝෂයක් හෝ වැරදි වින්‍යාසයක් හමු වී ඇති අතර ඔබගේ ඉල්ලීම සම්පූර්ණ කිරීමට නොහැකි විය.",
                dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න",
                goBackBtn: "ආපසු යන්න",
                reloadBtn: "පිටුව නැවුම් කරන්න",
                securityNotice: "ආරක්ෂක හේතුන් මත, විස්තරාත්මක දෝෂ තොරතුරු ප්‍රදර්ශනය නොකෙරේ. ගැටලුව පවතින්නේ නම් කරුණාකර පරිපාලකයා අමතන්න."
            }
        };
        
        function setLanguage(lang) {
            document.getElementById('errorTitle').textContent = translations[lang].errorTitle;
            document.getElementById('errorMessage').textContent = translations[lang].errorMessage;
            document.getElementById('dashboardBtn').textContent = translations[lang].dashboardBtn;
            document.getElementById('goBackBtn').textContent = translations[lang].goBackBtn;
            document.getElementById('reloadBtn').textContent = translations[lang].reloadBtn;
            document.getElementById('securityNotice').textContent = translations[lang].securityNotice;
            
            // Update active button
            if (lang === 'en') {
                enBtn.classList.add('active');
                siBtn.classList.remove('active');
            } else {
                siBtn.classList.add('active');
                enBtn.classList.remove('active');
            }
            
            // Store language preference
            localStorage.setItem('preferredLanguage', lang);
        }
        
        enBtn.addEventListener('click', () => setLanguage('en'));
        siBtn.addEventListener('click', () => setLanguage('si'));
        
        // Load preferred language
        const preferredLanguage = localStorage.getItem('preferredLanguage') || 'en';
        setLanguage(preferredLanguage);
        
        // Security measure - prevent information disclosure
        // This would normally be handled server-side
        console.log('500 Error page loaded. No sensitive server information disclosed.');
        
        // Add additional animation to server icon
        const serverIcon = document.querySelector('.server-icon');
        setInterval(() => {
            serverIcon.style.boxShadow = `0 0 ${10 + Math.random() * 20}px rgba(255, 100, 100, ${0.3 + Math.random() * 0.7})`;
        }, 1000);
    </script>
</body>
</html>