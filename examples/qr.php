<?php

declare(strict_types=1);

namespace Imazeo\Examples;

use Imazeo\Imazeo;

require_once __DIR__ . '/cli.php';

return runExample(__FILE__, ['docs.png'], static function (Imazeo $client): array {
    $qr = $client->qr->generate([
        'content' => 'https://imazeo.com/docs/',
        'format' => 'png',
        'size' => 384,
    ]);
    return ['docs.png' => $qr->data];
});
