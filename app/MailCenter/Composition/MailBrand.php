<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDraft;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class MailBrand
{
    public const FONTS = ['Arial', 'Georgia', 'Verdana'];

    public const LAYOUTS = ['letter', 'card', 'banner'];

    public const SLOTS = ['logo', 'seal'];

    public function __construct(private readonly AttachmentMetadata $metadata) {}

    public function forDraft(MailAccount $account, MailDraft $draft): ?array
    {
        return $draft->body_format === MailDraft::RICH_TEXT && StandaloneModules::enabled('rich_templates') ? $account->mail_brand : null;
    }

    public function image(string $slot, UploadedFile $upload): array
    {
        $bytes = $upload->getContent();
        $size = @getimagesizefromstring($bytes);
        $mime = $size['mime'] ?? '';
        if (! in_array($mime, ['image/png', 'image/jpeg'], true) || $size[0] > 800 || $size[1] > 800) {
            throw ValidationException::withMessages([$slot => __('mail_center.brand_invalid_image')]);
        }

        $file = new MailAttachment(['media_type' => $mime, 'contents' => base64_encode($bytes)]);
        $clean = $this->metadata->inspect($file, copy: true);
        if ($clean === null) {
            throw ValidationException::withMessages([$slot => __('mail_center.brand_invalid_image')]);
        }

        return [
            'name' => $slot.'.'.MailAttachment::FILE_TYPES[$mime],
            'contentType' => $mime,
            'contentBytes' => base64_encode($clean['copy']),
            'contentId' => bin2hex(random_bytes(12)).'@inline.invalid',
        ];
    }

    public function html(array $brand, string $html): string
    {
        $color = $brand['color'];
        $font = $brand['font'];
        $header = '<strong>'.e($brand['label']).'</strong>';
        if (isset($brand['assets']['logo'])) {
            $header = $this->inlineImage($brand['assets']['logo'], 112).'<br>'.$header;
        }
        $seal = isset($brand['assets']['seal']) ? '<p>'.$this->inlineImage($brand['assets']['seal'], 72).'</p>' : '';
        $html = '<div dir="auto">'.$html.$seal.'</div>';

        return match ($brand['layout']) {
            'banner' => '<table role="presentation" width="100%" cellspacing="0" cellpadding="16" style="font-family:'.$font.'"><tr><td bgcolor="#f0f3f7" style="border-bottom:5px solid '.$color.'">'.$header.'</td></tr><tr><td>'.$html.'</td></tr></table>',
            'card' => '<table role="presentation" width="100%" cellspacing="0" cellpadding="16" style="font-family:'.$font.';border:2px solid '.$color.'"><tr><td>'.$header.'</td></tr><tr><td>'.$html.'</td></tr></table>',
            default => '<div style="font-family:'.$font.'"><div style="border-inline-start:5px solid '.$color.';padding:8px">'.$header.'</div>'.$html.'</div>',
        };
    }

    private function inlineImage(array $asset, int $width): string
    {
        return '<img src="cid:'.e($asset['contentId']).'" width="'.$width.'" alt="">';
    }
}
