<?php

declare(strict_types=1);

namespace Imazeo\Resources;

use Imazeo\Http\Multipart;
use Imazeo\Types\ArtifactKinds;
use Imazeo\Types\BinaryResult;
use Imazeo\Types\Page;

final class ArtifactsResource extends ProjectResource
{
    public function list(array $params = []): Page
    {
        return $this->page(['tools', 'artifacts'], $params);
    }

    public function get(string $id): array
    {
        return $this->json('GET', ['tools', 'artifacts', $id]);
    }

    public function delete(string $id): array
    {
        return $this->json('DELETE', ['tools', 'artifacts', $id]);
    }

    public function download(string $id): BinaryResult
    {
        return $this->http->requestBinary('GET', $this->url(['tools', 'artifacts', $id, 'content']));
    }

    /** @param array{kind:string,displayName:string,contentType:string,sourceImageId?:string,requestSnapshot?:array,password?:string} $input */
    public function save(mixed $source, #[\SensitiveParameter] array $input): array
    {
        if (!isset($input['kind'], $input['contentType'], $input['displayName'])) {
            throw new \InvalidArgumentException('Provide kind, contentType and displayName');
        }
        if ($input['kind'] === ArtifactKinds::PDF_PROTECT && ($input['password'] ?? '') === '') {
            throw new \InvalidArgumentException('A protected PDF requires its password');
        }
        if (isset($input['password']) && !in_array($input['kind'], [
            ArtifactKinds::PDF_PROTECT, ArtifactKinds::PDF_HTML, ArtifactKinds::PDF_WEBSITE,
            ArtifactKinds::PDF_IMAGE, ArtifactKinds::PDF_DOCX, ArtifactKinds::PDF_XLSX, ArtifactKinds::PDF_PPTX,
        ], true)) {
            throw new \InvalidArgumentException('This artifact kind does not accept a password');
        }
        $fields = array_intersect_key($input, array_flip(['kind', 'displayName', 'contentType', 'sourceImageId', 'password']));
        if (isset($input['requestSnapshot'])) {
            array_walk_recursive($input['requestSnapshot'], static function ($value, $key): void {
                if (is_string($key) && strcasecmp($key, 'password') === 0) {
                    throw new \InvalidArgumentException('Supply password separately from requestSnapshot');
                }
            });
            $fields['requestSnapshot'] = json_encode((object) $input['requestSnapshot'], JSON_THROW_ON_ERROR);
        }

        $upload = Multipart::prepareUpload($source, ['contentType' => $input['contentType']]);
        return $this->http->requestMultipartJson(
            'POST',
            $this->url(['tools', 'artifacts']),
            [['field' => 'file', 'upload' => $upload]],
            $upload->byteLength,
            fields: $fields,
        )['data'];
    }
}
