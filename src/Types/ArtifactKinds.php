<?php

declare(strict_types=1);

namespace Imazeo\Types;

/** Values of ToolArtifactResponseDto.kind in the project API contract. */
final class ArtifactKinds
{
    public const QR = 'qr';
    public const BARCODE = 'barcode';
    public const PDF_RENDER = 'pdf_render';
    public const PDF_MERGE = 'pdf_merge';
    public const PDF_EXTRACT = 'pdf_extract';
    public const PDF_COMPRESS = 'pdf_compress';
    public const PDF_FLATTEN = 'pdf_flatten';
    public const PDF_REPAIR = 'pdf_repair';
    public const PDF_TEXT = 'pdf_text';
    public const PDF_IMAGES = 'pdf_images';
    public const PDF_OCR = 'pdf_ocr';
    public const PDF_PDFA = 'pdf_pdfa';
    public const PDF_METADATA = 'pdf_metadata';
    public const PDF_FORM_FIELDS = 'pdf_form_fields';
    public const PDF_ORGANIZE = 'pdf_organize';
    public const PDF_WATERMARK = 'pdf_watermark';
    public const PDF_PAGE_NUMBERS = 'pdf_page_numbers';
    public const PDF_CROP = 'pdf_crop';
    public const PDF_RESIZE = 'pdf_resize';
    public const PDF_SPLIT = 'pdf_split';
    public const PDF_PROTECT = 'pdf_protect';
    public const PDF_UNLOCK = 'pdf_unlock';
    public const PDF_REDACT = 'pdf_redact';
    public const PDF_HTML = 'pdf_html';
    public const PDF_WEBSITE = 'pdf_website';
    public const PDF_DOCX = 'pdf_docx';
    public const PDF_XLSX = 'pdf_xlsx';
    public const PDF_PPTX = 'pdf_pptx';
    public const PDF_IMAGE = 'pdf_image';
    public const IMAGE_TRANSFORM = 'image_transform';
    public const DOCX_RENDER = 'docx_render';
    public const XLSX_RENDER = 'xlsx_render';
    public const PPTX_RENDER = 'pptx_render';
    public const WEBSITE_CAPTURE = 'website_capture';
    public const HTML_CAPTURE = 'html_capture';

    private function __construct()
    {
    }
}
