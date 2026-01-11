<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>400 Error - Bad Request</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea, #764ba2);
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
        
        .error-animation {
            margin: 2rem auto;
            width: 200px;
            height: 200px;
            position: relative;
        }
        
        .broken-request {
            width: 150px;
            height: 150px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        
        .request-piece {
            position: absolute;
            background: white;
            border-radius: 5px;
        }
        
        .piece-1 { width: 100px; height: 20px; top: 30px; left: 25px; transform: rotate(45deg); }
        .piece-2 { width: 100px; height: 20px; top: 80px; left: 25px; transform: rotate(-45deg); }
        .piece-3 { width: 20px; height: 100px; top: 25px; left: 65px; transform: rotate(45deg); }
        
        .security-notice {
            margin-top: 2rem;
            font-size: 0.9rem;
            opacity: 0.8;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 1rem;
        }
        
        @media (max-width: 768px) {
            .error-code { font-size: 5rem; }
            .error-title { font-size: 1.8rem; }
            .error-container { margin: 1rem; padding: 1.5rem; }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="language-toggle">
            <button class="lang-btn active" id="enBtn">EN</button>
            <button class="lang-btn" id="siBtn">SI</button>
        </div>
        
        <div class="error-animation">
            <div class="broken-request">
                <div class="request-piece piece-1"></div>
                <div class="request-piece piece-2"></div>
                <div class="request-piece piece-3"></div>
            </div>
        </div>
        
        <h1 class="error-code">400</h1>
        <h2 class="error-title" id="errorTitle">Bad Request</h2>
        <p class="error-message" id="errorMessage">
            The server cannot process the request due to a client error. Please check your request and try again.
        </p>
        
        <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
        <button class="dashboard-btn" onclick="history.back()" id="goBackBtn">Go Back</button>
        
        <p class="security-notice" id="securityNotice">
            For security reasons, detailed error information is not displayed.
        </p>
    </div>

    <script>
        const translations = {
            en: {
                errorTitle: "Bad Request",
                errorMessage: "The server cannot process the request due to a client error. Please check your request and try again.",
                dashboardBtn: "Go to Dashboard",
                goBackBtn: "Go Back",
                securityNotice: "For security reasons, detailed error information is not displayed."
            },
            si: {
                errorTitle: "වැරදි ඉල්ලීම",
                errorMessage: "සේවාදායකයට අනුග්‍රාහක දෝෂයක් හේතුවෙන් ඉල්ලීම සැකසීමට නොහැක. කරුණාකර ඔබගේ ඉල්ලීම පරීක්ෂා කර නැවත උත්සාහ කරන්න.",
                dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න",
                goBackBtn: "ආපසු යන්න",
                securityNotice: "ආරක්ෂක හේතුන් මත, විස්තරාත්මක දෝෂ තොරතුරු ප්‍රදර්ශනය නොකෙරේ."
            }
        };
        
        function setLanguage(lang) {
            document.getElementById('errorTitle').textContent = translations[lang].errorTitle;
            document.getElementById('errorMessage').textContent = translations[lang].errorMessage;
            document.getElementById('dashboardBtn').textContent = translations[lang].dashboardBtn;
            document.getElementById('goBackBtn').textContent = translations[lang].goBackBtn;
            document.getElementById('securityNotice').textContent = translations[lang].securityNotice;
            
            document.getElementById('enBtn').classList.toggle('active', lang === 'en');
            document.getElementById('siBtn').classList.toggle('active', lang === 'si');
            localStorage.setItem('preferredLanguage', lang);
        }
        
        document.getElementById('enBtn').addEventListener('click', () => setLanguage('en'));
        document.getElementById('siBtn').addEventListener('click', () => setLanguage('si'));
        
        setLanguage(localStorage.getItem('preferredLanguage') || 'en');
    </script>
</body>
</html>