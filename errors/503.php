<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 Error - Service Unavailable</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            overflow: hidden;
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
        
        .error-animation {
            margin: 2rem auto;
            width: 200px;
            height: 200px;
            position: relative;
        }
        
        .maintenance-icon {
            width: 150px;
            height: 150px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        
        .gear {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: rotate 4s linear infinite;
        }
        
        .gear-large {
            width: 80px;
            height: 80px;
            top: 10px;
            left: 10px;
        }
        
        .gear-small {
            width: 50px;
            height: 50px;
            top: 60px;
            left: 80px;
            animation-direction: reverse;
        }
        
        .gear-teeth {
            position: absolute;
            background: white;
            width: 15px;
            height: 30px;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .gear-teeth::before, .gear-teeth::after {
            content: '';
            position: absolute;
            background: white;
            width: 15px;
            height: 30px;
        }
        
        .gear-teeth::before {
            transform: rotate(45deg);
            top: -10px;
            left: -10px;
        }
        
        .gear-teeth::after {
            transform: rotate(-45deg);
            top: -10px;
            right: -10px;
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
            <div class="maintenance-icon">
                <div class="gear gear-large">
                    <div class="gear-teeth"></div>
                </div>
                <div class="gear gear-small">
                    <div class="gear-teeth"></div>
                </div>
            </div>
        </div>
        
        <h1 class="error-code">503</h1>
        <h2 class="error-title" id="errorTitle">Service Unavailable</h2>
        <p class="error-message" id="errorMessage">
            The server is currently unavailable due to maintenance or temporary overload. Please try again later.
        </p>
        
        <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
        <button class="dashboard-btn" onclick="window.location.reload()" id="reloadBtn">Try Again</button>
        
        <p class="security-notice" id="securityNotice">
            We're performing maintenance. The service will be back shortly.
        </p>
    </div>

    <script>
        const translations = {
            en: {
                errorTitle: "Service Unavailable",
                errorMessage: "The server is currently unavailable due to maintenance or temporary overload. Please try again later.",
                dashboardBtn: "Go to Dashboard",
                reloadBtn: "Try Again",
                securityNotice: "We're performing maintenance. The service will be back shortly."
            },
            si: {
                errorTitle: "සේවය නොමැත",
                errorMessage: "පරිපාලනය හෝ තාවකාලික අධි බර හේතුවෙන් සේවාදායකය දැනට ලබා ගත නොහැක. කරුණාකර පසුව නැවත උත්සාහ කරන්න.",
                dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න",
                reloadBtn: "නැවත උත්සාහ කරන්න",
                securityNotice: "අපි පරිපාලන කටයුතු සිදු කරන්නෙමු. සේවය ඉක්මනින් නැවත ලබා ගත හැකිය."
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