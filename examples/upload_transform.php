<?php

declare(strict_types=1);

namespace Imazeo\Examples;

use Imazeo\Imazeo;

require_once __DIR__ . '/cli.php';

return runExample(__FILE__, ['cover.webp'], static function (Imazeo $client, ?string $path): array {
    $bytes = readInput($path);
    $type = getimagesizefromstring($bytes)['mime'] ?? null;
    if (!in_array($type, ['image/png', 'image/jpeg'], true)) {
        throw new \InvalidArgumentException('Choose a PNG or JPEG image.');
    }
    $image = $client->images->upload($bytes, ['filename' => basename($path), 'contentType' => $type]);
    $cover = $client->transforms->create([
        'imageId' => $image['_id'],
        'mode' => 'EPHEMERAL',
        'transform' => ['width' => 800, 'format' => 'webp', 'quality' => 80],
    ]);
    return ['cover.webp' => $cover->data];
});
