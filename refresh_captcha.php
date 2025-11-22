<?php
session_start();

// Generate a new captcha code
function generateCaptchaCode()
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $captcha = '';
    for ($i = 0; $i < 6; $i++) {
        $captcha .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $captcha;
}

// Generate a new captcha and store it in session
$_SESSION['captcha'] = generateCaptchaCode();

// Return the new captcha code
echo $_SESSION['captcha'];
?>