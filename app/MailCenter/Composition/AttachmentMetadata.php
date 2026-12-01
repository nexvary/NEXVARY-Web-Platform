<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\Models\MailAttachment;
use ZipArchive;

final class AttachmentMetadata
{
    private const OFFICE = [
        'docx' => 'word/document.xml',
        'xlsx' => 'xl/workbook.xml',
        'pptx' => 'ppt/presentation.xml',
    ];

    private const PROPERTIES = [
        'docProps/core.xml' => '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"/>',
        'docProps/custom.xml' => '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/custom-properties"/>',
        'docProps/app.xml' => '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"/>',
    ];

    public function __construct(
        private readonly PngAttachmentMetadata $png,
        private readonly PdfAttachmentMetadata $pdf = new PdfAttachmentMetadata,
    ) {}

    public function supports(string $mediaType): bool
    {
        $format = MailAttachment::FILE_TYPES[$mediaType] ?? '';

        return $format === 'png' || $format === 'jpg' || $format === 'pdf' || isset(self::OFFICE[$format]);
    }

    public function inspect(MailAttachment $file, bool $copy = false): ?array
    {
        $contents = base64_decode($file->contents, true);
        if ($contents === false || strlen($contents) > MailAttachment::MAX_KIB * 1024) {
            return null;
        }

        return match ($format = MailAttachment::FILE_TYPES[$file->media_type] ?? '') {
            'png' => $this->png->inspect($contents),
            'jpg' => $this->jpeg($contents),
            'pdf' => $this->pdf->inspect($contents, $copy),
            'docx', 'xlsx', 'pptx' => $this->office($contents, $format, $copy),
            default => null,
        };
    }

    private function jpeg(string $jpeg): ?array
    {
        if (! str_starts_with($jpeg, "\xff\xd8")) {
            return null;
        }

        $clean = substr($jpeg, 0, 2);
        $offset = 2;
        $scanning = false;
        $sawScan = false;
        $blocks = [];
        $end = strlen($jpeg);

        while ($offset < $end) {
            $start = $offset;
            if ($scanning) {
                $markerAt = strpos($jpeg, "\xff", $offset);
                if ($markerAt === false) {
                    return null;
                }
                $clean .= substr($jpeg, $start, $markerAt - $start);
                $start = $offset = $markerAt;
            }
            if ($jpeg[$offset] !== "\xff") {
                return null;
            }
            $offset += strspn($jpeg, "\xff", $offset);
            if ($offset === $end) {
                return null;
            }
            $marker = ord($jpeg[$offset++]);
            if ($scanning && ($marker === 0 || ($marker >= 0xD0 && $marker <= 0xD7))) {
                $clean .= substr($jpeg, $start, $offset - $start);

                continue;
            }
            if ($marker === 0xD9) {
                return $sawScan && $offset === $end
                    ? ['blocks' => array_keys($blocks), 'copy' => $clean.substr($jpeg, $start)]
                    : null;
            }
            if ($marker < 0xC0 || $marker === 0xD8 || ($marker >= 0xD0 && $marker <= 0xD7) || $offset + 2 > $end) {
                return null;
            }
            $length = unpack('n', $jpeg, $offset)[1];
            if ($length < 2 || $offset + $length > $end) {
                return null;
            }
            $offset += $length;
            $scanning = $marker === 0xDA;
            $sawScan = $sawScan || $scanning;
            $kind = match ($marker) {
                0xE1 => 'exif_xmp',
                0xED => 'iptc',
                0xFE => 'comment',
                default => null,
            };
            if ($kind === null) {
                $clean .= substr($jpeg, $start, $offset - $start);
            } else {
                $blocks[$kind] = true;
            }
        }

        return null;
    }

    private function office(string $bytes, string $format, bool $copy): ?array
    {
        $file = tempnam(sys_get_temp_dir(), 'mail-props-');
        if ($file === false) {
            return null;
        }

        $zip = new ZipArchive;
        $opened = false;
        try {
            if (file_put_contents($file, $bytes) !== strlen($bytes)
                || $zip->open($file, $copy ? ZipArchive::CHECKCONS : ZipArchive::CHECKCONS | ZipArchive::RDONLY) !== true) {
                return null;
            }
            $opened = true;
            if ($zip->numFiles > 4000 || $zip->locateName('[Content_Types].xml') === false
                || $zip->locateName(self::OFFICE[$format]) === false) {
                return null;
            }
            $seen = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    return null;
                }
                $name = strtolower($stat['name']);
                $total += $stat['size'];
                if ($total > 64 * 1024 * 1024 || $stat['encryption_method'] !== ZipArchive::EM_NONE
                    || isset($seen[$name]) || str_starts_with($name, '_xmlsignatures/')
                    || ! preg_match('~^(?!/)(?!.*(?:^|/)\\.{1,2}(?:/|$))[^\\\\\\x00-\\x1f]+$~D', $name)) {
                    return null;
                }
                $seen[$name] = $stat['name'];
            }
            $blocks = [];
            foreach (self::PROPERTIES as $path => $empty) {
                $actual = $seen[strtolower($path)] ?? null;
                if ($actual !== null) {
                    $blocks[] = 'office_'.pathinfo($path, PATHINFO_FILENAME);
                    if ($copy && ! $zip->addFromString($actual, $empty)) {
                        return null;
                    }
                }
            }
            $closed = $zip->close();
            $opened = false;
            $clean = $copy && $closed ? file_get_contents($file) : null;

            return $copy && ! is_string($clean) ? null : ['blocks' => $blocks, 'copy' => $clean];
        } finally {
            if ($opened) {
                $zip->unchangeAll();
                $zip->close();
            }
            unlink($file);
        }
    }
}
