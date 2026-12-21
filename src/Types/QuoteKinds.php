<?php

declare(strict_types=1);

namespace Imazeo\Types;

/** Values of CreditQuoteInputDto.kind in the project API contract. */
final class QuoteKinds
{
    public const CODE_QR = 'code.qr';
    public const CODE_BARCODE = 'code.barcode';
    public const PDF_INFO = 'pdf.info';
    public const PDF_RENDER = 'pdf.render';
    public const PDF_MERGE = 'pdf.merge';
    public const PDF_EXTRACT = 'pdf.extract';
    public const PDF_COMPRESS = 'pdf.compress';
    public const PDF_FLATTEN = 'pdf.flatten';
    public const PDF_REPAIR = 'pdf.repair';
    public const PDF_TEXT = 'pdf.text';
    public const PDF_IMAGES = 'pdf.images';
    public const PDF_OCR = 'pdf.ocr';
    public const PDF_PDFA = 'pdf.pdfa';
    public const PDF_METADATA = 'pdf.metadata';
    public const PDF_FORM_FIELDS = 'pdf.form-fields';
    public const PDF_ORGANIZE = 'pdf.organize';
    public const PDF_WATERMARK = 'pdf.watermark';
    public const PDF_PAGE_NUMBERS = 'pdf.page-numbers';
    public const PDF_CROP = 'pdf.crop';
    public const PDF_RESIZE = 'pdf.resize';
    public const PDF_SPLIT = 'pdf.split';
    public const PDF_PROTECT = 'pdf.protect';
    public const PDF_UNLOCK = 'pdf.unlock';
    public const PDF_REDACT = 'pdf.redact';
    public const IMAGE_TRANSFORM = 'image.transform';
    public const IMAGE_TO_PDF = 'image.to-pdf';
    public const DOCX_RENDER = 'docx.render';
    public const XLSX_RENDER = 'xlsx.render';
    public const PPTX_RENDER = 'pptx.render';
    public const WEBSITE_CAPTURE = 'website.capture';
    public const HTML_CAPTURE = 'html.capture';
    public const PDF_HTML_TO_PDF = 'pdf.html-to-pdf';
    public const PDF_WEBSITE_TO_PDF = 'pdf.website-to-pdf';
    public const DOCX_TO_PDF = 'docx.to-pdf';
    public const XLSX_TO_PDF = 'xlsx.to-pdf';
    public const PPTX_TO_PDF = 'pptx.to-pdf';

    private function __construct()
    {
    }
}
