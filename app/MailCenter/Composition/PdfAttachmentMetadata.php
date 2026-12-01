<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\Models\MailAttachment;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class PdfAttachmentMetadata
{
    private const BINARY = '/usr/bin/qpdf';

    public function inspect(string $bytes, bool $copy): ?array
    {
        // Avoid rewriting PDFs with incremental revisions, whose previous objects can contain signatures.
        if (! is_executable(self::BINARY) || ! str_starts_with($bytes, '%PDF-') || substr_count($bytes, 'startxref') !== 1) {
            return null;
        }
        $input = tempnam(sys_get_temp_dir(), 'mail-pdf-');
        if ($input === false) {
            return null;
        }
        $output = null;
        try {
            if (file_put_contents($input, $bytes) !== strlen($bytes)) {
                return null;
            }
            $blocks = $this->metadata($input);
            if ($blocks === null || ! $copy || $blocks === []) {
                return $blocks === null ? null : ['blocks' => $blocks, 'copy' => null];
            }

            $output = tempnam(sys_get_temp_dir(), 'mail-pdf-copy-');
            if ($output === false) {
                return null;
            }
            $this->run(['--remove-info', '--remove-metadata', $input, $output]);
            if ($this->metadata($output) !== []) {
                return null;
            }
            $clean = file_get_contents($output, length: MailAttachment::MAX_KIB * 1024 + 1);

            return is_string($clean) && strlen($clean) <= MailAttachment::MAX_KIB * 1024
                ? ['blocks' => $blocks, 'copy' => $clean]
                : null;
        } catch (Throwable) {
            return null;
        } finally {
            unlink($input);
            if (is_string($output)) {
                unlink($output);
            }
        }
    }

    private function metadata(string $path): ?array
    {
        $document = json_decode($this->run(['--json=2', '--json-key=encrypt', '--json-key=qpdf', $path]), true, 64, JSON_THROW_ON_ERROR);
        $objects = $document['qpdf'][1] ?? null;
        if (($document['encrypt']['encrypted'] ?? true) !== false || ! is_array($objects)
            || $this->hasSignature($objects)) {
            return null;
        }

        $trailer = $objects['trailer']['value'] ?? [];
        $root = $objects['obj:'.($trailer['/Root'] ?? '')]['value'] ?? null;
        $info = $objects['obj:'.($trailer['/Info'] ?? '')]['value'] ?? [];
        if (! is_array($root) || ! is_array($info) || isset($trailer['/Prev'])) {
            return null;
        }

        return [
            ...((array_diff_key($info, ['/ModDate' => true]) === []) ? [] : ['pdf_info']),
            ...(isset($root['/Metadata']) ? ['pdf_xmp'] : []),
        ];
    }

    private function hasSignature(array $tree): bool
    {
        if (isset($tree['/ByteRange']) || isset($tree['/DocMDP']) || isset($tree['/UR3'])
            || ($tree['/Type'] ?? null) === '/Sig' || ($tree['/FT'] ?? null) === '/Sig') {
            return true;
        }
        foreach ($tree as $value) {
            if (is_array($value) && $this->hasSignature($value)) {
                return true;
            }
        }

        return false;
    }

    private function run(array $arguments): string
    {
        $process = new Process([self::BINARY, ...$arguments], sys_get_temp_dir());
        $process->setTimeout(4);
        $read = 0;
        try {
            $status = $process->run(static function (string $type, string $chunk) use (&$read): void {
                $read += strlen($chunk);
                if ($read > 4 * 1024 * 1024) {
                    throw new RuntimeException('PDF inspection exceeds its output limit.');
                }
            });
            if ($status !== 0) {
                throw new RuntimeException('PDF inspection was refused.');
            }

            return $process->getOutput();
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
    }
}
