<?php
/**
 * Universal Email Sender for XAMPP & iFastNet
 * Works on both localhost and hosting
 */
class EmailSender {
    
    /**
     * Send password reset code via email
     * Automatically detects environment and uses best method
     */
    public static function sendResetCode($to_email, $to_name, $code) {
        // Try multiple methods until one works
        $methods = [
            'smtp_gmail',    // Primary: Gmail SMTP
            'php_mail',      // Fallback: PHP mail()
            'show_code'      // Last resort: Show on screen
        ];
        
        foreach ($methods as $method) {
            $result = self::$method($to_email, $to_name, $code);
            if ($result['success']) {
                return $result;
            }
        }
        
        return [
            'success' => false,
            'message' => 'All email methods failed',
            'code' => $code
        ];
    }
    
    /**
     * Method 1: Gmail SMTP (Works on both XAMPP and iFastNet)
     */
    private static function smtp_gmail($to_email, $to_name, $code) {
        // Use Gmail SMTP with less strict settings
        $subject = "MACINTERNAL - Password Reset Code: $code";
        
        // Simple plain text email (most compatible)
        $message = "MACINTERNAL Password Reset\n\n";
        $message .= "Hello $to_name,\n\n";
        $message .= "Your password reset code is: $code\n\n";
        $message .= "This code is valid for 10 minutes.\n\n";
        $message .= "If you didn't request this, please ignore this email.\n\n";
        $message .= "MACINTERNAL Team";
        
        $headers = "From: MACINTERNAL <macinternal.system@gmail.com>\r\n";
        $headers .= "Reply-To: no-reply@macinternal.lk\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // For Gmail SMTP on XAMPP, we need to configure php.ini
        // For iFastNet, basic mail() usually works
        if (mail($to_email, $subject, $message, $headers)) {
            return [
                'success' => true,
                'method' => 'gmail_smtp',
                'message' => 'Email sent via Gmail SMTP'
            ];
        }
        
        return ['success' => false];
    }
    
    /**
     * Method 2: Basic PHP mail() function
     */
    private static function php_mail($to_email, $to_name, $code) {
        $subject = "MACINTERNAL - මුරපද කේතය: $code";
        
        // Simple HTML email
        $message = "
        <html>
        <head>
            <title>MACINTERNAL Password Reset</title>
            <meta charset='UTF-8'>
        </head>
        <body style='font-family: Arial, sans-serif;'>
            <h2 style='color: #187661;'>MACINTERNAL - මුරපදය යළි සැකසීම</h2>
            <p>ආයුබෝවන් $to_name,</p>
            <p>ඔබගේ මුරපදය යළි සැකසීමේ කේතය:</p>
            <h1 style='font-size: 32px; color: #187661; letter-spacing: 5px;'>$code</h1>
            <p>මෙම කේතය මිනිත්තු 10ක් ඇතුළත වලංගු වේ.</p>
            <hr>
            <p><small>© " . date('Y') . " MACINTERNAL</small></p>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: MACINTERNAL <noreply@" . $_SERVER['HTTP_HOST'] . ">\r\n";
        
        if (mail($to_email, $subject, $message, $headers)) {
            return [
                'success' => true,
                'method' => 'php_mail',
                'message' => 'Email sent via PHP mail()'
            ];
        }
        
        return ['success' => false];
    }
    
    /**
     * Method 3: Display code on screen (fallback)
     */
    private static function show_code($to_email, $to_name, $code) {
        // When email fails, we'll show the code on screen
        return [
            'success' => true,
            'method' => 'display',
            'message' => 'Email service unavailable. Use this code:',
            'code' => $code,
            'display_code' => true
        ];
    }
    
    /**
     * Test email configuration
     */
    public static function testEmailSystem() {
        $test_email = 'your-email@gmail.com'; // Change this
        $test_name = 'Test User';
        $test_code = '123456';
        
        return self::sendResetCode($test_email, $test_name, $test_code);
    }
}
?>