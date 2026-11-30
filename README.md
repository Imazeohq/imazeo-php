# imazeo/sdk

Official server-side PHP SDK for Imazeo API v1. Transform images, work
with PDFs, render Office documents and public websites, generate QR codes and
barcodes, and manage saved outputs within an Imazeo project.

**Requires PHP 8.2+ with cURL and JSON.** [Packagist](https://packagist.org/packages/imazeo/sdk) · [API documentation](https://imazeo.com/docs/)

## Install

```bash
composer require imazeo/sdk
```

Create a project API key in the [Imazeo customer portal](https://app.imazeo.com/)
and set `IMAZEO_API_KEY` in your server environment. The SDK connects to
`https://api.imazeo.com` and discovers the project for the key by default.

## Quick start

```php
<?php

require 'vendor/autoload.php';

use Imazeo\Imazeo;

$client = new Imazeo([
    'apiKey' => getenv('IMAZEO_API_KEY'),
    // 'projectId' => '…', // optional; otherwise resolved via /v1/api-key/context
]);

$qr = $client->qr->generate([
    'content' => 'https://imazeo.com',
    'format' => 'png',
    'size' => 256,
]);
file_put_contents('qr.png', $qr->data);
```

## API keys

Keep the project key in server-side configuration. The SDK sends it in
`X-API-Key` and refuses redirects by default to keep it on the configured origin.

## Resources

Available tools and limits depend on your project plan.

| Resource                | Methods                                                                                               |
| ----------------------- | ----------------------------------------------------------------------------------------------------- |
| `$client->context`      | `get()` → project/key environment                                                                     |
| `$client->images`       | `upload`, `list` (`page`/`limit`/`q`), `get`, `delete`, `download`                                    |
| `$client->transforms`   | `create`, `list`, `get`, `download` (`ifNoneMatch` → `notModified`), `delete`                         |
| `$client->qr`           | `generate`                                                                                            |
| `$client->barcodes`     | `generate`                                                                                            |
| `$client->pdf`          | `info`, `render`, `merge`, `extract`                                                                  |
| `$client->credits`      | Quote processing credits for an operation and measurable units                                        |
| `$client->operations`   | Get status, look up by kind/key, and recover a temporary result                                       |
| `$client->conversions`  | DOCX, XLSX, PPTX and website jobs: capabilities, submit, list, lookup, get, cancel, download and save |
| `$client->dynamicCodes` | Capabilities, create, list, get, edit, scan analytics and CSV export                                  |
| `$client->artifacts`    | Save preview bytes, list, get, download and delete private artifacts                                  |
| `$client->outputs`      | List project outputs and retrieve counts by type                                                      |

### Upload + transform

```php
$image = $client->images->upload($bytes, [
    'filename' => 'photo.jpg',
    'contentType' => 'image/jpeg',
]);

$out = $client->transforms->create([
    'imageId' => $image['_id'],
    'mode' => 'EPHEMERAL',
    'transform' => ['width' => 1200, 'format' => 'webp', 'quality' => 85],
]);
// $out->data → binary string
```

### Remote URL transform

```php
$out = $client->transforms->create([
    'url' => 'https://imazeo.com/examples/assets/field-notebook.png',
    'transform' => ['width' => 640, 'format' => 'jpeg'],
]);
```

### PDF

```php
$info = $client->pdf->info($pdfBytes);
$page = $client->pdf->render($pdfBytes, ['pages' => '1', 'format' => 'png']);
$merged = $client->pdf->merge([$pdfA, $pdfB]);
$extracted = $client->pdf->extract($pdfBytes, ['pages' => '1,2']);
```

## Errors

```php
use Imazeo\Errors\ImazeoError;
use Imazeo\Errors\RateLimitError;

try {
    $client->images->get($id);
} catch (RateLimitError $error) {
    error_log($error->errorCode . ' ' . $error->requestId);
} catch (ImazeoError $error) {
    error_log($error->status . ' ' . $error->errorCode . ' ' . $error->getMessage());
}
```

## Configuration

| Option        | Default                  | Notes                                  |
| ------------- | ------------------------ | -------------------------------------- |
| `apiKey`      | required                 | Secret key                             |
| `projectId`   | from context             | Path project                           |
| `baseUrl`     | `https://api.imazeo.com` | Origin only; `/v1` stripped if present |
| `apiVersion`  | `v1`                     | Allowlisted                            |
| `timeoutMs`   | `60000`                  | PDF uses 120s; QR/barcode/context 30s  |
| `appName`     | —                        | Appended to User-Agent                 |
| `httpHandler` | curl                     | Tests / custom transport               |

## API version

- **API** path version: `v1` (configured via `apiVersion`)

`Imazeo::apiCompatibility()` reports supported API versions.

## Integration guide

See the [integration guide](https://github.com/Imazeohq/imazeo-php/blob/main/GUIDE.md) for image processing, multi-page PDF
responses, conversion jobs, dynamic QR, pagination and output retention.

## Development

```bash
composer install
composer test
```

## Barcode and PDF notes

Barcode generation requires `type` and string `content`. Optional `format` is
`png` or `svg` (default `png`); `includeText` defaults to `true`.
PDF merge uploads files in order as repeated multipart `file` parts.
Omit optional fields to use API defaults. Integer fields such as barcode scale
and image hue must be integers.

```php
$client->barcodes->generate(['type' => 'code128', 'content' => 'IMAZEO-2026', 'format' => 'svg', 'includeText' => false]);
```

## License

MIT
