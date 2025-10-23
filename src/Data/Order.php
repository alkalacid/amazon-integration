<?php

namespace App\Data;

use Exception;

class Order extends AbstractOrder
{
    use LoadableTrait;

    const FILE_PATH_PREFIX = ROOT_DIR . '/mock/order';

    public function __construct(string $id) {
        parent::__construct($id);
        $this->load();
    }

    /**
     * @throws Exception
     */
    protected function loadOrderData(int $id): array
    {
        $this->loadFromFile(self::FILE_PATH_PREFIX . '.' . $id . '.json');
        return $this->data;
    }

    protected function setData(array $data): void
    {
        $this->data = $data;
    }
}