# Imazeo PHP SDK

[![Packagist version](https://img.shields.io/packagist/v/imazeo/sdk)](https://packagist.org/packages/imazeo/sdk)
[![Required PHP version](https://img.shields.io/packagist/php-v/imazeo/sdk)](https://packagist.org/packages/imazeo/sdk)
[![SDK verification](https://github.com/Imazeohq/imazeo-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Imazeohq/imazeo-php/actions/workflows/ci.yml)
[![MIT license](https://img.shields.io/packagist/l/imazeo/sdk)](LICENSE)

Use Imazeo from a PHP server to process images and PDFs, convert documents, capture websites, generate QR codes and barcodes, and manage saved files.

[SDK documentation](https://imazeo.com/docs/sdks/) · [Integration guide](GUIDE.md) · [API reference](https://imazeo.com/docs/api-reference/) · [Published versions](CHANGELOG.md)

## Install

Use PHP 8.2 or later in the 8.x series with cURL and JSON.

```sh
composer require imazeo/sdk
```

Create a [project API key](https://imazeo.com/docs/authentication/) and store it in the server environment as `IMAZEO_API_KEY`. Keep it out of browser code, source control and logs.

## Generate a QR code

Run this script from your Composer project. It writes a PNG to standard output, so you can redirect the bytes to a file.

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Imazeo\Imazeo;

$key = getenv('IMAZEO_API_KEY');
if ($key === false || trim($key) === '') {
    throw new RuntimeException('Set IMAZEO_API_KEY in the server environment.');
}

$client = new Imazeo(['apiKey' => $key]);
$qr = $client->qr->generate([
    'content' => 'https://imazeo.com/docs/',
    'format' => 'png',
    'size' => 384,
]);
fwrite(STDOUT, $qr->data);
```

The client sends `X-API-Key` to `https://api.imazeo.com` using API `v1`. It resolves the project on first use and caches the ID on that client. Pass `projectId` when you already know the project associated with the key.

## Choose a workflow

| Task | Where to start |
| --- | --- |
| Resize an upload, reuse a cached transform or generate codes | [Images and codes](GUIDE.md#images-and-codes) |
| Inspect a document, select pages or preview an edit | [PDF tools](GUIDE.md#pdf-tools) |
| Turn HTML, a website, a document or an image into a PDF | [Direct conversions](GUIDE.md#direct-conversions) |
| Render Office files or a website to images in the background | [Conversion jobs](GUIDE.md#conversion-jobs) |
| Estimate credits and recover interrupted work | [Quotes and recovery](GUIDE.md#quotes-and-recovery) |
| Download results and manage retained files | [Files and pagination](GUIDE.md#files-and-pagination) |

The guide and [examples](examples/) describe the code in the same checkout. For a Composer installation, check `composer show imazeo/sdk` and use the guide bundled with that version.

## Troubleshooting

Catch `Imazeo\Errors\ImazeoError` to inspect `status`, `errorCode` and `requestId`. Network failures can lack an HTTP status. Include the request ID when reporting an issue and omit keys, passwords, customer files and private URLs. See [API errors](https://imazeo.com/docs/errors/).

## License

[MIT](LICENSE)
