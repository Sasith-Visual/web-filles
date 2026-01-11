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
    <title>ඔබේ අදහස් සහ යෝජනා ඉදිරිපත් කරන්න</title>
    <link rel="icon" type="image/png" href="../../assets/images/tl.png">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Sinhala:wght@400;600&display=swap');
        
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Noto Sans Sinhala', sans-serif;
            background-color: #ffffff;
            color: #1a3e2f;
            margin: 0;
            padding: 0;
            line-height: 1.6;
            -webkit-text-size-adjust: 100%;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 15px;
            animation: fadeIn 0.8s ease-in-out;
        }
        
        h1 {
            color: #1a3e2f;
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.8em;
            position: relative;
            padding-bottom: 10px;
            line-height: 1.3;
        }
        
        h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: #1a3e2f;
            border-radius: 3px;
        }
        
        .form-group {
            margin-bottom: 20px;
            animation: slideUp 0.6s ease-out;
        }
        
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #1a3e2f;
            font-size: 1em;
        }
        
        input[type="text"], 
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #d1e7dd;
            border-radius: 6px;
            font-family: 'Noto Sans Sinhala', sans-serif;
            font-size: 1em;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
            
        }
        
        input[type="text"]:focus, 
        textarea:focus {
            border-color: #1a3e2f;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 62, 47, 0.2);
            background-color: #ffffff;
        }
        
        textarea {
            min-height: 150px;
            resize: vertical;
        }
        
        .file-upload {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload-btn {
            border: 2px dashed #d1e7dd;
            border-radius: 6px;
            padding: 20px 15px;
            text-align: center;
            background-color: #f8f9fa;
            color: #1a3e2f;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            display: block;
            font-size: 0.9em;
        }
        
        .file-upload-btn:hover {
            border-color: #1a3e2f;
            background-color: #e9f5f0;
        }
        
        .file-upload input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .submit-btn {
            background-color: #1a3e2f;
            color: white;
            border: none;
            padding: 14px 20px;
            font-size: 1em;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: block;
            width: 100%;
            font-family: 'Noto Sans Sinhala', sans-serif;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            -webkit-tap-highlight-color: transparent;
        }
        
        .submit-btn:hover {
            background-color: #0f2a1f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .submit-btn:active {
            transform: translateY(0);
        }
        
        .preview-image {
            max-width: 100%;
            margin-top: 10px;
            border-radius: 6px;
            display: none;
            border: 1px solid #d1e7dd;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(15px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-message {
            display: none;
            background-color: #d1e7dd;
            color: #1a3e2f;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            margin-top: 15px;
            animation: fadeIn 0.5s ease-out;
            font-size: 0.95em;
        }
        
        /* Mobile-specific optimizations */
        @media (max-width: 480px) {
            .container {
                padding: 10px;
            }
            
            h1 {
                font-size: 1.5em;
                margin-bottom: 15px;
            }
            
            input[type="text"], 
            textarea {
                padding: 10px;
                font-size: 0.95em;
            }
            
            textarea {
                min-height: 120px;
            }
            
            .file-upload-btn {
                padding: 15px 10px;
                font-size: 0.85em;
            }
            
            .submit-btn {
                padding: 12px 15px;
                font-size: 0.95em;
            }
        }
        
        /* Prevent zooming on input focus for mobile */
        @media screen and (max-width: 767px) {
            input, textarea {
                font-size: 16px !important;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/closed_site.php' ?>
    <div class="container">
        <h1>ඔබේ අදහස් සහ යෝජනා ඉදිරිපත් කරන්න</h1>
        
        <form id="proposalForm">
            <div class="form-group">
                <label for="topic">මාතෘකාව</label>
                <input type="text" id="topic" name="topic" placeholder="ඔබේ යෝජනාවේ මාතෘකාව..." required>
            </div>
            
            <div class="form-group">
                <label for="proposal">විස්තරය</label>
                <textarea id="proposal" name="proposal" placeholder="ඔබේ අදහස් හෝ යෝජනාව විස්තරාත්මකව..." required></textarea>
            </div>
            
            <div class="form-group">
                <label for="image">පින්තූරය ඇතුළත් කරන්න (විකල්ප)</label>
                <div class="file-upload">
                    <button type="button" class="file-upload-btn">පින්තූරය තෝරන්න හෝ මෙහි ඇදගෙන යන්න</button>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
                <img id="imagePreview" class="preview-image" src="#" alt="පින්තූර පෙරදසුන">
            </div>
            
            <button type="submit" class="submit-btn">යෝජනාව ඉදිරිපත් කරන්න</button>
        </form>
        
        <div id="successMessage" class="success-message">
            ඔබේ යෝජනාව සාර්ථකව ඉදිරිපත් කරන ලදී! ස්තූතියි.
        </div>
    </div>
    
    <script>
        document.getElementById('proposalForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Show loading state
            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.textContent = 'ප්‍රතික්ෂේප කරමින්...';
            submitBtn.disabled = true;
            
            // Simulate form submission (replace with actual AJAX call)
            setTimeout(function() {
                document.getElementById('proposalForm').style.display = 'none';
                document.getElementById('successMessage').style.display = 'block';
                
                // Reset form after 5 seconds
                setTimeout(function() {
                    document.getElementById('proposalForm').reset();
                    document.getElementById('proposalForm').style.display = 'block';
                    document.getElementById('successMessage').style.display = 'none';
                    document.getElementById('imagePreview').style.display = 'none';
                    submitBtn.textContent = 'යෝජනාව ඉදිරිපත් කරන්න';
                    submitBtn.disabled = false;
                }, 5000);
            }, 1500);
        });
        
        // Image preview functionality
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('පින්තූරයේ ප්‍රමාණය 5MB ට වඩා වැඩි විය නොහැක');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('imagePreview');
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Improved touch feedback for mobile
        const submitBtn = document.querySelector('.submit-btn');
        submitBtn.addEventListener('touchstart', function() {
            this.classList.add('active');
        });
        
        submitBtn.addEventListener('touchend', function() {
            this.classList.remove('active');
        });
        
        // Mobile-friendly file upload
        const fileUploadBtn = document.querySelector('.file-upload-btn');
        
        fileUploadBtn.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUploadBtn.style.borderColor = '#1a3e2f';
            fileUploadBtn.style.backgroundColor = '#e9f5f0';
        });
        
        fileUploadBtn.addEventListener('dragleave', () => {
            fileUploadBtn.style.borderColor = '#d1e7dd';
            fileUploadBtn.style.backgroundColor = '#f8f9fa';
        });
        
        fileUploadBtn.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUploadBtn.style.borderColor = '#d1e7dd';
            fileUploadBtn.style.backgroundColor = '#f8f9fa';
            
            if (e.dataTransfer.files.length) {
                document.getElementById('image').files = e.dataTransfer.files;
                const event = new Event('change');
                document.getElementById('image').dispatchEvent(event);
            }
        });

        // Redirect to dashboard when back button is pressed
history.pushState(null, null, location.href);
window.onpopstate = function() {
    window.location.href = '../dashboard.php';
};
        
        // Prevent keyboard zoom on focus (iOS)
        document.addEventListener('touchstart', function() {}, true);
    </script>

    <?php include '../../includes/user_auto_refresh.php'; ?>
</body>
</html>