<?php

declare(strict_types=1);

namespace Imazeo\Examples;

use Imazeo\Imazeo;

require_once __DIR__ . '/cli.php';

return runExample(__FILE__, ['numbered.pdf', 'preview.png'], static function (Imazeo $client, ?string $path): array {
    $preview = $client->pdf->pageNumbers(readInput($path), [
        'numberFormat' => 'page-of-total',
        'position' => 'bottom-center',
        'preview' => true,
    ]);

    $files = ['numbered.pdf' => base64_decode($preview['pdf'], true)];
    if ($preview['firstPage'] !== null) {
        $files['preview.png'] = base64_decode($preview['firstPage'], true);
    }
    if (in_array(false, $files, true)) {
        throw new \RuntimeException('Invalid base64 in the PDF preview response.');
    }
    return $files;
});
