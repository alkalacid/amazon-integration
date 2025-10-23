<?php

declare(strict_types=1);

namespace App\Service;

use App\Client\AmazonHttpClient;
use App\Data\AbstractOrder;
use App\Data\BuyerInterface;
use Exception;

final class FulfillmentService implements ShippingServiceInterface
{
    private AmazonHttpClient $client;

    public function __construct(AmazonHttpClient $amazonHttpClient) {
        $this->client = $amazonHttpClient;
    }

    /**
     * @throws Exception
     */
    public function ship(AbstractOrder $order, BuyerInterface $buyer): string
    {
        $createdShipment = $this->client->createFulfillmentOrder(
            $order,
            $buyer
        );

        if (isset($createdShipment['CreateFulfillmentOrderResult']['FulfillmentOrderId'])) {
            $fulfillmentOrderId = $createdShipment['CreateFulfillmentOrderResult']['FulfillmentOrderId'];
        } else {
            throw new Exception("Fulfillment order id not detected");
        }

        $shipment = $this->client->getFulfillmentOrder($fulfillmentOrderId);

        if (isset($shipment['GetFulfillmentOrderResult']['FulfillmentOrder']['PackageTrackingDetails']['TrackingNumber'])) {
            return $shipment['GetFulfillmentOrderResult']['FulfillmentOrder']['PackageTrackingDetails']['TrackingNumber'];
        } else {
            throw new Exception("Tracking number not detected");
        }
    }
}