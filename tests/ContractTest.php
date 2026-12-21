<?php

declare(strict_types=1);

namespace Imazeo\Tests;

use Imazeo\Http\HttpHandlerInterface;
use Imazeo\Imazeo;
use Imazeo\Types\ArtifactKinds;
use Imazeo\Types\QuoteKinds;
use PHPUnit\Framework\TestCase;

final class ContractTest extends TestCase
{
    private const KEY = '2967bdde-b251-43aa-a68d-ec0eb12d005b';
    private const URL = 'https://imazeo.com/docs/';

    private function contract(): array
    {
        return json_decode(file_get_contents(__DIR__ . '/../openapi/backend.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testPublicConstantsMatchContract(): void
    {
        $schemas = $this->contract()['components']['schemas'];
        foreach ([QuoteKinds::class => 'CreditQuoteInputDto', ArtifactKinds::class => 'ToolArtifactResponseDto'] as $class => $schema) {
            self::assertEqualsCanonicalizing(
                $schemas[$schema]['properties']['kind']['enum'],
                array_values((new \ReflectionClass($class))->getConstants()),
            );
        }
    }

    public function testEveryProjectOperation(): void
    {
        $handler = new class implements HttpHandlerInterface {
            public array $requests = [];
            public bool $binary = false;

            public function send(array $request): array
            {
                $this->requests[] = $request;
                return [
                    'status' => 200,
                    'headers' => ['content-type' => $this->binary ? 'application/pdf' : 'application/json'],
                    'body' => $this->binary ? '%PDF' : '{"success":true,"data":{"projectId":"project","pages":[]},"meta":{"requestId":"test"}}',
                ];
            }
        };
        $client = new Imazeo(['apiKey' => 'test-key', 'projectId' => 'project', 'httpHandler' => $handler]);
        $processing = ['quoteId' => 'quote', 'idempotencyKey' => self::KEY];
        $client->context->get();
        $client->credits->quote(['kind' => QuoteKinds::PDF_INFO, 'units' => 1]);
        $client->operations->lookup(['key' => self::KEY, 'kind' => QuoteKinds::PDF_INFO]);
        $client->operations->get('record');
        $client->operations->result('record');
        $client->images->upload('image');
        $client->images->list(['q' => 'cover']);
        $client->images->get('record');
        $client->images->download('record');
        $client->images->delete('record');
        $client->transforms->create(['imageId' => 'record', 'mode' => 'EPHEMERAL'], $processing);
        $client->transforms->list();
        $client->transforms->get('record');
        $client->transforms->download('record', ['ifNoneMatch' => '"v1"']);
        $client->transforms->delete('record');
        $client->qr->generate(['content' => self::URL], $processing);
        $client->barcodes->generate(['type' => 'code128', 'content' => 'SKU-123'], $processing);
        $client->dynamicCodes->capabilities();
        $client->dynamicCodes->list();
        $client->dynamicCodes->get('record');
        $client->dynamicCodes->create(['name' => 'Docs', 'destination' => self::URL], self::KEY);
        $client->dynamicCodes->update('record', ['expectedRevision' => 1, 'analyticsEnabled' => false], self::KEY);
        $client->dynamicCodes->analytics('record', ['days' => 7]);
        $client->dynamicCodes->exportAnalytics('record', ['days' => 7]);
        $client->artifacts->list(['kind' => ArtifactKinds::PDF_IMAGE]);
        $client->artifacts->save('pdf', ['kind' => ArtifactKinds::PDF_IMAGE, 'contentType' => 'application/pdf', 'displayName' => 'Cover']);
        $client->artifacts->get('record');
        $client->artifacts->download('record');
        $client->artifacts->delete('record');
        $client->outputs->summary('generated');
        $client->outputs->list(['scope' => 'generated']);
        $jobs = $client->conversions;
        $jobs->capabilities();
        $jobs->lookup(self::KEY);
        $jobs->list('website');
        $jobs->get('record');
        $jobs->cancel('record');
        $jobs->save('record');
        $jobs->download('record');
        $jobs->website(self::URL, self::KEY, 'quote', ['mode' => 'viewport']);
        $jobs->docx('doc', self::KEY, 'quote');
        $jobs->xlsx('sheet', self::KEY, 'quote');
        $jobs->pptx('slides', self::KEY, 'quote');
        $client->html->capture(['html' => '<h1>Inventory</h1>', 'format' => 'png'], $processing);
        $pdf = $client->pdf;
        $pdf->info('pdf', $processing);
        $pdf->metadataSource('pdf');
        $pdf->formFieldsSource('pdf');
        $pdf->render('pdf', ['all' => true] + $processing);
        $pdf->images('pdf', ['ranges' => '1'] + $processing);
        $pdf->thumbnails('pdf');
        $pdf->split('pdf', ['splitMode' => 'ranges', 'ranges' => '1-2,3'] + $processing);
        $pdf->redactSource('pdf', ['page' => 1]);
        $pdf->cropSource('pdf', ['page' => 2]);

        $handler->binary = true;
        $box = ['left' => 0, 'top' => 10, 'right' => 900, 'bottom' => 980];
        $pdf->metadata('pdf', ['title' => 'Summary'] + $processing);
        $pdf->formFields('pdf', ['values' => [['name' => 'Terms', 'value' => false]]] + $processing);
        $pdf->text('pdf', ['ranges' => '1-2'] + $processing);
        $pdf->ocr('pdf', ['language' => 'eng', 'recognitionQuality' => 'high'] + $processing);
        $pdf->pdfa('pdf', ['part' => 2] + $processing);
        $pdf->merge(['a', 'b'], $processing);
        $pdf->extract('pdf', ['pages' => '2'] + $processing);
        $pdf->organize(['a'], ['layout' => [['page' => 1, 'rotation' => 90]]] + $processing);
        $pdf->compress('pdf', ['level' => 'balanced'] + $processing);
        $pdf->flatten('pdf', ['target' => 'forms'] + $processing);
        $pdf->repair('pdf', $processing);
        $pdf->watermark('pdf', ['type' => 'text', 'text' => 'Draft'] + $processing);
        $pdf->pageNumbers('pdf', ['numberFormat' => 'page-of-total'] + $processing);
        $pdf->protect('pdf', 'test-password', $processing);
        $pdf->unlock('pdf', 'test-password', $processing);
        $pdf->redact('pdf', ['boxes' => [['page' => 1] + $box]] + $processing);
        $pdf->crop('pdf', ['cropBox' => $box] + $processing);
        $pdf->resize('pdf', ['pageSize' => 'A4', 'orientation' => 'portrait'] + $processing);
        $pdf->fromHtml(['html' => '<h1>Inventory</h1>'], $processing);
        $pdf->fromWebsite(['url' => self::URL, 'javascriptEnabled' => false], $processing);
        $pdf->fromImage(['imageId' => 'record'], $processing);
        foreach (['docx', 'xlsx', 'pptx'] as $engine) {
            $pdf->fromOffice($engine, 'file', ['source' => ['page' => 1], 'pdf' => ['paperSize' => 'Letter']] + $processing);
        }

        $contract = $this->contract();
        $remaining = [];
        foreach ($contract['paths'] as $path => $methods) {
            foreach ($methods as $method => $operation) {
                $remaining[strtoupper($method) . ' ' . $path] = $operation;
            }
        }
        foreach ($handler->requests as $request) {
            $path = strtr(parse_url($request['url'], PHP_URL_PATH), ['/project/' => '/{projectId}/', '/record' => '/{id}']);
            $key = $request['method'] . ' ' . $path;
            self::assertArrayHasKey($key, $remaining, $key);
            $operation = $remaining[$key];
            unset($remaining[$key]);
            self::assertSame('test-key', $request['headers']['X-API-Key']);
            self::assertArrayNotHasKey('Authorization', $request['headers']);
            parse_str(parse_url($request['url'], PHP_URL_QUERY) ?? '', $query);
            $allowed = [];
            $headers = [];
            foreach ($operation['parameters'] ?? [] as $param) {
                $name = $param['name'];
                if ($param['in'] === 'query') {
                    $allowed[] = $name;
                    if ($param['required'] ?? false) {
                        self::assertArrayHasKey($name, $query, $key);
                    }
                } elseif ($param['in'] === 'header') {
                    $headers[] = $name;
                    self::assertArrayHasKey($name, $request['headers'], $key);
                }
            }
            self::assertSame([], array_diff(array_keys($query), $allowed), $key);
            foreach (['Idempotency-Key', 'X-Quote-ID'] as $header) {
                self::assertSame(in_array($header, $headers, true), isset($request['headers'][$header]), $key);
            }
            if (!isset($operation['requestBody'])) {
                self::assertNull($request['body'], $key);
                continue;
            }
            $type = explode(';', $request['headers']['Content-Type'])[0];
            $body = $operation['requestBody']['content'][$type]['schema'];
            if (isset($body['$ref'])) {
                $body = $contract['components']['schemas'][basename($body['$ref'])];
            }
            if ($type === 'application/json') {
                $fields = array_keys(json_decode($request['body'], true, flags: JSON_THROW_ON_ERROR));
            } else {
                preg_match_all('/form-data; name="([^"]+)"/', $request['body'], $parts);
                $fields = $parts[1];
            }
            self::assertSame([], array_diff($body['required'] ?? [], $fields), $key);
            self::assertSame([], array_diff($fields, array_keys($body['properties'])), $key);
        }
        self::assertSame([], array_keys($remaining));
    }
}
