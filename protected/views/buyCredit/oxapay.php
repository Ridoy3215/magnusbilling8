<?php

require_once __DIR__ . '/cyberx_payment_bridge.php';

if (!isset($_GET['amount']) || !Yii::app()->session['username']) {
    exit('Missing required parameters.');
}

$amount = round((float) $_GET['amount'], 2);
$username = trim((string) Yii::app()->session['username']);

if ($amount <= 0 || $username === '') {
    exit('Invalid amount or session username.');
}

try {
    cyberxCreatePaymentInvoice('oxapay', $amount, $username);
} catch (RuntimeException $exception) {
    echo '<h3 style="color:red;">' . CHtml::encode($exception->getMessage()) . '</h3>';
}
