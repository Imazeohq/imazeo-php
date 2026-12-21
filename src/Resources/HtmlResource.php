<?php

declare(strict_types=1);

namespace Imazeo\Resources;

use Imazeo\Types\BinaryResult;
use Imazeo\Types\ProcessingOptions;
use Imazeo\Version;

final class HtmlResource extends ProjectResource
{
    /** Render HTML and optional CSS directly to image bytes. */
    public function capture(array $input, array $processing = []): BinaryResult
    {
        return $this->http->requestBinary(
            'POST',
            $this->url(['tools', 'html', 'capture']),
            json_encode($input, JSON_THROW_ON_ERROR),
            ['Content-Type' => 'application/json'] + ProcessingOptions::headers($processing),
            Version::PDF_TIMEOUT_MS,
        );
    }
}
