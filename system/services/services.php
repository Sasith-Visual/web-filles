<?php
require '../../includes/config.php';
require '../../includes/site_control.php';


$status = get_site_status($db); 
$site_closed = (bool)$status['is_closed'];
$close_reason = $status['reason'];
?><!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MACiNTERNAL - සේවා අංකය</title>
    <link rel="icon" type="image/png" href="../../assets/images/tl.png">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Sinhala:wght@400;700&display=swap');
        
        :root {
            --primary: #4a6bff;
            --secondary: #ff6b6b;
            --accent: #6bff6b;
            --dark: #1a1a2e;
            --light: #f8f9fa;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Noto Sans Sinhala', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            color: white;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        header {
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            animation: fadeIn 1.5s ease-out;
        }
        
        .logo {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 1rem;
            text-shadow: 0 0 15px rgba(74, 107, 255, 0.5);
        }
        
        .subtitle {
            font-size: 1.2rem;
            opacity: 0.8;
            margin-bottom: 2rem;
        }
        
        .profit-grid {

            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
            animation: slideUp 1s ease-out;
        }
        
        .profit-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .profit-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .profit-title {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            color: var(--accent);
            font-weight: 700;
        }
        
        .profit-amount {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            animation: fadeIn 1.5s ease-out;
        }
        
        .services-table th {
            background: rgba(74, 107, 255, 0.2);
            padding: 1rem;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid var(--primary);
        }
        
        .services-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .services-table tr:hover td {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .service-number {
            font-weight: 700;
            color: var(--secondary);
        }
        
        .service-name {
            font-weight: 500;
        }
        
        .service-profit {
            font-weight: 700;
            color: var(--accent);
        }
        
        .section-title {
            font-size: 2rem;
            margin: 3rem 0 1.5rem;
            position: relative;
            display: inline-block;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), transparent);
            border-radius: 3px;
        }
        
        .floating-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.1;
            background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjA1KSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
            animation: float 30s linear infinite;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(50px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes float {
            0% { transform: translate(0, 0); }
            25% { transform: translate(-5%, -5%); }
            50% { transform: translate(-10%, 0); }
            75% { transform: translate(-5%, 5%); }
            100% { transform: translate(0, 0); }
        }
        
        @media (max-width: 768px) {
            .profit-grid {
                grid-template-columns: 1fr;
            }
            
            .services-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/closed_site.php' ?>
    <div class="floating-bg"></div>
    
    <div class="container">
        <header>
            <div class="logo">MACiNTERNAL</div>
            <div class="subtitle">සේවා අංකය - වෙබ් අඩවිය තුළින් ලබාදෙන සේවාවන්</div>
        </header>
        
        <div class="profit-grid">
            <div class="profit-card">
                <div class="profit-title">කොටස් මිල සඳහා</div>
                <div class="profit-amount">30%</div>
            </div>
            <div class="profit-card">
                <div class="profit-title">ප්‍රසාද දීමනා සහ ව්‍යාපාරික සාමාජික වගකීම්</div>
                <div class="profit-amount">5%</div>
            </div>
            <div class="profit-card">
                <div class="profit-title">පවුලේ ආදායම සඳහා</div>
                <div class="profit-amount">20%</div>
            </div>
            <div class="profit-card">
                <div class="profit-title">පුද්ගලික ආදායම සඳහා</div>
                <div class="profit-amount">30%</div>
            </div>
            <div class="profit-card">
                <div class="profit-title">කණ්ඩායම් ආදායම සඳහා</div>
                <div class="profit-amount">15%</div>
            </div>
        </div>
        
        <h2 class="section-title">සේවා ලැයිස්තුව</h2>
        
        <table class="services-table">
            <thead>
                <tr>
                    <th>අංකය</th>
                    <th>සේවාව</th>
                    <th>ලාභය</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="service-number">1.1</td>
                    <td class="service-name">රීලෝඩ් දැමීම Dialog</td>
                    <td class="service-profit">4%</td>
                </tr>
                <tr>
                    <td class="service-number">1.2</td>
                    <td class="service-name">රීලෝඩ් දැමීම Mobitel</td>
                    <td class="service-profit">5%</td>
                </tr>
                <tr>
                    <td class="service-number">1.3</td>
                    <td class="service-name">රීලෝඩ් දැමීම Hutch</td>
                    <td class="service-profit">6%</td>
                </tr>
                <tr>
                    <td class="service-number">1.4</td>
                    <td class="service-name">රීලෝඩ් දැමීම Etisalrt</td>
                    <td class="service-profit">6%</td>
                </tr>
                <tr>
                    <td class="service-number">1.5</td>
                    <td class="service-name">රීලෝඩ් දැමීම Airtel</td>
                    <td class="service-profit">5%</td>
                </tr>
                <tr>
                    <td class="service-number">2</td>
                    <td class="service-name">බැංකු තැන්පතු</td>
                    <td class="service-profit">Free</td>
                </tr>
                <tr>
                    <td class="service-number">3</td>
                    <td class="service-name">බිල්පත් ගෙවීම්</td>
                    <td class="service-profit">1%</td>
                </tr>
                <tr>
                    <td class="service-number">4</td>
                    <td class="service-name">සුභසාධන වෙළඳ සැල</td>
                    <td class="service-profit">1%-30%</td>
                </tr>
                <tr>
                    <td class="service-number">5</td>
                    <td class="service-name">කූරියර් සේවාව</td>
                    <td class="service-profit">Per Kg</td>
                </tr>
                <tr>
                    <td class="service-number">6</td>
                    <td class="service-name">තැපැල් ප්‍රේෂණ</td>
                    <td class="service-profit">Free</td>
                </tr>
                <tr>
                    <td class="service-number">7</td>
                    <td class="service-name">P2P</td>
                    <td class="service-profit">Free</td>
                </tr>
                <tr>
                    <td class="service-number">8</td>
                    <td class="service-name">බලයලත් වෙළඳසැල් මගින් මුදල් ලබා ගැනීම</td>
                    <td class="service-profit">-</td>
                </tr>
                <tr>
                    <td class="service-number">9</td>
                    <td class="service-name">ණය මුදලක් ලබා ගැනීම</td>
                    <td class="service-profit">Rs 20-50</td>
                </tr>
                <tr>
                    <td class="service-number">10</td>
                    <td class="service-name">බැංකු ණය වාරික ගෙවීම</td>
                    <td class="service-profit">Free</td>
                </tr>
                <tr>
                    <td class="service-number">11</td>
                    <td class="service-name">රක්ෂණ වාරික ගෙවීම</td>
                    <td class="service-profit">0%</td>
                </tr>
                <tr>
                    <td class="service-number">12</td>
                    <td class="service-name">ණය කාඩ් පත් සඳහා ගෙවීම</td>
                    <td class="service-profit">Free</td>
                </tr>
                <tr>
                    <td class="service-number">13</td>
                    <td class="service-name">උකස් කළ රන් භාණ්ඩ සඳහා පොලී ගෙවීම</td>
                    <td class="service-profit">8%</td>
                </tr>
                <tr>
                    <td class="service-number">14</td>
                    <td class="service-name">රක්ෂණ සේවා</td>
                    <td class="service-profit">6%-30%</td>
                </tr>
                <tr>
                    <td class="service-number">15</td>
                    <td class="service-name">කල්බදු ලීසින් සේවාව (Finance)</td>
                    <td class="service-profit">1%-2%</td>
                </tr>
                <tr>
                    <td class="service-number">16</td>
                    <td class="service-name">වාහන ආදායම් බදු ගෙවීම</td>
                    <td class="service-profit">0.06%</td>
                </tr>
                <tr>
                    <td class="service-number">17</td>
                    <td class="service-name">තක්සේරු/වරිපනම් බදු ගෙවීම</td>
                    <td class="service-profit">0.06%</td>
                </tr>
                <tr>
                    <td class="service-number">18</td>
                    <td class="service-name">පහසු ගෙවීමේ ක්‍රමයට ජංගම දුරකථන මිලදී ගැනීම</td>
                    <td class="service-profit">0.16%</td>
                </tr>
                <tr>
                    <td class="service-number">19</td>
                    <td class="service-name">පරිගණක උපාංග හා සේවා අලෙවිය</td>
                    <td class="service-profit">0.16%</td>
                </tr>
                <tr>
                    <td class="service-number">20</td>
                    <td class="service-name">වෙබ් අඩවි නිර්මාණය</td>
                    <td class="service-profit">0.20%</td>
                </tr>
                <tr>
                    <td class="service-number">21</td>
                    <td class="service-name">පරිගණක උපදේශන සේවා</td>
                    <td class="service-profit">Free</td>
                </tr>
                <tr>
                    <td class="service-number">22</td>
                    <td class="service-name">සිංහල බෙහෙත් වර්ග</td>
                    <td class="service-profit">1%</td>
                </tr>
                <tr>
                    <td class="service-number">23</td>
                    <td class="service-name">හඳහන සෑදීම සහ පලාපල</td>
                    <td class="service-profit">Rs 100</td>
                </tr>
                <tr>
                    <td class="service-number">24</td>
                    <td class="service-name">සමාගම තුළ කොටස් ලබාගැනීම</td>
                    <td class="service-profit">6%</td>
                </tr>
                <tr>
                    <td class="service-number">25</td>
                    <td class="service-name">සමාගම තුළ කොටස් විකිණීම</td>
                    <td class="service-profit">10%</td>
                </tr>
                <tr>
                    <td class="service-number">26</td>
                    <td class="service-name">විදේශ මුදල් ප්‍රේෂණය</td>
                    <td class="service-profit">Not Define</td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <script>

        // Redirect to dashboard when back button is pressed
history.pushState(null, null, location.href);
window.onpopstate = function() {
    window.location.href = '../dashboard.php';
};
        // Add animation to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.services-table tbody tr');
            
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.classList.add('animate__animated', 'animate__fadeInUp');
            });
        });
    </script>
    <?php include '../../includes/user_auto_refresh.php'; ?>
</body>
</html>