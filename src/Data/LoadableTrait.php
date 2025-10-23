<?php

namespace App\Data;

use Exception;
use JsonException;

trait LoadableTrait
{
    abstract protected function setData(array $data): void;

    /**
     * @throws JsonException
     * @throws Exception
     */
    public function loadFromFile(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new Exception("File '" . $filePath . "' not found");
        }
        $data = file_get_contents($filePath);
        $decodedData = json_decode($data, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            $this->setData($decodedData);
        } else {
            throw new JsonException("Json parsing error: '" . json_last_error_msg());
        }
    }
}