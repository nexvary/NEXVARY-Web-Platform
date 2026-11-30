<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MailAttachment extends Model
{
    public const MAX_KIB = 2048;

    public const MAX_COUNT = 10;

    public const FILE_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ];

    protected $fillable = ['name', 'media_type', 'size', 'contents'];

    protected $hidden = ['contents'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'contents' => 'encrypted'];
    }
}
