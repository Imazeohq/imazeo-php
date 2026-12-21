<?php

declare(strict_types=1);

namespace Imazeo\Resources;

final class CreditsResource extends ProjectResource
{
    public function quote(array $input): array
    {
        return $this->json('POST', ['credits', 'quote'], $input);
    }
}
