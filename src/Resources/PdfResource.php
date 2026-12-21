<?php

declare(strict_types=1);

namespace Imazeo\Resources;

use Imazeo\Errors\NetworkError;
use Imazeo\Http\Multipart;
use Imazeo\Types\BinaryResult;
use Imazeo\Types\ProcessingOptions;
use Imazeo\Version;

/**
 * Sources are bytes, readable streams or arrays with data, filename and contentType.
 * Priced operations accept quoteId and idempotencyKey in their options.
 * With preview=true, document methods return pdf and firstPage as base64,
 * pageCount, requestId and, when provided, previewPageNumber.
 */
final class PdfResource extends ProjectResource
{
    public function info(mixed $source, array $options = []): array
    {
        return self::data($this->upload('info', [$source], $options));
    }

    /**
     * @param array{pages?:string,rangeStart?:int,rangeEnd?:int,all?:bool,format?:string,scale?:float|int,quality?:int,filename?:string,quoteId?:string,idempotencyKey?:string} $options
     * @return BinaryResult|array{pages: list<array<string,mixed>>, requestId: string}
     */
    public function render(mixed $source, array $options = []): BinaryResult|array
    {
        $query = self::pick($options, ['pages', 'rangeStart', 'rangeEnd', 'all', 'format', 'scale', 'quality']);
        $result = $this->upload('render', [$source], $options, $query);
        if ($result instanceof BinaryResult) {
            return $result;
        }
        if (!is_array($result['data']['pages'] ?? null)) {
            throw new NetworkError('Expected rendered pages', requestId: $result['meta']['requestId']);
        }
        return ['pages' => $result['data']['pages'], 'requestId' => $result['meta']['requestId']];
    }

    public function merge(array $sources, array $options = []): BinaryResult
    {
        return self::binary($this->upload('merge', $sources, $options));
    }

    /** @param array{pages?:string,rangeStart?:int,rangeEnd?:int,filename?:string,quoteId?:string,idempotencyKey?:string} $options */
    public function extract(mixed $source, array $options = []): BinaryResult
    {
        $query = self::pick($options, ['pages', 'rangeStart', 'rangeEnd']);
        return self::binary($this->upload('extract', [$source], $options, $query));
    }

    /** @return array{title:string,author:string,subject:string,keywords:string,signed:bool,encrypted:bool} */
    public function metadataSource(mixed $source, array $options = []): array
    {
        return $this->inspect('metadata/source', $source, $options);
    }

    /** Omit unchanged properties. Use an empty string to clear a property. */
    public function metadata(mixed $source, array $options = []): BinaryResult|array
    {
        $fields = self::pick($options, ['title', 'author', 'subject', 'keywords']);
        return $this->edit('metadata', $source, $options, fields: $fields);
    }

    /** @return array{fields:list<array<string,mixed>>,signed:bool,xfa:bool} */
    public function formFieldsSource(mixed $source, array $options = []): array
    {
        return $this->inspect('form-fields/source', $source, $options);
    }

    /** @param array{values:list<array{name:string,value:string|bool|list<string>|null}>,preview?:bool,filename?:string,quoteId?:string,idempotencyKey?:string} $options */
    public function formFields(mixed $source, array $options): BinaryResult|array
    {
        return $this->edit('form-fields', $source, $options, fields: ['values' => self::encodeList($options, 'values')]);
    }

    public function text(mixed $source, array $options = []): BinaryResult
    {
        return self::binary($this->upload('text', [$source], $options, self::pick($options, ['ranges'])));
    }

    /** @return array{images:list<array{page:int,width:int,height:int,png:string}>} */
    public function images(mixed $source, array $options = []): array
    {
        return self::data($this->upload('images', [$source], $options, self::pick($options, ['ranges'])));
    }

    public function ocr(mixed $source, array $options = []): BinaryResult|array
    {
        return $this->edit('ocr', $source, $options, self::pick($options, ['language', 'recognitionQuality', 'ranges']));
    }

    public function pdfa(mixed $source, array $options = []): BinaryResult|array
    {
        return $this->edit('pdfa', $source, $options, self::pick($options, ['part']));
    }

    /** @return array{maxPages:int,thumbnails:list<string|null>} */
    public function thumbnails(mixed $source, array $options = []): array
    {
        return $this->inspect('organize/thumbnails', $source, $options);
    }

    /** @param array{layout:list<array{source?:int,page:int,rotation:0|90|180|270}>,quoteId?:string,idempotencyKey?:string} $options */
    public function organize(array $sources, array $options): BinaryResult
    {
        $layout = $options['layout'] ?? [];
        if (!is_array($layout) || !$layout || !array_is_list($layout)) {
            throw new \InvalidArgumentException('Expected an ordered page layout');
        }
        $pages = [];
        foreach ($layout as $item) {
            $index = $item['source'] ?? 1;
            $page = $item['page'] ?? null;
            $rotation = $item['rotation'] ?? null;
            if (!is_int($index) || $index < 1 || $index > count($sources)
                || !is_int($page) || $page < 1 || !in_array($rotation, [0, 90, 180, 270], true)) {
                throw new \InvalidArgumentException('Invalid layout source, page or rotation');
            }
            $pages[] = ($index === 1 ? '' : "$index/") . "$page:$rotation";
        }
        return self::binary($this->upload('organize', $sources, $options, ['layout' => implode(',', $pages)]));
    }

    public function compress(mixed $source, array $options = []): BinaryResult
    {
        return self::binary($this->upload('compress', [$source], $options, self::pick($options, ['level'])));
    }

    public function flatten(mixed $source, array $options = []): BinaryResult|array
    {
        return $this->edit('flatten', $source, $options, self::pick($options, ['target']));
    }

    public function repair(mixed $source, array $options = []): BinaryResult|array
    {
        return $this->edit('repair', $source, $options);
    }

    public function watermark(mixed $source, array $options): BinaryResult|array
    {
        $query = self::pick($options, ['type', 'ranges', 'position', 'opacity', 'rotation']);
        $type = $options['type'] ?? null;
        if ($type === 'text' && isset($options['text']) && !isset($options['image'])) {
            $query += self::pick($options, ['font', 'fontSize', 'color']);
            return $this->edit('watermark', $source, $options, $query, ['text' => $options['text']]);
        }
        if ($type === 'image' && isset($options['image']) && !isset($options['text'])) {
            $query += self::pick($options, ['size']);
            return $this->edit('watermark', $source, $options, $query, image: $options['image']);
        }
        throw new \InvalidArgumentException('Provide one watermark matching the text or image type');
    }

    public function pageNumbers(mixed $source, array $options = []): BinaryResult|array
    {
        $query = self::pick($options, ['font', 'fontSize', 'color', 'numberFormat', 'ranges', 'position', 'startNumber']);
        return $this->edit('page-numbers', $source, $options, $query);
    }

    /** @return array{parts:list<array{start:int,end:int,pdf:string}>} */
    public function split(mixed $source, array $options): array
    {
        $mode = $options['splitMode'] ?? null;
        if (!in_array($mode, ['pages', 'ranges'], true) || ($mode === 'ranges') !== isset($options['ranges'])) {
            throw new \InvalidArgumentException('Choose pages without ranges, or ranges with a range selection');
        }
        return self::data($this->upload('split', [$source], $options, self::pick($options, ['splitMode', 'ranges'])));
    }

    public function protect(mixed $source, #[\SensitiveParameter] string $password, array $options = []): BinaryResult
    {
        return self::binary($this->upload('protect', [$source], $options, fields: ['password' => $password]));
    }

    public function unlock(mixed $source, #[\SensitiveParameter] string $password, array $options = []): BinaryResult
    {
        return self::binary($this->upload('unlock', [$source], $options, fields: ['password' => $password]));
    }

    /** @return array{pageNumber:int,pageCount:int,png:string} */
    public function redactSource(mixed $source, array $options = []): array
    {
        return $this->inspect('redact/source', $source, $options, self::pick($options, ['page']));
    }

    /** @param array{boxes:list<array{page:int,left:int,top:int,right:int,bottom:int}>,preview?:bool,filename?:string,quoteId?:string,idempotencyKey?:string} $options */
    public function redact(mixed $source, array $options): BinaryResult|array
    {
        return $this->edit('redact', $source, $options, fields: ['boxes' => self::encodeList($options, 'boxes')]);
    }

    /** @return array{pageNumber:int,pageCount:int,png:string} */
    public function cropSource(mixed $source, array $options = []): array
    {
        return $this->inspect('crop/source', $source, $options, self::pick($options, ['page']));
    }

    /** @param array{cropBox:array{left:int,top:int,right:int,bottom:int},ranges?:string,preview?:bool,filename?:string,quoteId?:string,idempotencyKey?:string} $options */
    public function crop(mixed $source, array $options): BinaryResult|array
    {
        $edges = [];
        foreach (['left', 'top', 'right', 'bottom'] as $key) {
            $edge = $options['cropBox'][$key] ?? null;
            if (!is_int($edge) || $edge < 0 || $edge > 1000) {
                throw new \InvalidArgumentException('cropBox requires four integer edges in thousandths');
            }
            $edges[] = $edge;
        }
        $query = ['cropBox' => implode(',', $edges)] + self::pick($options, ['ranges']);
        return $this->edit('crop', $source, $options, $query);
    }

    public function resize(mixed $source, array $options): BinaryResult|array
    {
        $size = $options['pageSize'] ?? null;
        $custom = $size === 'custom';
        if (!in_array($size, ['A4', 'Letter', 'custom'], true)
            || ($custom && (!isset($options['widthMm'], $options['heightMm']) || isset($options['orientation'])))
            || (!$custom && (isset($options['widthMm']) || isset($options['heightMm'])))) {
            throw new \InvalidArgumentException('Use A4 or Letter with optional orientation, or custom with widthMm and heightMm');
        }
        $query = self::pick($options, ['pageSize', 'orientation', 'scaling', 'widthMm', 'heightMm', 'ranges']);
        return $this->edit('resize', $source, $options, $query);
    }

    public function fromHtml(array $input, array $processing = []): BinaryResult|array
    {
        return $this->convert(['tools', 'pdf', 'html-to-pdf'], $input, $processing);
    }

    public function fromWebsite(array $input, array $processing = []): BinaryResult|array
    {
        return $this->convert(['tools', 'pdf', 'website-to-pdf'], $input, $processing);
    }

    public function fromImage(array $input, array $processing = []): BinaryResult|array
    {
        if (empty($input['url']) === empty($input['imageId'])) {
            throw new \InvalidArgumentException('Provide exactly one of url or imageId');
        }
        if (isset($input['mode']) || isset($input['transform']['format']) || isset($input['transform']['quality'])) {
            throw new \InvalidArgumentException('Image PDF requests do not accept mode, format or quality');
        }
        return $this->convert(['transforms', 'pdf'], $input, $processing);
    }

    /** @param 'docx'|'xlsx'|'pptx' $engine */
    public function fromOffice(string $engine, mixed $source, array $options = []): BinaryResult|array
    {
        $query = ConversionOptions::office($engine, $options['source'] ?? [], pdf: true);
        $layout = $options['pdf'] ?? [];
        $fields = $layout ? ['pdf' => json_encode($layout, JSON_THROW_ON_ERROR)] : [];
        $result = $this->upload("$engine-to-pdf", [$source], $options, $query, $fields, extension: $engine);
        return self::document($result, $layout['preview'] ?? false);
    }

    private function convert(array $path, array $input, array $processing): BinaryResult|array
    {
        $result = $this->http->requestMedia(
            'POST', $this->url($path), $input, ProcessingOptions::headers($processing), Version::PDF_TIMEOUT_MS,
        );
        return self::document($result, $input['preview'] ?? false);
    }

    private function inspect(string $route, mixed $source, array $options, array $query = []): array
    {
        return self::data($this->upload($route, [$source], self::pick($options, ['filename']), $query));
    }

    private function edit(
        string $route,
        mixed $source,
        array $options,
        array $query = [],
        array $fields = [],
        mixed $image = null,
    ): BinaryResult|array {
        $query += self::pick($options, ['preview']);
        $result = $this->upload($route, [$source], $options, $query, $fields, $image);
        return self::document($result, $options['preview'] ?? false);
    }

    private function upload(
        string $route,
        array $sources,
        array $options,
        array $query = [],
        array $fields = [],
        mixed $image = null,
        string $extension = 'pdf',
    ): BinaryResult|array {
        if (!$sources || count($sources) > 10) {
            throw new \InvalidArgumentException('Expected one to ten input documents');
        }
        $files = [];
        foreach (array_values($sources) as $index => $source) {
            $filename = count($sources) === 1 ? 'document.' . $extension : 'file-' . ($index + 1) . '.pdf';
            $files[] = ['field' => 'file', 'upload' => Multipart::prepareUpload($source, [
                'filename' => $options['filename'] ?? $filename,
                'contentType' => $extension === 'pdf' ? 'application/pdf' : 'application/octet-stream',
            ])];
        }
        if ($image !== null) {
            $files[] = ['field' => 'image', 'upload' => Multipart::prepareUpload($image, ['filename' => 'watermark'])];
        }

        return $this->http->requestMultipartBinary(
            'POST', $this->url(['tools', 'pdf', ...explode('/', $route)], $query), $files,
            headers: ProcessingOptions::headers($options),
            timeoutMs: Version::PDF_TIMEOUT_MS,
            fields: $fields,
        );
    }

    private static function document(BinaryResult|array $result, bool $preview): BinaryResult|array
    {
        if (!$preview) {
            return self::binary($result);
        }
        $data = self::data($result);
        if (!is_string($data['pdf'] ?? null) || $data['pdf'] === '' || !is_int($data['pageCount'] ?? null)
            || !array_key_exists('firstPage', $data) || ($data['firstPage'] !== null && !is_string($data['firstPage']))) {
            throw new NetworkError('Invalid PDF preview', requestId: $result['meta']['requestId']);
        }
        $data['requestId'] = $result['meta']['requestId'];
        return $data;
    }

    private static function binary(BinaryResult|array $result): BinaryResult
    {
        if (!$result instanceof BinaryResult) {
            throw new NetworkError('Expected a file response', requestId: $result['meta']['requestId']);
        }
        return $result;
    }

    private static function data(BinaryResult|array $result): array
    {
        if ($result instanceof BinaryResult || !is_array($result['data'])) {
            throw new NetworkError('Expected a JSON object', requestId: $result instanceof BinaryResult
                ? $result->requestId : $result['meta']['requestId']);
        }
        return $result['data'];
    }

    private static function encodeList(array $options, string $key): string
    {
        $values = $options[$key] ?? null;
        if (!is_array($values) || !$values || !array_is_list($values)) {
            throw new \InvalidArgumentException("Expected a nonempty list of $key");
        }
        return json_encode($values, JSON_THROW_ON_ERROR);
    }

    private static function pick(array $options, array $names): array
    {
        return array_intersect_key($options, array_flip($names));
    }
}
