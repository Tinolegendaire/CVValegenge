<?php

declare(strict_types=1);

/**
 * Cross-platform RSA 2048-bit JWT key generator for ProfilATS.
 * Works on Windows / WampServer even when openssl.exe is not in PATH.
 *
 * Usage:
 *   php bin/generate-jwt-keys.php
 *   php bin/generate-jwt-keys.php --force
 */

$force = in_array('--force', $argv, true);
$jwtDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'jwt';
$privateKeyPath = $jwtDir . DIRECTORY_SEPARATOR . 'private.pem';
$publicKeyPath = $jwtDir . DIRECTORY_SEPARATOR . 'public.pem';

if (!extension_loaded('openssl')) {
    fwrite(STDERR, "[ERROR] The PHP openssl extension is required.\n");
    exit(1);
}

if (!$force && is_file($privateKeyPath) && is_file($publicKeyPath)) {
    fwrite(STDOUT, "[OK] JWT keys already exist in {$jwtDir}. Use --force to regenerate.\n");
    exit(0);
}

if (!is_dir($jwtDir) && !mkdir($jwtDir, 0700, true) && !is_dir($jwtDir)) {
    fwrite(STDERR, "[ERROR] Unable to create directory: {$jwtDir}\n");
    exit(1);
}

$config = [
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
];

$configCandidates = array_filter([
    getenv('OPENSSL_CONF') ?: null,
    dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
    'C:\\wamp64\\bin\\apache\\apache2.4.65\\conf\\openssl.cnf',
]);

if (PHP_OS_FAMILY === 'Windows') {
    $apacheConfigs = glob('C:\\wamp64\\bin\\apache\\apache*\\conf\\openssl.cnf') ?: [];
    $phpConfigs = glob('C:\\wamp64\\bin\\php\\php*\\extras\\ssl\\openssl.cnf') ?: [];
    $configCandidates = array_merge($configCandidates, $apacheConfigs, $phpConfigs);
}

foreach ($configCandidates as $candidate) {
    if (is_string($candidate) && is_file($candidate)) {
        $config['config'] = $candidate;
        break;
    }
}

$keyResource = openssl_pkey_new($config);
if ($keyResource === false) {
    $err = openssl_error_string() ?: 'Unknown OpenSSL error';
    fwrite(STDERR, "[ERROR] Failed to generate RSA private key: {$err}\n");
    fwrite(STDERR, "[HINT] Set OPENSSL_CONF to your openssl.cnf path and retry.\n");
    exit(1);
}

$passphrase = getenv('JWT_PASSPHRASE');
$privateKeyPem = '';
$exported = openssl_pkey_export(
    $keyResource,
    $privateKeyPem,
    ($passphrase !== false && $passphrase !== '') ? $passphrase : null,
    $config
);

if (!$exported) {
    $err = openssl_error_string() ?: 'Unknown OpenSSL error';
    fwrite(STDERR, "[ERROR] Failed to export private key: {$err}\n");
    exit(1);
}

$details = openssl_pkey_get_details($keyResource);
if ($details === false || !isset($details['key'])) {
    fwrite(STDERR, "[ERROR] Failed to derive public key.\n");
    exit(1);
}

file_put_contents($privateKeyPath, $privateKeyPem);
file_put_contents($publicKeyPath, $details['key']);
@chmod($privateKeyPath, 0600);
@chmod($publicKeyPath, 0644);

fwrite(STDOUT, "[OK] Generated JWT RS256 keypair in:\n");
fwrite(STDOUT, "  - {$privateKeyPath}\n");
fwrite(STDOUT, "  - {$publicKeyPath}\n");
