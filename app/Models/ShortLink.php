<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ShortLink extends Model
{
    public const PREFIX = 'redirect.';

    public const LOCALE = 'zxx';

    protected $table = 'content_blocks';

    protected $fillable = ['key', 'locale', 'title', 'body', 'is_published'];

    protected static function booted(): void
    {
        self::addGlobalScope('redirects', fn (Builder $query) => $query
            ->where('key', 'like', self::PREFIX.'%')->where('locale', self::LOCALE));
    }

    protected function casts(): array
    {
        return ['body' => 'array', 'is_published' => 'boolean'];
    }

    public function slug(): string
    {
        return substr($this->key, strlen(self::PREFIX));
    }
}
