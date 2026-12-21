# Imazeo PHP integration guide

[Install and authenticate](README.md#install) · [Endpoint reference](https://imazeo.com/docs/api-reference/) · [API contract](openapi/README.md)

Use the guide from the same package or Git tag as your application. The examples below use the `$client` from the [quick start](README.md#generate-a-qr-code).

## Run the examples

From a checkout with Composer dependencies available, set `IMAZEO_API_KEY`. Optionally set `IMAZEO_PROJECT_ID`. Each command sends real processing requests that can consume credits. Run in a directory where the output names are available.

| Command | Inputs and results |
| --- | --- |
| [`php examples/qr.php`](examples/qr.php) | Save a QR code for the Imazeo documentation as `docs.png`. |
| [`php examples/upload_transform.php field-notebook.png`](examples/upload_transform.php) | Use the [sample image](https://imazeo.com/examples/assets/field-notebook.png) or a PNG or JPEG of your own. The original stays in the project. The converted copy is written to `cover.webp`. |
| [`php examples/pdf_pages.php delivery-note.pdf`](examples/pdf_pages.php) | Use the [two-page delivery note](https://imazeo.com/examples/assets/delivery-note.pdf) or your own PDF. Save `numbered.pdf` and, when available, `preview.png`. |
| [`php examples/html_report.php`](examples/html_report.php) | Render a table and its CSS to `inventory.pdf`. |

For uploads, pass raw bytes, a readable stream positioned at the start, or an array with `data` and optional `filename` and `contentType`. A string is treated as file contents. The SDK buffers uploads and responses in memory.

## Images and codes

| Task | Method and behavior |
| --- | --- |
| Manage originals | `images->upload` returns an array. Use its `_id` with `get`, `download` or `delete` on the same resource. Pass `q` to `images->list` for a filename prefix. |
| Transform | `transforms->create` accepts either `imageId` or a public `url`. Place width, format and quality under `transform`. Choose `mode` of `EPHEMERAL` for bytes without a saved transformation. |
| Reuse a cached result | Pass `['ifNoneMatch' => $etag]` to `transforms->download`. On HTTP 304, `notModified` is true and `data` is empty. Reuse the cached bytes. |
| Generate codes | `qr->generate` accepts `content`. `barcodes->generate` requires `type` and `content`. Both support PNG and SVG. Barcode types include `code128`, `code39`, `ean13`, `ean8`, `upca` and `itf14`. |
| Create a dynamic QR code | Check `dynamicCodes->capabilities()`. Call `create` with a name and destination, then a UUIDv4 idempotency key. Encode the returned `redirectUrl` with `qr->generate`. |
| Edit and measure | Pass the code ID, an array containing the current `expectedRevision` and changes, and a fresh UUIDv4 to `dynamicCodes->update`. Saved `qrOptions.content` must encode the redirect URL. Keep `analytics` and `exportAnalytics` results private. |

## PDF tools

Call methods on `$client->pdf` with the document first and options second, except where indicated. Page and source numbers start at one.

| Task | Methods | Inputs and results |
| --- | --- | --- |
| Inspect | `info`, `metadataSource`, `formFieldsSource` | Read page details, current metadata and form controls. Inspect `editable`, `reason` and the available choice values before editing. |
| Render or extract pages | `render`, `extract` | Select `pages` or use `rangeStart` with `rangeEnd`. Rendering defaults to page one and also accepts `all`. Extraction returns PDF bytes. |
| Rearrange | `merge`, `thumbnails`, `organize` | Supply documents in order to merge or organize. Each `layout` entry has a `page`, `rotation` of 0, 90, 180 or 270 and optional `source`, defaulting to 1. A thumbnail can be null. |
| Split | `split` | Use `splitMode` of `pages` or `ranges`. For the latter, pass `ranges` such as `1-3,5`. Each entry in `parts` contains `start`, `end` and a base64 `pdf`. |
| Extract content | `text`, `images` | Optionally select `ranges`. Read UTF-8 text from `->data`. Each entry in `images` has a page number, dimensions and base64 `png`. |
| Edit properties | `metadata` | Set `title`, `author`, `subject` or `keywords`. Omit a property to retain it or send an empty string to clear it. |
| Fill forms | `formFields` | Pass `values` as a list of `name` and `value` pairs. Use strings, booleans or lists of export values according to the field. Use null to clear a single dropdown or list choice. |
| Optimize | `compress`, `flatten`, `repair` | Compression `level` accepts `lossless`, `balanced` or `strong`. Flatten `target` accepts `forms`, `annotations` or `both`. |
| Recognize text or archive | `ocr`, `pdfa` | OCR accepts `language` of `eng`, `spa` or `fra`, `recognitionQuality` of `standard` or `high` and optional `ranges`. Choose PDF/A `part` 1, 2 or 3. |
| Mark pages | `watermark`, `pageNumbers` | Choose `type` of `text` with `text`, or `image` with an `image` upload. Opacity is a percentage from 1 to 100. Page numbering accepts `numberFormat` of `number`, `page` or `page-of-total`. |
| Change dimensions | `cropSource`, `crop`, `resize` | Send `cropBox` with four edges. Resize with `pageSize` of `A4` or `Letter` and optional `orientation`, or `custom` with `widthMm` and `heightMm`. Choose `fit`, `fill` or `stretch` for `scaling`. |
| Redact | `redactSource`, `redact` | Inspect a page PNG, then send `boxes` with a `page` and four edges per box. Review the exported PDF. |
| Manage passwords | `protect`, `unlock` | Pass the password as the second argument and options third. Restricted PDFs require the owner password to unlock. |

For crop and redaction, inspect the desired `page` first. Measure `left`, `top`, `right` and `bottom` as integer thousandths of the displayed page from the upper left. Cropping changes the visible area. Use redaction to remove sensitive content.

### Read rendered pages and previews

A single rendered page is an `Imazeo\Types\BinaryResult`. For multiple pages, iterate over `$result['pages']` and decode each `$page['data']` using `base64_decode` with strict mode.

Set `preview` to true for metadata or form edits, OCR, PDF/A, flattening, repair, watermarks, page numbers, crop, resize, redaction and direct PDF conversions. The response array includes the complete base64 `pdf`, `pageCount`, `requestId` and nullable base64 PNG `firstPage`. When present, `previewPageNumber` identifies the page shown. The [page numbering example](examples/pdf_pages.php) saves both files from one operation. Without preview, read PDF bytes from `->data`.

## Direct conversions

| Method | Input |
| --- | --- |
| `$client->pdf->fromHtml` | Supply `html` and optional `css`. |
| `$client->pdf->fromWebsite` | Supply a public `url`. Optional controls include `device`, `colorScheme` and `javascriptEnabled`. |
| `$client->pdf->fromImage` | Supply `imageId` or `url`. Use `transform` for image edits. Omit format, quality and storage mode. |
| `$client->pdf->fromOffice` | Pass `docx`, `xlsx` or `pptx`, then the document and options. Keep rendering options under `source` and output settings under `pdf`. |
| `$client->html->capture` | Supply `html` and optional `css` for image bytes. Choose a capture mode and image format. |

PDF settings include `paperSize`, `orientation`, margins in millimeters, `password` and `preview`. For HTML, website and image inputs, put these alongside the input fields. HTML and website PDF requests also support `cssMedia`, `printBackground` and a nested `capture` selection.

For example, render a spreadsheet with grid lines hidden on the source sheet and landscape pages in the output. Here `$workbook` holds XLSX bytes.

```php
$report = $client->pdf->fromOffice('xlsx', $workbook, [
    'source' => ['showGridLines' => false],
    'pdf' => ['paperSize' => 'A4', 'orientation' => 'landscape'],
]);
```

## Quotes and recovery

Use [QuoteKinds](src/Types/QuoteKinds.php) to request a quote. Set `units` to one except for `pdf.render`, where it equals the number of selected pages. For URL inputs to `image.transform` or `image.to-pdf`, set `remote` to true. Check the returned `credits` and `expiresAt` before submitting.

```php
$quote = $client->credits->quote([
    'kind' => \Imazeo\Types\QuoteKinds::WEBSITE_CAPTURE,
    'units' => 1,
]);
```

For priced media operations, supply `quoteId` and `idempotencyKey` in processing options. These become `X-Quote-ID` and `Idempotency-Key`. For uploaded PDFs and Office PDF conversions, include them in the options array alongside tool settings. For JSON inputs such as QR, HTML or image requests, use the separate second argument.

Persist a UUIDv4 before submission and reuse it only for identical input. The client does not automatically retry mutations. If `replayEnabled` is true, pass the original `kind` and `key` to `operations->lookup` after an interruption. Check `operations->get` for state and expiry. `operations->result` returns file bytes in a `BinaryResult` or the unwrapped JSON data.

## Conversion jobs

Check `conversions->capabilities()` for availability and limits. To create an image job, call `docx`, `xlsx`, `pptx` or `website` with an input, a UUIDv4 and a matching quote ID. The respective quote kinds are `DOCX_RENDER`, `XLSX_RENDER`, `PPTX_RENDER` and `WEBSITE_CAPTURE`.

The following uses the website quote above and a UUIDv4 your application has persisted as `$jobKey`.

```php
$job = $client->conversions->website(
    'https://imazeo.com/',
    $jobKey,
    $quote['id'],
    ['mode' => 'viewport', 'width' => 1440, 'height' => 900, 'format' => 'png'],
);
```

Recover interrupted submissions with `lookup($jobKey)`. Poll `get($job['id'])` with bounded backoff until `completed`, `failed` or `cancelled`. Use `cancel` to request cancellation. For completed jobs, call `download` for bytes or `save` to retain an artifact before expiry.

## Files and pagination

- Image, transform, dynamic code, output and artifact lists return a `Page` with `items`, `page`, `limit`, `total`, `pages` and `requestId`. Request each page explicitly. `conversions->list` returns a job array.
- Use `outputs->summary('generated')` and `outputs->list(['scope' => 'generated'])` to filter generated files.
- To retain a result, pass the bytes and an array containing `kind`, `displayName` and `contentType` to `artifacts->save`. Use [ArtifactKinds](src/Types/ArtifactKinds.php). Save each split PDF separately as `PDF_SPLIT`, each extracted PNG as `PDF_IMAGES` and extracted text as `PDF_TEXT` with `text/plain`.
- For `PDF_PROTECT` and password-protected generated PDFs, pass `password` as a separate field in the array. Keep secrets and file contents out of `requestSnapshot`.
- Inspect `contentType`, `requestId` and `headers` on binary results. For failures, see [troubleshooting](README.md#troubleshooting).
