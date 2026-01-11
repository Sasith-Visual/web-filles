<?php
// admin/site-control.php
session_start();
require '../includes/config.php';
require '../includes/site_control.php';

// Enhanced authentication check
if (!isset($_SESSION['admin_logged_in'])) {

    header("Location: admin_login.php");

    exit();

}

// CSRF: generate token for form ONLY if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = null;
$current_status = null;
$status_reason = '';

try {
    // fetch current status to show on page
    $status = get_site_status($db);
    $current_status = $status['is_closed'] ?? 0;
    $status_reason = $status['reason'] ?? '';
} catch (Exception $e) {
    $errors[] = "Failed to fetch current site status: " . $e->getMessage();
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Store the current CSRF token before any potential regeneration
    $current_csrf_token = $_SESSION['csrf_token'];
    
    if (!hash_equals($current_csrf_token, $_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        $action = ($_POST['action'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $admin_user = $_SESSION['username'] ?? 'unknown';

        // Validate inputs
        if (empty($action) || !in_array($action, ['open', 'close'])) {
            $errors[] = "Invalid action specified.";
        }
        
        // Only require reason when closing site
        if ($action === 'close' && empty($reason)) {
            $errors[] = "Please provide a reason for closing the site.";
        } elseif ($action === 'close' && strlen($reason) > 500) {
            $errors[] = "Reason must be less than 500 characters.";
        }

        // Process if no errors
        if (empty($errors)) {
            try {
                if ($action === 'close') {
                    set_site_status($db, 1, $reason, $admin_user);
                    $success = "Site closed successfully. User pages will refresh automatically.";
                } elseif ($action === 'open') {
                    // Use default reason for opening site
                    $open_reason = "Site opened by administrator";
                    set_site_status($db, 0, $open_reason, $admin_user);
                    $success = "Site opened successfully. User pages will refresh automatically.";
                }
                
                // Regenerate CSRF token after successful action ONLY
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                // Update current status
                $status = get_site_status($db);
                $current_status = $status['is_closed'] ?? 0;
                $status_reason = $status['reason'] ?? '';
                
                // Redirect to prevent form resubmission
                header("Location: " . $_SERVER['PHP_SELF'] . "?success=" . urlencode($success));
                exit();
                
            } catch (Exception $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OPEN/CLOSE MACiNTERNAL Site</title>
    <style>
        :root {
            --primary: #00534C;
            --secondary: #FFB500;
            --accent: #8D153A;
            --light: #f5f5f5;
            --dark: #333;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
            color: var(--dark);
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--primary);
            color: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            animation: fadeIn 1s ease-out;
        }
        
        h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .time-display {
            font-size: 1.8rem;
            font-weight: bold;
            margin: 20px 0;
            padding: 15px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            display: inline-block;
            animation: pulse 2s infinite;
        }
        
        .digital-clock-container {
            background: var(--dark);
            color: #00ff00;
            padding: 20px;
            border-radius: 10px;
            margin: 20px auto;
            max-width: 500px;
            font-family: 'Courier New', monospace;
            box-shadow: 0 0 20px rgba(0, 255, 0, 0.3);
        }
        
        .digital-clock {
            font-size: 2.5rem;
            text-align: center;
            font-weight: bold;
            text-shadow: 0 0 10px #00ff00;
        }
        
        .digital-date {
            font-size: 1.2rem;
            text-align: center;
            margin-top: 10px;
            color: #90ee90;
        }
        
        .dashboard {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: slideUp 0.5s ease-out;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }
        
        .card h2 {
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--secondary);
            text-align: center;
            font-size: 1.8rem;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border 0.3s ease, box-shadow 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(0, 83, 76, 0.2);
        }
        
        .radio-group {
            display: flex;
            gap: 30px;
            margin-top: 10px;
            justify-content: center;
        }
        
        .radio-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: normal;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 10px 20px;
            background: var(--light);
            border-radius: 5px;
            transition: background 0.3s ease;
        }
        
        .radio-group label:hover {
            background: #e0e0e0;
        }
        
        .radio-group input[type="radio"] {
            width: auto;
            transform: scale(1.2);
        }
        
        button {
            background: var(--primary);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            transition: background 0.3s ease, transform 0.2s ease;
            width: 100%;
            margin-top: 10px;
        }
        
        button:hover {
            background: var(--accent);
            transform: scale(1.02);
        }
        
        button:active {
            transform: scale(0.98);
        }
        
        button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .status-message {
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
            text-align: center;
            font-weight: 600;
            animation: fadeIn 0.5s ease-out;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-display {
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            font-weight: bold;
            font-size: 1.3rem;
            margin: 10px 0;
        }
        
        .status-open {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-closed {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .current-reason {
            background: #e2e3e5;
            color: #383d41;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 0.9rem;
            border-left: 4px solid #6c757d;
        }
        
        .info-box {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #bee5eb;
            margin: 15px 0;
            text-align: center;
        }
        
        footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(20px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(0, 83, 76, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(0, 83, 76, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 83, 76, 0); }
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                max-width: 100%;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .time-display {
                font-size: 1.5rem;
            }
            
            .digital-clock {
                font-size: 2rem;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 10px;
            }
        }

                .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .back-button {
            background: var(--secondary);
            color: var(--dark);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background 0.3s ease, transform 0.2s ease;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 10px;
        }
        
        .back-button:hover {
            background: #e6a400;
            transform: scale(1.05);
            color: var(--dark);
            text-decoration: none;
        }
        
        .back-button:active {
            transform: scale(0.98);
        }
        
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                text-align: center;
            }
            
            .back-button {
                margin-top: 10px;
            }
        }

    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="admin-header">
                <h1>OPEN/CLOSE MACiNTERNAL Site</h1>
                <a href="admin.php" class="back-button">← Back to Admin Panel</a>
            </div>
            <div class="time-display" id="sriLankanTime">
                Loading Sri Lankan time...
            </div>
            
            <div class="digital-clock-container">
                <div class="digital-clock" id="digitalClock">
                    --:--:--
                </div>
                <div class="digital-date" id="digitalDate">
                    Loading...
                </div>
            </div>
            <p>Real-time Sri Lankan time and date automatically updating</p>
        </header>
        
        <!-- Display PHP messages -->
        <?php if (!empty($errors)): ?>
            <div class="status-message error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="status-message success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <div class="dashboard">
            <div class="card">
                <h2>Site Status Control</h2>
                
                <div class="info-box">
                    <strong>Auto-Refresh Feature:</strong> When you open/close the site, all user pages will automatically refresh within 10 seconds to see the updated status.
                </div>
                
                <div class="form-group">
                    <label>Current Status:</label>
                    <div id="currentStatus" class="status-display <?php echo $current_status ? 'status-closed' : 'status-open'; ?>">
                        <?php echo $current_status ? 'CLOSED' : 'OPEN'; ?>
                    </div>
                    <?php if (!empty($status_reason)): ?>
                        <div class="current-reason">
                            <strong>Current Reason:</strong> <?php echo htmlspecialchars($status_reason); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form method="POST" id="statusForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="form-group">
                        <label>Action:</label>
                        <div class="radio-group">
                            <label><input type="radio" name="action" value="open" <?php echo !$current_status ? 'checked' : ''; ?>> Open Site</label>
                            <label><input type="radio" name="action" value="close" <?php echo $current_status ? 'checked' : ''; ?>> Close Site</label>
                        </div>
                    </div>
                    
                    <div class="form-group" id="reasonGroup">
                        <label for="reason">Reason for closing (shown to users):</label>
                        <textarea id="reason" name="reason" rows="3" placeholder="Enter reason for closing the site"></textarea>
                        <small style="color: #666; font-size: 0.9rem;">Note: Reason is only required when closing the site</small>
                    </div>
                    
                    <button type="submit" id="submitBtn">Apply Changes</button>
                </form>
            </div>
        </div>
        
        <footer>
            <p>OPEN/CLOSE MACiNTERNAL Site &copy; <?php echo date('Y'); ?> | All times displayed in Sri Lanka Standard Time (SLST)</p>
        </footer>
    </div>

    <script>
        // Real-time Sri Lankan time display
        function updateSriLankanTime() {
            const now = new Date();
            // Sri Lanka is UTC+5:30
            const options = { 
                timeZone: 'Asia/Colombo',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                weekday: 'long',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            };
            
            const formatter = new Intl.DateTimeFormat('en-US', options);
            const timeString = formatter.format(now);
            
            document.getElementById('sriLankanTime').textContent = timeString;
            
            // Update digital clock
            updateDigitalClock();
            
            // Update every second
            setTimeout(updateSriLankanTime, 1000);
        }
        
        // Digital clock function
        function updateDigitalClock() {
            const now = new Date();
            const options = { 
                timeZone: 'Asia/Colombo',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            };
            
            const dateOptions = {
                timeZone: 'Asia/Colombo',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                weekday: 'short'
            };
            
            const timeFormatter = new Intl.DateTimeFormat('en-US', options);
            const dateFormatter = new Intl.DateTimeFormat('en-US', dateOptions);
            
            const timeString = timeFormatter.format(now);
            const dateString = dateFormatter.format(now);
            
            document.getElementById('digitalClock').textContent = timeString;
            document.getElementById('digitalDate').textContent = dateString;
        }
        
        // Initialize time display
        updateSriLankanTime();
        
        // Form submission handling
        document.addEventListener('DOMContentLoaded', function() {
            const statusForm = document.getElementById('statusForm');
            const reasonGroup = document.getElementById('reasonGroup');
            const reasonInput = document.getElementById('reason');
            const radioButtons = document.querySelectorAll('input[name="action"]');
            const submitBtn = document.getElementById('submitBtn');
            
            // Toggle reason field based on action
            function toggleReasonField() {
                const selectedAction = document.querySelector('input[name="action"]:checked').value;
                if (selectedAction === 'close') {
                    reasonGroup.style.display = 'block';
                    reasonInput.required = true;
                } else {
                    reasonGroup.style.display = 'none';
                    reasonInput.required = false;
                }
            }
            
            // Initialize reason field visibility
            toggleReasonField();
            
            // Add event listeners to radio buttons
            radioButtons.forEach(radio => {
                radio.addEventListener('change', toggleReasonField);
            });
            
            // Status form submission
            statusForm.addEventListener('submit', function(e) {
                const formData = new FormData(statusForm);
                const action = formData.get('action');
                const reason = formData.get('reason');
                
                // Only validate reason if closing site
                if (action === 'close' && !reason.trim()) {
                    e.preventDefault();
                    alert('Please provide a reason for closing the site.');
                    return;
                }
                
                // Show loading state
                submitBtn.textContent = 'Processing...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>