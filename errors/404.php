<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Error - Page Not Found</title>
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
        
        .broken-link {
            width: 100px;
            height: 100px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        
        .link-piece {
            position: absolute;
            width: 20px;
            height: 100px;
            background: white;
            border-radius: 10px;
            transform-origin: bottom center;
        }
        
        .piece-1 { transform: rotate(45deg); }
        .piece-2 { transform: rotate(135deg); }
        .piece-3 { transform: rotate(225deg); }
        .piece-4 { transform: rotate(315deg); }
        
        .security-notice {
            margin-top: 2rem;
            font-size: 0.9rem;
            opacity: 0.8;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 1rem;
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
            <div class="broken-link">
                <div class="link-piece piece-1"></div>
                <div class="link-piece piece-2"></div>
                <div class="link-piece piece-3"></div>
                <div class="link-piece piece-4"></div>
            </div>
        </div>
        
        <h1 class="error-code">404</h1>
        <h2 class="error-title" id="errorTitle">Page Not Found</h2>
        <p class="error-message" id="errorMessage">
            The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.
        </p>
        
        <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
        <button class="dashboard-btn" onclick="history.back()" id="goBackBtn">Go Back</button>
        
        <p class="security-notice" id="securityNotice">
            For security reasons, this page does not disclose whether the requested resource exists.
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
                errorTitle: "Page Not Found",
                errorMessage: "The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.",
                dashboardBtn: "Go to Dashboard",
                goBackBtn: "Go Back",
                securityNotice: "For security reasons, this page does not disclose whether the requested resource exists."
            },
            si: {
                errorTitle: "පිටුව හමු නොවීය",
                errorMessage: "ඔබ සොයන පිටුව ඉවත් කර තිබිය හැක, එහි නම වෙනස් කර තිබිය හැක, හෝ තාවකාලිකව ලබා ගත නොහැක.",
                dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න",
                goBackBtn: "ආපසු යන්න",
                securityNotice: "ආරක්ෂක හේතුන් මත, මෙම පිටුව ඉල්ලූම් කළ සම්පත් පවතිනවාද යන්න හෙළි නොකරයි."
            }
        };
        
        function setLanguage(lang) {
            document.getElementById('errorTitle').textContent = translations[lang].errorTitle;
            document.getElementById('errorMessage').textContent = translations[lang].errorMessage;
            document.getElementById('dashboardBtn').textContent = translations[lang].dashboardBtn;
            document.getElementById('goBackBtn').textContent = translations[lang].goBackBtn;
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
        console.log('Error page loaded. No sensitive information disclosed.');
        
        // Add animation to broken link pieces
        const pieces = document.querySelectorAll('.link-piece');
        pieces.forEach((piece, index) => {
            piece.style.animation = `shake 2s infinite ${index * 0.2}s`;
        });
        
        // Add shake animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: rotate(calc(45deg + 90deg * ${pieces.length})); }
                25% { transform: rotate(calc(50deg + 90deg * ${pieces.length})); }
                75% { transform: rotate(calc(40deg + 90deg * ${pieces.length})); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>