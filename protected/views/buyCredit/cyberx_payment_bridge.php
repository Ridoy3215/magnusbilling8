<?php

function cyberxPaymentBridgeSecret()
{
    $environmentFile = '/var/www/apps/cyberx-api/.env';

    if (!is_readable($environmentFile)) {
        return '';
    }

    $lines = file($environmentFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return '';
    }

    foreach ($lines as $line) {
        if (preg_match('/^MAGNUS_(?:PORTAL|INTERNAL)_BRIDGE_SECRET=(.*)$/', $line, $matches)) {
            return trim($matches[1], " \t\n\r\0\x0B\"'");
        }
    }

    return '';
}

function cyberxCreatePaymentInvoice($gateway, $amount, $username)
{
    $bridgeSecret = cyberxPaymentBridgeSecret();
    if ($bridgeSecret === '') {
        throw new RuntimeException('The CyberX payment bridge is not configured.');
    }

    $returnUrl = 'https://cyberxcalls.com/mbilling/';
    $payload = [
        'amount' => $amount,
        'username' => $username,
        'currency' => 'EUR',
        'returnUrl' => $returnUrl,
    ];

    if ($gateway === 'oxapay') {
        $payload['cancelUrl'] = $returnUrl;
    }

    $request = curl_init('https://cyberxcalls.com/portal-api/internal/magnus/' . $gateway . '/invoice');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'x-magnus-bridge-secret: ' . $bridgeSecret,
        ],
    ]);

    $response = curl_exec($request);
    $statusCode = (int) curl_getinfo($request, CURLINFO_HTTP_CODE);
    curl_close($request);

    if ($response === false || $statusCode < 200 || $statusCode >= 300) {
        throw new RuntimeException('Unable to create the payment invoice. Please try again later.');
    }

    $result = json_decode($response, true);
    if (empty($result['paymentLink'])) {
        throw new RuntimeException('Unable to create the payment invoice. Please try again later.');
    }

    header('Location: ' . $result['paymentLink']);
    exit;
}
