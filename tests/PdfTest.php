<?php

declare(strict_types=1);

namespace Imazeo\Tests;

use Imazeo\Errors\NetworkError;
use Imazeo\Errors\ValidationError;
use Imazeo\Http\HttpHandlerInterface;
use Imazeo\Imazeo;
use Imazeo\Types\ArtifactKinds;
use PHPUnit\Framework\TestCase;

final class PdfTest extends TestCase
{
    private Imazeo $client;
    private array $requests = [];
    private array $response = [
        'status' => 200,
        'headers' => ['content-type' => 'application/pdf', 'x-request-id' => 'trace'],
        'body' => "%PDF\0bytes",
    ];

    protected function setUp(): void
    {
        $http = $this->createStub(HttpHandlerInterface::class);
        $http->method('send')->willReturnCallback(function (array $request): array {
            $this->requests[] = $request;
            return $this->response;
        });
        $this->client = new Imazeo(['apiKey' => 'test-key', 'projectId' => 'project', 'httpHandler' => $http]);
    }

    private function respond(array $data): void
    {
        $this->response['headers']['content-type'] = 'Application/JSON; charset=utf-8';
        $this->response['body'] = json_encode(['success' => true, 'data' => $data], JSON_THROW_ON_ERROR);
    }

    public function testMetadataAndFormChangesNeverEnterQuery(): void
    {
        $this->client->pdf->metadata('pdf', ['title' => '', 'author' => 'Ada', 'preview' => false]);
        $this->client->pdf->formFields('pdf', ['values' => [
            ['name' => 'active', 'value' => false],
            ['name' => 'country', 'value' => null],
            ['name' => 'topics', 'value' => ['A', 'B']],
        ]]);
        [$metadata, $form] = $this->requests;
        self::assertStringEndsWith('/metadata?preview=false', $metadata['url']);
        self::assertStringContainsString("name=\"title\"\r\n\r\n\r\n", $metadata['body']);
        self::assertStringContainsString("name=\"author\"\r\n\r\nAda", $metadata['body']);
        self::assertStringNotContainsString('name="keywords"', $metadata['body']);
        self::assertStringEndsWith('/form-fields', $form['url']);
        self::assertStringContainsString('[{"name":"active","value":false},{"name":"country","value":null},{"name":"topics","value":["A","B"]}]', $form['body']);
    }

    public function testPageOrderAndCoordinates(): void
    {
        $result = $this->client->pdf->organize(['first-file', 'second-file'], ['layout' => [
            ['page' => 3, 'rotation' => 0],
            ['page' => 1, 'rotation' => 90, 'source' => 2],
        ]]);
        self::assertSame("%PDF\0bytes", $result->data);
        self::assertStringEndsWith('?layout=3%3A0%2C2%2F1%3A90', $this->requests[0]['url']);
        $body = $this->requests[0]['body'];
        self::assertSame(2, substr_count($body, 'name="file"'));
        self::assertLessThan(strpos($body, 'second-file'), strpos($body, 'first-file'));
        $box = ['right' => 950, 'bottom' => 1000, 'left' => 0, 'top' => 25];
        $this->client->pdf->crop('pdf', ['cropBox' => $box]);
        self::assertStringEndsWith('?cropBox=0%2C25%2C950%2C1000', $this->requests[1]['url']);
        $this->client->pdf->redact('pdf', ['boxes' => [['page' => 1] + $box]]);
        self::assertStringContainsString('[{"page":1,"right":950,"bottom":1000,"left":0,"top":25}]', $this->requests[2]['body']);
    }

    public function testWatermarkVariants(): void
    {
        $this->client->pdf->watermark('pdf', ['type' => 'text', 'text' => 'Private', 'rotation' => 0]);
        $this->client->pdf->watermark('pdf', ['type' => 'image', 'image' => ['data' => 'logo', 'filename' => 'mark.png', 'contentType' => 'image/png']]);
        self::assertStringEndsWith('?type=text&rotation=0', $this->requests[0]['url']);
        self::assertStringContainsString("name=\"text\"\r\n\r\nPrivate", $this->requests[0]['body']);
        self::assertStringEndsWith('?type=image', $this->requests[1]['url']);
        self::assertStringContainsString('name="image"; filename="mark.png"', $this->requests[1]['body']);
    }

    public function testPreviewFormatsAndNullableThumbnail(): void
    {
        $preview = ['pdf' => base64_encode('%PDF'), 'pageCount' => 3, 'firstPage' => null, 'previewPageNumber' => 2];
        $this->respond($preview);
        $result = $this->client->pdf->pageNumbers('pdf', ['ranges' => '2-3', 'preview' => true]);
        self::assertSame($preview + ['requestId' => 'trace'], $result);
        self::assertStringEndsWith('/page-numbers?ranges=2-3&preview=true', $this->requests[0]['url']);
        $this->client->pdf->fromOffice('xlsx', 'sheet', [
            'pdf' => ['paperSize' => 'Letter', 'password' => 'private', 'preview' => true],
            'source' => ['showGridLines' => false, 'paperSize' => 'A4', 'scale' => 1.5],
        ]);
        self::assertStringEndsWith('/xlsx-to-pdf?showGridLines=false&paperSize=A4&scale=1.5', $this->requests[1]['url']);
        self::assertStringContainsString('{"paperSize":"Letter","password":"private","preview":true}', $this->requests[1]['body']);
        $input = ['html' => '<p>Stock</p>', 'printBackground' => false, 'capture' => ['mode' => 'viewport'], 'preview' => true];
        $this->client->pdf->fromHtml($input, ['quoteId' => 'quote']);
        self::assertSame($input, json_decode($this->requests[2]['body'], true));
        self::assertSame('quote', $this->requests[2]['headers']['X-Quote-ID']);
        self::assertSame(120000, $this->requests[2]['timeoutMs']);
    }

    public function testProtectedArtifactHasOneFileAndSeparatePassword(): void
    {
        $this->client->pdf->protect('pdf', 'private');
        self::assertStringEndsWith('/protect', $this->requests[0]['url']);
        $this->respond(['id' => 'artifact']);
        $this->client->artifacts->save('pdf', [
            'kind' => ArtifactKinds::PDF_PROTECT, 'contentType' => 'application/pdf', 'displayName' => 'Report',
            'password' => 'private', 'requestSnapshot' => ['pageCount' => 1],
        ]);
        $request = $this->requests[1];
        self::assertSame('3', $request['headers']['X-Upload-Length']);
        self::assertSame(1, substr_count($request['body'], 'name="file"'));
        self::assertSame(1, substr_count($request['body'], 'private'));
        self::assertStringContainsString("name=\"password\"\r\n\r\nprivate", $request['body']);
        self::assertStringNotContainsString('private', $request['url']);
    }

    public function testInvalidInputsFailBeforeSending(): void
    {
        $pdf = $this->client->pdf;
        $cases = [
            fn () => $pdf->fromImage(['imageId' => 'record', 'url' => 'https://imazeo.com/']),
            fn () => $pdf->fromOffice('xlsx', 'file', ['source' => ['password' => 'private']]),
            fn () => $this->client->conversions->website('https://imazeo.com/', 'key', 'quote', ['password' => 'private']),
            fn () => $this->client->conversions->docx('doc', 'key', 'quote', ['page' => ['private']]),
            fn () => $this->client->artifacts->save('png', ['kind' => 'qr', 'contentType' => 'image/png', 'displayName' => 'QR', 'password' => 'private']),
            fn () => $pdf->resize('pdf', ['pageSize' => 'custom', 'widthMm' => 50]),
            fn () => $pdf->split('pdf', ['splitMode' => 'ranges']),
            fn () => $pdf->organize(['pdf'], ['layout' => [['source' => 2, 'page' => 1, 'rotation' => 0]]]),
            fn () => $pdf->watermark('pdf', ['type' => 'text', 'image' => 'bad']),
            fn () => $pdf->repair('pdf', ['quoteId' => "quote\r\nInjected: value"]),
            fn () => $pdf->repair(['data' => 'pdf', 'contentType' => "application/pdf\r\nInjected: value"]),
            fn () => $this->client->artifacts->save('pdf', ['kind' => 'pdf_protect', 'displayName' => 'PDF', 'contentType' => 'application/pdf']),
            fn () => $this->client->artifacts->save('pdf', ['kind' => 'pdf_html', 'displayName' => 'PDF', 'contentType' => 'application/pdf', 'requestSnapshot' => ['pdf' => ['password' => 'private']]]),
        ];
        foreach ($cases as $i => $case) {
            try {
                $case();
                self::fail("Accepted invalid input $i");
            } catch (\InvalidArgumentException $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
        self::assertSame([], $this->requests);
    }

    public function testExamplesWithOfflineResponses(): void
    {
        $examples = __DIR__ . '/../examples/';
        $run = require $examples . 'qr.php';
        $this->response['body'] = 'qr-image';
        self::assertSame(['docs.png' => 'qr-image'], $run($this->client));
        $run = require $examples . 'html_report.php';
        $this->response['body'] = 'report';
        self::assertSame(['inventory.pdf' => 'report'], $run($this->client));
        self::assertStringContainsString('Print stock', json_decode($this->requests[1]['body'], true)['html']);

        $run = require $examples . 'pdf_pages.php';
        $this->respond(['pdf' => base64_encode('numbered'), 'firstPage' => base64_encode('preview'), 'pageCount' => 2]);
        self::assertSame(['numbered.pdf' => 'numbered', 'preview.png' => 'preview'], $run($this->client, __FILE__));
        $this->respond(['pdf' => base64_encode('numbered'), 'firstPage' => null, 'pageCount' => 2]);
        self::assertSame(['numbered.pdf' => 'numbered'], $run($this->client, __FILE__));

        $run = require $examples . 'upload_transform.php';
        $http = $this->createMock(HttpHandlerInterface::class);
        $http->expects(self::exactly(2))->method('send')->willReturn(
            ['status' => 200, 'headers' => ['content-type' => 'application/json'], 'body' => '{"success":true,"data":{"_id":"image"}}'],
            ['status' => 200, 'headers' => ['content-type' => 'image/webp'], 'body' => 'webp'],
        );
        $client = new Imazeo(['apiKey' => 'test-key', 'projectId' => 'project', 'httpHandler' => $http]);
        $file = tempnam(sys_get_temp_dir(), 'imazeo-image-');
        try {
            file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
            self::assertSame(['cover.webp' => 'webp'], $run($client, $file));
        } finally {
            unlink($file);
        }
    }

    public function testDocumentationSnippetsParse(): void
    {
        foreach (['README.md', 'GUIDE.md'] as $document) {
            preg_match_all('/```php\R(.*?)```/s', file_get_contents(__DIR__ . '/../' . $document), $matches);
            self::assertNotEmpty($matches[1]);
            foreach ($matches[1] as $code) {
                self::assertNotEmpty(token_get_all(str_starts_with($code, '<?php') ? $code : "<?php\n" . $code, TOKEN_PARSE));
            }
        }
    }

    public function testResultRecoveryHandlesJsonAndFileBytes(): void
    {
        $this->respond(['parts' => [['pdf' => base64_encode('part')]]]);
        self::assertSame(base64_encode('part'), $this->client->operations->result('split')['parts'][0]['pdf']);
        $this->response['headers']['content-type'] = 'text/plain; charset=utf-8';
        $this->response['body'] = 'Report';
        self::assertSame('Report', $this->client->operations->result('text')->data);
    }

    public function testIdentifiersStayWithinOnePathSegment(): void
    {
        $this->respond(['id' => 'record']);
        $this->client->operations->get('a/b');
        self::assertStringEndsWith('/operations/a%2Fb', $this->requests[0]['url']);
        $this->expectException(\InvalidArgumentException::class);
        $this->client->operations->get('..');
    }

    public function testInvalidPreview(): void
    {
        $this->respond(['pageCount' => 1]);
        $this->expectException(NetworkError::class);
        $this->client->pdf->repair('pdf', ['preview' => true]);
    }

    public function testMediaErrorsUseTypedExceptions(): void
    {
        $this->response['status'] = 400;
        $this->response['headers']['content-type'] = 'application/json';
        $this->response['body'] = '{"success":false,"error":{"code":"TOOL_INVALID","message":"Invalid input"}}';
        $this->expectException(ValidationError::class);
        $this->client->pdf->fromHtml(['html' => '']);
    }
}
