<?php
// includes/user_auto_refresh.php
?>
<!-- Auto Refresh Script for Site Status -->
<script>
// Auto Refresh Script for Site Status Changes
let lastStatus = null;
let refreshCountdown = null;

// Smart API URL detection that works from any path
function getApiUrl() {
    // Get the current page's base URL
    const currentUrl = window.location.href;
    const baseUrl = currentUrl.split('/').slice(0, -1).join('/') + '/';
    
    // Try different possible paths for the API
    const possiblePaths = [
        'includes/check-site-status.php',
        '../includes/check-site-status.php',
        '../../includes/check-site-status.php',
        '../../../includes/check-site-status.php',
        '/includes/check-site-status.php'
    ];
    
    // Return the most likely correct path
    return possiblePaths[0];
}

// Test all possible paths and find the working one
function findWorkingApiPath() {
    const possiblePaths = [
        'includes/check-site-status.php',
        '../includes/check-site-status.php', 
        '../../includes/check-site-status.php',
        '../../../includes/check-site-status.php',
        '/includes/check-site-status.php',
        './includes/check-site-status.php'
    ];
    
    // Try each path until we find one that works
    return new Promise((resolve) => {
        let tried = 0;
        
        function tryNextPath() {
            if (tried >= possiblePaths.length) {
                console.error('No working API path found');
                resolve(null);
                return;
            }
            
            const testPath = possiblePaths[tried];
            console.log('Testing API path:', testPath);
            
            fetch(testPath)
                .then(response => {
                    if (response.ok) {
                        console.log('✅ Working API path found:', testPath);
                        resolve(testPath);
                    } else {
                        console.log('❌ Path failed:', testPath);
                        tried++;
                        tryNextPath();
                    }
                })
                .catch(error => {
                    console.log('❌ Path failed:', testPath, error);
                    tried++;
                    tryNextPath();
                });
        }
        
        tryNextPath();
    });
}

let apiUrl = null;

async function checkSiteStatus() {
    // If we don't have a working API URL yet, find one
    if (!apiUrl) {
        console.log('Finding working API path...');
        apiUrl = await findWorkingApiPath();
        if (!apiUrl) {
            console.error('Could not find working API path');
            return;
        }
    }
    
    console.log('Checking site status using:', apiUrl);
    
    fetch(apiUrl)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Site status:', data.is_closed);
            
            if (lastStatus === null) {
                // First check, just store the status
                lastStatus = data.is_closed;
                console.log('Initial status set to:', lastStatus);
            } else if (lastStatus !== data.is_closed) {
                // Status changed, refresh the page
                console.log('STATUS CHANGED! From', lastStatus, 'to', data.is_closed);
                startRefreshCountdown();
            }
            lastStatus = data.is_closed;
        })
        .catch(error => {
            console.error('Error checking site status:', error);
            // Reset API URL so we find a new one next time
            apiUrl = null;
            setTimeout(checkSiteStatus, 30000);
        });
}

function startRefreshCountdown() {
    let countdown = 10;
    
    // Create or update countdown display - CENTERED
    let countdownElement = document.getElementById('auto-refresh-countdown');
    if (!countdownElement) {
        countdownElement = document.createElement('div');
        countdownElement.id = 'auto-refresh-countdown';
        countdownElement.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #05fc74ff;
            color: white;
            padding: 25px;
            border-radius: 15px;
            z-index: 10000;
            font-family: Arial, sans-serif;
            font-weight: bold;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            text-align: center;
            min-width: 300px;
            font-size: 1.2rem;
            border: 3px solid #024b00ff;
        `;
        document.body.appendChild(countdownElement);
    }
    
    // Clear any existing countdown
    if (refreshCountdown) {
        clearInterval(refreshCountdown);
    }
    
    refreshCountdown = setInterval(() => {
        countdownElement.innerHTML = `
            <div style="font-size: 1.4rem; margin-bottom: 10px;">Found Some Changes Need To Be Refresh</div>
            <div style="font-size: 1.1rem; margin-bottom: 15px;">Refreshing in: <span style="font-size: 1.3rem;">${countdown}s</span></div>
            
        `;
        
        if (countdown <= 0) {
            clearInterval(refreshCountdown);
            window.location.reload();
        }
        countdown--;
    }, 1000);
}

function cancelRefresh() {
    if (refreshCountdown) {
        clearInterval(refreshCountdown);
        refreshCountdown = null;
    }
    const countdownElement = document.getElementById('auto-refresh-countdown');
    if (countdownElement) {
        countdownElement.remove();
    }
    // Check status again in 2 minutes
    setTimeout(() => {
        lastStatus = null;
        checkSiteStatus();
    }, 120000);
}

// Start the system
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Auto-refresh system starting...');
    console.log('Current page:', window.location.href);
    
    // Initial check
    checkSiteStatus();
    
    // Check every 10 seconds
    setInterval(checkSiteStatus, 10000);
});

// Check when user returns to the tab
document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        console.log('📄 Page became visible, checking status...');
        checkSiteStatus();
    }
});
</script>