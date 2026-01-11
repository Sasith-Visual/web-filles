<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Error - Forbidden</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #ff9a9e, #fad0c4);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #333;
            overflow: hidden;
        }
        
        .error-container {
            text-align: center;
            max-width: 800px;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 20px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: 900;
            margin-bottom: 1rem;
            color: #ff6b6b;
            animation: pulse 2s infinite;
        }
        
        .error-animation {
            margin: 2rem auto;
            width: 200px;
            height: 200px;
            position: relative;
        }
        
        .stop-sign {
            width: 120px;
            height: 120px;
            background: #ff6b6b;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(45deg);
            border-radius: 15px;
            animation: blink 1.5s infinite;
        }
        
        .stop-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            color: white;
            font-weight: bold;
            font-size: 2rem;
        }
        
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.7; }
        }
        
        .dashboard-btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(to right, #ff6b6b, #ff8e8e);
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
            background: rgba(0, 0, 0, 0.1);
            border-radius: 50px;
            padding: 5px;
            display: flex;
        }
        
        .lang-btn {
            padding: 8px 15px;
            background: transparent;
            border: none;
            color: #333;
            cursor: pointer;
            border-radius: 50px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .lang-btn.active {
            background: rgba(0, 0, 0, 0.1);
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
            <div class="stop-sign">
                <div class="stop-text">!</div>
            </div>
        </div>
        
        <h1 class="error-code">403</h1>
        <h2 class="error-title" id="errorTitle">Forbidden</h2>
        <p class="error-message" id="errorMessage">
            You don't have permission to access this resource on this server.
        </p>
        
        <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
        <button class="dashboard-btn" onclick="history.back()" id="goBackBtn">Go Back</button>
        
        <p class="security-notice" id="securityNotice">
            Access to this resource is restricted. Contact administrator for permissions.
        </p>
    </div>

    <script>
        const translations = {
            en: {
                errorTitle: "Forbidden",
                errorMessage: "You don't have permission to access this resource on this server.",
                dashboardBtn: "Go to Dashboard",
                goBackBtn: "Go Back",
                securityNotice: "Access to this resource is restricted. Contact administrator for permissions."
            },
            si: {
                errorTitle: "තහනම්",
                errorMessage: "මෙම සේවාදායකයේ මෙම සම්පතට ප්‍රවේශ වීමට ඔබට අවසර නැත.",
                dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න",
                goBackBtn: "ආපසු යන්න",
                securityNotice: "මෙම සම්පතට ප්‍රවේශය සීමා කර ඇත. අවසර සඳහා පරිපාලකයා අමතන්න."
            }
        };
        
        function setLanguage(lang) {
            Object.keys(translations[lang]).forEach(key => {
                const element = document.getElementById(key);
                if (element) element.textContent = translations[lang][key];
            });
            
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