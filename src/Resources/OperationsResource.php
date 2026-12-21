<?php

declare(strict_types=1);

namespace Imazeo\Resources;

use Imazeo\Types\BinaryResult;

final class OperationsResource extends ProjectResource
{
    public function get(string $id): array
    {
        return $this->json('GET', ['operations', $id]);
    }

    public function lookup(array $input): array
    {
        return $this->json('POST', ['operations', 'lookup'], $input);
    }

    public function result(string $id): BinaryResult|array
    {
        $result = $this->http->requestMedia('GET', $this->url(['operations', $id, 'result']));
        return $result instanceof BinaryResult ? $result : $result['data'];
    }
}
