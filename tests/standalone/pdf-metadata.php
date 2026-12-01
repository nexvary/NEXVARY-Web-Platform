<?php

declare(strict_types=1);

use App\MailCenter\Composition\PdfAttachmentMetadata;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function pdfFixture(bool $signed): string
{
    $page = "BT /F1 12 Tf 40 60 Td (Retain this page content) Tj ET\n";
    $xml = '<?xml version="1.0"?><x:xmpmeta xmlns:x="adobe:ns:meta/">Synthetic XMP</x:xmpmeta>';
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R /Metadata 7 0 R'.($signed ? ' /Perms << /DocMDP 8 0 R >>' : '').' >>',
        '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length '.strlen($page)." >>\nstream\n".$page.'endstream',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Author (Private fixture author) /Title (Private fixture title) /ModDate (D:20261201080000Z) >>',
        '<< /Type /Metadata /Subtype /XML /Length '.strlen($xml)." >>\nstream\n".$xml."\nendstream",
    ];
    if ($signed) {
        $objects[] = '<< /Type /Sig /ByteRange [0 1 2 3] /Contents <00> >>';
    }

    $bytes = "%PDF-1.4\n";
    $offsets = "0000000000 65535 f \n";
    foreach ($objects as $index => $object) {
        $offsets .= sprintf("%010d 00000 n \n", strlen($bytes));
        $bytes .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
    }
    $xref = strlen($bytes);
    $count = count($objects) + 1;

    return $bytes."xref\n0 ".$count."\n".$offsets."trailer\n<< /Size ".$count." /Root 1 0 R /Info 6 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
}

function checkPdf(bool $condition, string $description): void
{
    if (! $condition) {
        throw new RuntimeException($description);
    }
}

$pdf = new PdfAttachmentMetadata;
$input = pdfFixture(false);
$analysis = $pdf->inspect($input, copy: false);
checkPdf($analysis === ['blocks' => ['pdf_info', 'pdf_xmp'], 'copy' => null], 'Identify supported metadata without exposing values.');
$clean = $pdf->inspect($input, copy: true);
checkPdf(is_string($clean['copy'] ?? null), 'Create a separate cleaned copy.');
checkPdf($pdf->inspect($clean['copy'], copy: false) === ['blocks' => [], 'copy' => null], 'Verify metadata removal.');
checkPdf(str_contains($input, 'Private fixture author'), 'Original metadata is preserved.');
checkPdf(! str_contains($clean['copy'], 'Private fixture author'), 'Private author removed.');
checkPdf($pdf->inspect(pdfFixture(true), copy: true) === null, 'Refuse signature dictionary.');
checkPdf($pdf->inspect($input."startxref\n0\n%%EOF\n", copy: true) === null, 'Refuse incremental revision.');
checkPdf($pdf->inspect("%PDF-1.4\nstartxref", copy: true) === null, 'Refuse malformed PDF.');

$document = tempnam(sys_get_temp_dir(), 'mail-test-pdf-');
$other = tempnam(sys_get_temp_dir(), 'mail-test-pdf-');
try {
    file_put_contents($document, $clean['copy']);
    (new Process(['/usr/bin/qpdf', '--check', $document]))->mustRun();
    (new Process(['/usr/bin/qpdf', '--qdf', '--object-streams=disable', $document, $other]))->mustRun();
    checkPdf(str_contains(file_get_contents($other), 'Retain this page content'), 'Preserve page stream bytes.');
    file_put_contents($document, $input);
    (new Process(['/usr/bin/qpdf', '--encrypt', 'fixture-user', 'fixture-owner', '256', '--', $document, $other]))->mustRun();
    checkPdf($pdf->inspect(file_get_contents($other), copy: true) === null, 'Refuse encrypted PDF.');
} finally {
    unlink($document);
    unlink($other);
}

echo "PDF properties, XMP removal, page preservation and signature/encryption refusal verified.\n";
