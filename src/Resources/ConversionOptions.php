<?php

declare(strict_types=1);

namespace Imazeo\Resources;

/** @internal Restrict URL parameters to the rendering controls for each input. */
final class ConversionOptions
{
    private const OFFICE_FIELDS = [
        'docx' => [
            'page', 'scale', 'fitSinglePage', 'honorWordPageBreaks', 'renderHeaders',
            'renderFooters', 'renderFootnotes', 'renderEndnotes', 'repairBrokenRelationships',
            'unwrapSdt', 'collapseMcAlternate', 'ignoreImageWrap', 'ignoreTableWrap',
            'applyWordChrome', 'normalizeTheme', 'renderChanges',
        ],
        'xlsx' => ['page', 'scale', 'engine', 'sheet', 'renderMode', 'range', 'showGridLines', 'paperSize'],
        'pptx' => ['page', 'scale', 'engine'],
    ];

    public static function office(string $engine, array $options, bool $pdf = false): array
    {
        $allowed = self::OFFICE_FIELDS[$engine] ?? throw new \InvalidArgumentException('Expected docx, xlsx or pptx');
        return self::check($options, $pdf ? $allowed : [...$allowed, 'format', 'quality']);
    }

    public static function website(array $options): array
    {
        return self::check($options, [
            'page', 'scale', 'format', 'quality', 'engine', 'mode', 'width', 'height', 'selector',
            'clipX', 'clipY', 'clipWidth', 'clipHeight', 'javascriptEnabled', 'blockTrackers', 'autoScroll',
            'freezeAnimations', 'omitBackground', 'colorScheme', 'reducedMotion', 'waitUntil', 'waitMs',
        ]);
    }

    private static function check(array $options, array $allowed): array
    {
        if (array_diff_key($options, array_flip($allowed))) {
            throw new \InvalidArgumentException('Unsupported conversion option');
        }
        return $options;
    }
}
