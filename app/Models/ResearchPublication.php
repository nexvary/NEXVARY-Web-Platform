<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ResearchPublication extends Model
{
    protected $fillable = ['slug', 'locale', 'category', 'status', 'featured', 'title', 'summary', 'details', 'published_at'];

    public const CATEGORIES = [
        'aviation' => ['Aviation & Aerospace', 'الطيران والفضاء', 'research'],
        'uas' => ['Unmanned Aircraft Systems', 'أنظمة الطائرات دون طيار', 'research'],
        'sensing' => ['Radar & Sensing Technologies', 'تقنيات الرادار والاستشعار', 'research'],
        'ai' => ['Artificial Intelligence & Machine Learning', 'الذكاء الاصطناعي وتعلم الآلة', 'brain'],
        'vision' => ['Computer Vision', 'الرؤية الحاسوبية', 'brain'],
        'security' => ['Cybersecurity & Digital Intelligence', 'الأمن السيبراني والاستخبارات الرقمية', 'shield'],
        'software' => ['Software Engineering & Emerging Technologies', 'هندسة البرمجيات والتقنيات الناشئة', 'code'],
        'reports' => ['Research Reports & Technical Publications', 'التقارير البحثية والمنشورات التقنية', 'research'],
    ];

    public const SECTIONS = [
        'body' => ['Research content', 'محتوى البحث'],
        'methodology' => ['Methodology', 'المنهجية'],
        'findings' => ['Key findings', 'النتائج الرئيسية'],
        'engineering' => ['Engineering implications', 'الآثار الهندسية'],
        'business' => ['Business implications', 'الآثار التجارية'],
        'limitations' => ['Limitations', 'القيود'],
    ];

    protected function casts(): array
    {
        return ['details' => 'array', 'featured' => 'boolean', 'published_at' => 'datetime'];
    }

    public static function corporate(): bool
    {
        return ! config('white-label.enabled', false);
    }

    public static function visible(): Builder
    {
        return self::query()->where('status', 'published')->where('published_at', '<=', now());
    }
}
