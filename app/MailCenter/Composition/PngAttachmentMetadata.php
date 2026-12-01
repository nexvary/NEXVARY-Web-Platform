<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

final class PngAttachmentMetadata
{
    private const SIGNATURE = "\x89PNG\r\n\x1a\n";

    private const METADATA = [
        'eXIf' => 'exif',
        'iTXt' => 'text',
        'tEXt' => 'text',
        'zTXt' => 'text',
        'tIME' => 'time',
    ];

    /**
     * Validate chunk bounds and checksums before returning a byte-preserving copy of the other chunks.
     *
     * @return array{blocks: list<string>, copy: string}|null
     */
    public function inspect(string $png): ?array
    {
        if (! str_starts_with($png, self::SIGNATURE)) {
            return null;
        }

        $offset = strlen(self::SIGNATURE);
        $imageData = false;
        $blocks = [];
        $copy = self::SIGNATURE;
        $size = strlen($png);
        while ($size - $offset >= 12) {
            $length = unpack('N', $png, $offset)[1];
            $type = substr($png, $offset + 4, 4);
            if ($length > $size - $offset - 12 || ! preg_match('/^[A-Za-z]{4}$/D', $type)
                || ($offset === strlen(self::SIGNATURE) ? $type !== 'IHDR' || $length !== 13 : $type === 'IHDR')) {
                return null;
            }

            $crcOffset = $offset + 8 + $length;
            if (hash('crc32b', substr($png, $offset + 4, 4 + $length), true) !== substr($png, $crcOffset, 4)) {
                return null;
            }

            if (isset(self::METADATA[$type])) {
                $blocks[self::METADATA[$type]] = true;
            } else {
                $copy .= substr($png, $offset, 12 + $length);
            }
            $offset = $crcOffset + 4;
            $imageData = $imageData || $type === 'IDAT';
            if ($type === 'IEND') {
                return $imageData && $length === 0 && $offset === $size
                    ? ['blocks' => array_keys($blocks), 'copy' => $copy]
                    : null;
            }
        }

        return null;
    }
}
