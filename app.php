<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\Client\AmazonHttpClient;
use App\Data\Buyer;
use App\Data\Order;
use App\Service\FulfillmentService;

const ROOT_DIR = __DIR__;

$arguments = $_SERVER['argv'];
$accessKey = $arguments[1] ?? 'accessKey';
$secretKey = $arguments[2] ?? 'secretKey';
$merchantId = $arguments[3] ?? 'merchantId';

$client = new AmazonHttpClient($accessKey, $secretKey, $merchantId);
$service = new FulfillmentService($client);

try {
    $order = new Order('16400');
    $buyer = new Buyer('29664');
    echo $service->ship($order, $buyer);
} catch (Exception $exception) {
    echo $exception->getMessage();
}

