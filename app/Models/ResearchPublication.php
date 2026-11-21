<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

final class ResearchPublication extends Model
{
    protected $table = 'content_blocks';

    public const PREFIX = 'research.';

    protected $fillable = ['slug', 'locale', 'category', 'status', 'featured', 'title', 'summary', 'details', 'published_at'];

    public const CATEGORIES = [
        'aviation' => ['Aviation & Aerospace', 'الطيران والفضاء'],
        'uas' => ['Unmanned Aircraft Systems', 'أنظمة الطائرات دون طيار'],
        'sensing' => ['Radar & Sensing Technologies', 'تقنيات الرادار والاستشعار'],
        'ai' => ['Artificial Intelligence & Machine Learning', 'الذكاء الاصطناعي وتعلم الآلة'],
        'vision' => ['Computer Vision', 'الرؤية الحاسوبية'],
        'security' => ['Cybersecurity & Digital Intelligence', 'الأمن السيبراني والاستخبارات الرقمية'],
        'software' => ['Software Engineering & Emerging Technologies', 'هندسة البرمجيات والتقنيات الناشئة'],
        'reports' => ['Research Reports & Technical Publications', 'التقارير البحثية والمنشورات التقنية'],
    ];

    public const SECTIONS = [
        'body' => ['Research content', 'محتوى البحث'],
        'methodology' => ['Methodology', 'المنهجية'],
        'findings' => ['Key findings', 'النتائج الرئيسية'],
        'engineering' => ['Engineering implications', 'الآثار الهندسية'],
        'business' => ['Business implications', 'الآثار التجارية'],
        'limitations' => ['Limitations', 'القيود'],
    ];

    protected static function booted(): void
    {
        self::addGlobalScope('research', fn (Builder $query) => $query->where('key', 'like', self::PREFIX.'%'));
    }

    protected function casts(): array
    {
        return ['body' => 'array', 'is_published' => 'boolean'];
    }

    protected function slug(): Attribute
    {
        return Attribute::make(
            get: fn () => substr((string) $this->key, strlen(self::PREFIX)),
            set: fn (string $value) => ['key' => self::PREFIX.$value],
        );
    }

    protected function category(): Attribute
    {
        return $this->field('category');
    }

    protected function summary(): Attribute
    {
        return $this->field('summary');
    }

    protected function featured(): Attribute
    {
        return $this->field('featured');
    }

    protected function details(): Attribute
    {
        return $this->field('details');
    }

    protected function publishedAt(): Attribute
    {
        return Attribute::make(
            get: fn () => isset($this->body['published_at']) ? Carbon::parse($this->body['published_at']) : null,
            set: fn ($value) => $this->pack('published_at', $value?->toAtomString()),
        );
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->body['status'] ?? 'draft',
            set: fn (string $value) => [...$this->pack('status', $value), 'is_published' => $value === 'published'],
        );
    }

    private function field(string $key): Attribute
    {
        return Attribute::make(
            get: fn () => $this->body[$key] ?? null,
            set: fn ($value) => $this->pack($key, $value),
        );
    }

    private function pack(string $key, mixed $value): array
    {
        return ['body' => json_encode([...($this->body ?? []), $key => $value], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)];
    }

    public static function corporate(): bool
    {
        return ! config('white-label.enabled', false);
    }

    public static function visible(): Builder
    {
        return self::query()->where('is_published', true);
    }
}
