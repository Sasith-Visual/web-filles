<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>502 Error - Bad Gateway</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: linear-gradient(135deg, #667eea, #764ba2); height: 100vh; display: flex; justify-content: center; align-items: center; color: white; }
        .error-container { text-align: center; max-width: 800px; padding: 2rem; background: rgba(0, 0, 0, 0.7); border-radius: 20px; }
        .error-code { font-size: 8rem; font-weight: 900; margin-bottom: 1rem; animation: pulse 2s infinite; }
        .dashboard-btn { display: inline-block; padding: 12px 30px; background: linear-gradient(to right, #ff7e5f, #feb47b); color: white; text-decoration: none; border-radius: 50px; margin: 10px; }
        @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="language-toggle">
            <button class="lang-btn active" id="enBtn">EN</button>
            <button class="lang-btn" id="siBtn">SI</button>
        </div>
        <h1 class="error-code">502</h1>
        <h2 id="errorTitle">Bad Gateway</h2>
        <p id="errorMessage">The server received an invalid response from the upstream server.</p>
        <a href="http://localhost/htdocs/system/dashboard.php" class="dashboard-btn" id="dashboardBtn">Go to Dashboard</a>
        <button class="dashboard-btn" onclick="history.back()" id="goBackBtn">Go Back</button>
    </div>
    <script>
        const translations = {
            en: { errorTitle: "Bad Gateway", errorMessage: "The server received an invalid response from the upstream server.", dashboardBtn: "Go to Dashboard", goBackBtn: "Go Back" },
            si: { errorTitle: "වැරදි ද්වාරය", errorMessage: "සේවාදායකයට ඉහළ මට්ටමේ සේවාදායකයෙන් වලංගු නොවන ප්‍රතිචාරයක් ලැබුණි.", dashboardBtn: "ඩෑෂ්බෝඩ් වෙත යන්න", goBackBtn: "ආපසු යන්න" }
        };
        function setLanguage(lang) { Object.keys(translations[lang]).forEach(key => { document.getElementById(key).textContent = translations[lang][key]; }); }
        document.getElementById('enBtn').addEventListener('click', () => setLanguage('en')); document.getElementById('siBtn').addEventListener('click', () => setLanguage('si')); setLanguage('en');
    </script>
</body>
</html>