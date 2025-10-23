<?php

declare(strict_types=1);

namespace App\Client;

use App\Data\AbstractOrder;
use App\Data\BuyerInterface;
use App\Exception\FulfillmentException;

class AmazonHttpClient
{
    const USA_URL = 'https://mws.amazonservices.com';
    const FULFILLMENT_URL = '/FulfillmentOutboundShipment/';
    const SERVICE_VERSION = '2010-10-01';

    protected string $accessKey;
    protected string $secretKey;
    protected string $merchantId;

    public function __construct(string $accessKey, string $secretKey, string $merchantId)
    {
        $this->accessKey = $accessKey;
        $this->secretKey = $secretKey;
        $this->merchantId = $merchantId;
    }

    public function createFulfillmentOrder(AbstractOrder $order, BuyerInterface $buyer): ?array
    {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $requestParams = [
            'Action' => 'CreateFulfillmentOrder',
            'AWSAccessKeyId' => $this->accessKey,
            'SellerId' => $this->merchantId,
            'SignatureMethod' => 'HmacSHA256',
            'SignatureVersion' => 2,
            'Timestamp' => $timestamp,
            'Version' => self::SERVICE_VERSION,
            'MerchantFulfillmentID' => $order->data['order_id'],
            'DisplayableOrderDateTime' => $timestamp,
            'DisplayableOrderComment' => 'Your order has been processed',
            'ShippingSpeedCategory' => 'Standard',
            'DestinationAddress' => $buyer['address'],
            'Items' => $this->parseOrderItems($order->data['products'])
        ];

        $headers = [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'User-Agent' => 'Custom-Amazon-MWS-Client/1.0',
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->signAndBuildURL('POST', $requestParams),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => '',
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $responseBody = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $responseArray = $this->processResult($responseBody);
        if ($httpCode >= 200 && $httpCode <= 299) {
            return $responseArray;
        }

        throw new FulfillmentException(
            "Error creating fulfillment order: "
            . $responseArray['Error']['Message']
        );
    }

    public function getFulfillmentOrder(string $fulfillmentOrderId): array {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $requestParams = [
            'Action' => 'GetFulfillmentOrder',
            'AWSAccessKeyId' => $this->accessKey,
            'SellerId' => $this->merchantId,
            'SignatureMethod' => 'HmacSHA256',
            'SignatureVersion' => '2',
            'Timestamp' => $timestamp,
            'Version' => '2010-10-01',
            'FulfillmentOrderId' => $fulfillmentOrderId,
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->signAndBuildURL('GET', $requestParams));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $responseBody = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $responseArray = $this->processResult($responseBody);
        if ($httpCode >= 200 && $httpCode <= 299) {
            return $responseArray;
        }

        throw new FulfillmentException(
            "Error get fulfillment order"
            . $responseArray['Error']['Message']
        );
    }

    /**
     * Sign and build signed URL for Amazon MWS requests
     *
     * @param array $parameters Query parameters
     * @return string Signed URL
     */
    protected function signAndBuildURL(string $method, array $parameters): string
    {
        $flatParameters = [];
        foreach ($parameters as $key => $value) {
            if (is_array($value)) {
                $this->flattenParameters($flatParameters, $key, $value);
            } else {
                $flatParameters[$key] = $value;
            }
        }

        ksort($flatParameters);
        $canonicalQueryString = '';
        foreach ($flatParameters as $parameter => $value) {
            $canonicalQueryString .= rawurlencode(strval($parameter)) . '=' . rawurlencode(strval($value)) . '&';
        }
        $canonicalQueryString = rtrim($canonicalQueryString, '&');

        $stringToSign = $method . "\n" . parse_url(self::USA_URL)['host'] . "\n/" . "\n" . rtrim($canonicalQueryString, '&');

        $signature = base64_encode(hash_hmac('sha256', $stringToSign, $this->secretKey, true));
        $encodedSignature = rawurlencode($signature);

        return self::USA_URL . self::FULFILLMENT_URL . self::SERVICE_VERSION
            . '/?' . rtrim($canonicalQueryString, '&')
            . "&Signature=$encodedSignature";
    }

    private function flattenParameters(&$flatParameters, string $prefix, array $values): void
    {
        foreach ($values as $key => $value) {
            $newKey = $prefix . '.' . $key;
            if (is_array($value)) {
                $this->flattenParameters($flatParameters, $newKey, $value);
            } else {
                $flatParameters[$newKey] = $value;
            }
        }
    }

    private function parseOrderItems(array $items): array {
        $parsedItems = [];
        foreach ($items as $key => $value) {
            $parsedItems['member'][$key + 1] = [
                'SellerSKU' => $value['sku'],
                'Quantity' => $value['ammount']
            ];
        }
        return $parsedItems;
    }

    private function processResult(string $responseBody) {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($responseBody);
        if ($xml !== false) {
            return json_decode(json_encode((array)$xml), true);
        } else {
            throw new FulfillmentException("Fail while parsing fulfillment order");
        }
    }
}