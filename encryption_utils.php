<?php

define('ENCRYPTION_KEY', 'CMU_LibrarySystem_SecureKey_2025');
define('ENCRYPTION_ALGO', 'aes-256-gcm');

function encryptBorrowData($borrowCode, $itemId, $userId)
{
    $payload = [
        'c' => $borrowCode,
        'i' => $itemId,
        'u' => $userId,
        't' => time(),
        'n' => bin2hex(random_bytes(4))
    ];

    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);

    $randomData = random_bytes(28);
    $salt = substr($randomData, 0, 16);
    $iv = substr($randomData, 16, 12);

    $derivedKey = hash_pbkdf2('sha256', ENCRYPTION_KEY, $salt, 5000, 32, true);

    $ciphertext = openssl_encrypt(
        $json,
        ENCRYPTION_ALGO,
        $derivedKey,
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );

    if ($ciphertext === false) {
        throw new Exception("Encryption failed: " . openssl_error_string());
    }

    $combined = "\x01" . $salt . $iv . $tag . $ciphertext;

    $encoded = rtrim(strtr(base64_encode($combined), '+/', '-_'), '=');

    $randomPadding = bin2hex(random_bytes(4));
    
    return $encoded . '.' . $randomPadding;
}

function decryptBorrowData($encryptedData)
{
    try {
        $pos = strpos($encryptedData, '.');
        if ($pos !== false) {
            $encryptedData = substr($encryptedData, 0, $pos);
        }

        $encryptedData = base64_decode(strtr($encryptedData, '-_', '+/'), true);
        
        if ($encryptedData === false || strlen($encryptedData) < 46) {
            return false;
        }

        if (ord($encryptedData[0]) !== 1) {
            return false;
        }

        $salt = substr($encryptedData, 1, 16);
        $iv = substr($encryptedData, 17, 12);
        $tag = substr($encryptedData, 29, 16);
        $ciphertext = substr($encryptedData, 45);

        $derivedKey = hash_pbkdf2('sha256', ENCRYPTION_KEY, $salt, 5000, 32, true);

        $decrypted = openssl_decrypt(
            $ciphertext,
            ENCRYPTION_ALGO,
            $derivedKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($decrypted === false) {
            return false;
        }

        $payload = json_decode($decrypted, true);
        if (!$payload || !isset($payload['c']) || !isset($payload['i'])) {
            return false;
        }

        return [
            'code' => $payload['c'],
            'item' => $payload['i'],
            'user' => $payload['u'],
            'timestamp' => $payload['t'],
            'nonce' => $payload['n']
        ];
    } catch (Exception $e) {
        return false;
    }
}

function validateQrPayload($payload, $databaseRecord)
{
    return $payload['code'] === $databaseRecord['borrow_code'] &&
           $payload['item'] == $databaseRecord['itemId'] &&
           $payload['user'] == $databaseRecord['userId'];
}

function generateDecoyQrCode()
{
    $randomData = random_bytes(80);
    
    $encoded = rtrim(strtr(base64_encode($randomData), '+/', '-_'), '=');
    
    $midpoint = (int)(strlen($encoded) / 2);
    
    return substr($encoded, 0, $midpoint) . '.' . substr($encoded, $midpoint);
}
?>