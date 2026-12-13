<?php
// Central AES-256-CBC encryption helper for sensitive passenger & user data
if (!defined('APP_ENCRYPTION_KEY')) {
    define('APP_ENCRYPTION_KEY', 'SkyWings_Secret_32Char_Key_2026!');
}

function encryptData(?string $plainText): ?string {
    if ($plainText === null || $plainText === '') {
        return $plainText;
    }
    $cipher    = 'AES-256-CBC';
    $ivLen     = openssl_cipher_iv_length($cipher);
    $iv        = random_bytes($ivLen);
    $encrypted = openssl_encrypt($plainText, $cipher, APP_ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);

    return base64_encode($iv . $encrypted);
}

function decryptData(?string $cipherText): ?string {
    if ($cipherText === null || $cipherText === '') {
        return $cipherText;
    }
    $raw    = base64_decode($cipherText, true);
    $cipher = 'AES-256-CBC';
    $ivLen  = openssl_cipher_iv_length($cipher);

    // Fallback: safely return plain text for older rows created before encryption was enabled
    if ($raw === false || strlen($raw) <= $ivLen) {
        return $cipherText;
    }

    $iv        = substr($raw, 0, $ivLen);
    $encrypted = substr($raw, $ivLen);
    $decrypted = openssl_decrypt($encrypted, $cipher, APP_ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);

    return $decrypted !== false ? $decrypted : $cipherText;
}