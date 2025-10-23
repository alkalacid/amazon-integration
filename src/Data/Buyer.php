<?php

namespace App\Data;

use JsonException;

class Buyer implements BuyerInterface
{
    use LoadableTrait;

    const FILE_PATH_PREFIX = ROOT_DIR . '/mock/buyer';
    private array $data;

    /**
     * @throws JsonException
     */
    public function __construct(string $id) {
        $this->loadFromFile(self::FILE_PATH_PREFIX . '.' . $id . '.json');
        $this->setAddress();
    }

    public function offsetExists($offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet($offset): string|array|null
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet($offset, $value): void
    {
        $this->data[$offset] = $value;
    }

    public function offsetUnset($offset): void
    {
        unset($this->data[$offset]);
    }

    protected function setData(array $data): void
    {
        $this->data = $data;
    }

    private function setAddress(): void
    {
        $lines = preg_split('/\r?\n/', trim($this->data['address']));
        list($postalCode, $countryCode) = explode(' ', $lines[4], 2);

        $this->data['address'] = [
            'Name' => $lines[0],
            'Line1' => $lines[1],
            'City' => $lines[2],
            'StateOrProvinceCode' => $lines[3],
            'PostalCode' => $postalCode,
            'CountryCode' => $countryCode
        ];
    }
}