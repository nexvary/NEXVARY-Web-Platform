<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\MailCenter\Composition\AttachmentMetadata;
use App\MailCenter\Composition\PngAttachmentMetadata;
use App\Models\MailAttachment;
use Tests\TestCase;
use ZipArchive;

final class MailCenterAttachmentMetadataTest extends TestCase
{
    public function test_jpeg_is_copied_without_private_markers_and_scan_bytes_are_preserved(): void
    {
        $service = new AttachmentMetadata(new PngAttachmentMetadata);
        $scan = "\xff\xda\x00\x03A\x15\xff\x00\x12\xff\xd3\x07\xff\xd9";
        $comment = 'Private comment';
        $original = "\xff\xd8\xff\xfe".pack('n', strlen($comment) + 2).$comment.$scan;
        $file = new MailAttachment(['media_type' => 'image/jpeg', 'contents' => base64_encode($original)]);
        $result = $service->inspect($file, copy: true);
        $this->assertSame(['comment'], $result['blocks']);
        $this->assertSame("\xff\xd8".$scan, $result['copy']);
        $this->assertSame($original, base64_decode($file->contents));
        $file->contents = base64_encode($original.'hidden trailer');
        $this->assertNull($service->inspect($file));
    }

    public function test_office_copy_replaces_only_property_parts_and_rejects_signed_files(): void
    {
        $service = new AttachmentMetadata(new PngAttachmentMetadata);
        $path = tempnam(sys_get_temp_dir(), 'metadata-test-');
        try {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path, ZipArchive::OVERWRITE));
            $zip->addFromString('[Content_Types].xml', '<Types/>');
            $zip->addFromString('word/document.xml', '<document>original text</document>');
            $zip->addFromString('docProps/core.xml', '<properties>private author</properties>');
            $zip->close();
            $source = file_get_contents($path);
            $file = new MailAttachment([
                'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'contents' => base64_encode($source),
            ]);
            $this->assertSame(['office_core'], $service->inspect($file)['blocks']);
            $result = $service->inspect($file, copy: true);
            file_put_contents($path, $result['copy']);
            $this->assertTrue($zip->open($path));
            $this->assertStringNotContainsString('private author', $zip->getFromName('docProps/core.xml'));
            $this->assertSame('<document>original text</document>', $zip->getFromName('word/document.xml'));
            $zip->addFromString('_xmlsignatures/sig1.xml', '<signature/>');
            $zip->close();
            $file->contents = base64_encode(file_get_contents($path));
            $this->assertNull($service->inspect($file, copy: true));
        } finally {
            unlink($path);
        }
    }
}
