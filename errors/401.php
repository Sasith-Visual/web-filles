<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>401 Error - Unauthorized</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #ff6b6b, #c56cf0);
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
        
        .error-animation {
            margin: 2rem auto;
            width: 200px;
            height: 200px;
            position: relative;
        }
        
        .lock-icon {
            width: 120px;
            height: 120px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
        }
        
        .lock-body {
            width: 80px;
            height: 60px;
            background: #ff6b6b;
            position: absolute;
            top: 30px;
            left: 20px;
            border-radius: 10px;
        }
        
        .lock-hole {
            width: 20px;
            height: 20px;
            background: white;
            border-radius: 50%;
            position: absolute;
            top: 20px;
            left: 30px;
        }
        
        .lock-shackle {
            width: 60px;
            height: 40px;
            border: 10px solid #ff6b6b;
            border-bottom: none;
            border-radius: 30px 30px 0 0;
            position: absolute;
            top: 10px;
            left: 30px;
            animation: shake 2s infinite;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .dashboard-btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(to right, #4facfe, #00f2fe);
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
            <div class="lock-icon">
                <div class="lock-body">
                    <div class="lock-hole"></div>
                </div>
                <div class="lock-shackle"></div>
            </div>
        </div>
        
        <h1 class="error-code">401</h1>
        <h2 class="error-title" id="errorTitle">Unauthorized</h2>
        <p class="error-message" id="errorMessage">
            You are not authorized to access this resource. Please log in with valid credentials.
        </p>
        
        <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
        <button class="dashboard-btn" onclick="history.back()" id="goBackBtn">Go Back</button>
        <button class="dashboard-btn" onclick="window.location.reload()" id="reloadBtn">Try Again</button>
        
        <p class="security-notice" id="securityNotice">
            Authentication required. Please provide valid credentials to access this resource.
        </p>
    </div>

    <script>
        const translations = {
            en: {
                errorTitle: "Unauthorized",
                errorMessage: "You are not authorized to access this resource. Please log in with valid credentials.",
                dashboardBtn: "Go to Dashboard",
                goBackBtn: "Go Back",
                reloadBtn: "Try Again",
                securityNotice: "Authentication required. Please provide valid credentials to access this resource."
            },
            si: {
                errorTitle: "අනුමත නොකළ",
                errorMessage: "මෙම සම්පත්වලට ප්‍රවේශ වීමට ඔබට අවසර නැත. කරුණාකර වලංගු අක්තපත්‍ර සමඟ පිවිසෙන්න.",
                dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න",
                goBackBtn: "ආපසු යන්න",
                reloadBtn: "නැවත උත්සාහ කරන්න",
                securityNotice: "සත්‍යාපනය අවශ්‍ය වේ. කරුණාකර මෙම සම්පතට ප්‍රවේශ වීමට වලංගු අක්තපත්‍ර ලබා දෙන්න."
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