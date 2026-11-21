<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BusinessBundle;
use App\Models\BusinessService;
use Illuminate\Database\Seeder;

final class BusinessServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'slug' => 'business-name-research',
                'name_en' => 'Business Name & Domain Research',
                'name_ar' => 'بحث اسم العمل والدومين',
                'short_description_en' => 'Initial name availability search in Wyoming and a domain name search.',
                'short_description_ar' => 'بحث أولي في توافر الاسم في وايومنغ وبحث عن دومين متاح.',
                'scope_en' => 'Wyoming company name availability search; domain name availability search for up to three suggested names; availability report delivered to customer.',
                'scope_ar' => 'بحث توافر اسم الشركة في وايومنغ؛ بحث توافر الدومين لثلاثة أسماء مقترحة؛ تقرير التوافر يُسلَّم للعميل.',
                'exclusions_en' => 'Trademark search; legal name advice; domain purchase.',
                'exclusions_ar' => 'بحث العلامة التجارية؛ المشورة القانونية بشأن الأسماء؛ شراء الدومين.',
                'category' => 'formation',
                'available' => true,
                'purchasable' => true,
                'quote_only' => false,
                'price_usd' => '29.00',
                'third_party_fee_usd' => null,
                'fee_note_en' => 'No third-party fees. This is a research-only service.',
                'fee_note_ar' => 'لا رسوم جهات خارجية. هذه خدمة بحثية فقط.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'wyoming-company-formation',
                'name_en' => 'Wyoming Company Formation',
                'name_ar' => 'تأسيس شركة في وايومنغ',
                'short_description_en' => 'Administrative assistance to form an LLC or Corporation in Wyoming.',
                'short_description_ar' => 'مساعدة إدارية لتأسيس شركة LLC أو Corporation في وايومنغ.',
                'scope_en' => 'Company name availability check; entity type workflow (LLC or Corporation); data collection; registered agent coordination; Articles preparation; state filing; delivery of formation document.',
                'scope_ar' => 'التحقق من توافر الاسم؛ اختيار نوع الكيان؛ جمع البيانات؛ تنسيق الوكيل المسجّل؛ تحضير وثيقة التأسيس؛ تقديمها للولاية؛ تسليم الوثيقة الرسمية.',
                'exclusions_en' => 'Wyoming state filing fee (paid separately); registered agent annual fee after the first year; legal or tax advice.',
                'exclusions_ar' => 'رسوم ولاية وايومنغ (تُدفع بشكل منفصل)؛ رسوم الوكيل المسجّل السنوية بعد السنة الأولى؛ المشورة القانونية أو الضريبية.',
                'category' => 'formation',
                'available' => true,
                'purchasable' => true,
                'quote_only' => false,
                'price_usd' => '300.00',
                'third_party_fee_usd' => '130.00',
                'fee_note_en' => 'Third-party fees: ~$100 Wyoming state filing fee + ~$30 first-year registered agent. Exact amounts confirmed before you pay.',
                'fee_note_ar' => 'رسوم جهات خارجية: ~100 دولار رسوم ولاية وايومنغ + ~30 دولار وكيل مسجّل للسنة الأولى. المبالغ الدقيقة تُؤكَّد قبل الدفع.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'ein-application-assistance',
                'name_en' => 'EIN Application Assistance',
                'name_ar' => 'مساعدة التقدم لرقم EIN',
                'short_description_en' => 'Administrative assistance with EIN (Employer Identification Number) application to the IRS.',
                'short_description_ar' => 'مساعدة إدارية في التقدم للحصول على رقم EIN من دائرة الإيرادات الداخلية.',
                'scope_en' => 'SS-4 form preparation; customer authorization; IRS submission through permitted procedure; delivery of EIN confirmation.',
                'scope_ar' => 'تجهيز نموذج SS-4؛ تفويض العميل؛ تقديم الطلب لدى IRS؛ تسليم تأكيد رقم EIN.',
                'exclusions_en' => 'No IRS fee is charged for EIN issuance. Nexvary fee is for administrative assistance only.',
                'exclusions_ar' => 'لا تفرض IRS رسومًا على إصدار رقم EIN. رسوم نيكسفاري للمساعدة الإدارية فقط.',
                'category' => 'formation',
                'available' => true,
                'purchasable' => true,
                'quote_only' => false,
                'price_usd' => '79.00',
                'third_party_fee_usd' => null,
                'fee_note_en' => 'The IRS does not charge a fee to issue an EIN.',
                'fee_note_ar' => 'لا تفرض IRS رسومًا على إصدار رقم EIN.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'domain-dns-hosting-setup',
                'name_en' => 'Domain, DNS & Hosting Setup',
                'name_ar' => 'إعداد الدومين وDNS والاستضافة',
                'short_description_en' => 'Connect your domain to hosting, configure DNS records, and install a free SSL certificate.',
                'short_description_ar' => 'ربط الدومين بالاستضافة وضبط DNS وتفعيل HTTPS بشهادة SSL.',
                'scope_en' => 'Domain-to-hosting connection; DNS record configuration; free SSL certificate installation (where hosting provider supports it); HTTPS verification.',
                'scope_ar' => 'ربط الدومين بالاستضافة؛ ضبط سجلات DNS؛ تثبيت شهادة SSL مجانية (حيثما تدعمها الاستضافة)؛ التحقق من تفعيل HTTPS.',
                'exclusions_en' => 'Domain registration; hosting subscription; paid SSL certificates; third-party DNS fees.',
                'exclusions_ar' => 'تسجيل الدومين؛ اشتراك الاستضافة؛ شهادات SSL المدفوعة؛ رسوم DNS الخارجية.',
                'category' => 'digital',
                'available' => true,
                'purchasable' => true,
                'quote_only' => false,
                'price_usd' => '39.00',
                'third_party_fee_usd' => null,
                'fee_note_en' => 'Domain and hosting purchases are paid separately to the respective providers.',
                'fee_note_ar' => 'تُدفع تكاليف الدومين والاستضافة بشكل منفصل للمزودين المعنيين.',
                'sort_order' => 4,
            ],
            [
                'slug' => 'siteos-standard',
                'name_en' => 'SiteOS Standard',
                'name_ar' => 'SiteOS Standard',
                'short_description_en' => 'One production SiteOS license. Self-installation. 12 months of eligible updates.',
                'short_description_ar' => 'ترخيص إنتاج SiteOS واحد. تثبيت ذاتي. تحديثات لمدة 12 شهرًا.',
                'scope_en' => 'One production license key; 12 months of update eligibility; installation guide; self-installation by customer.',
                'scope_ar' => 'مفتاح ترخيص إنتاج واحد؛ استحقاق تحديثات لمدة 12 شهرًا؛ دليل التثبيت؛ التثبيت من قِبل العميل.',
                'exclusions_en' => 'No installation assistance. No individual support sessions.',
                'exclusions_ar' => 'لا تشمل مساعدة في التثبيت. لا جلسات دعم فردية.',
                'category' => 'digital',
                'available' => true,
                'purchasable' => true,
                'quote_only' => false,
                'price_usd' => '49.00',
                'third_party_fee_usd' => null,
                'fee_note_en' => null,
                'fee_note_ar' => null,
                'sort_order' => 5,
            ],
            [
                'slug' => 'siteos-assisted',
                'name_en' => 'SiteOS Assisted',
                'name_ar' => 'SiteOS Assisted',
                'short_description_en' => 'SiteOS Standard plus one installation on compatible hosting and two 30-min support sessions.',
                'short_description_ar' => 'SiteOS Standard مع تثبيت واحد على استضافة متوافقة وجلستا دعم بمدة 30 دقيقة.',
                'scope_en' => 'Everything in SiteOS Standard; one installation on compatible cPanel or VPS hosting; initial configuration; two 30-minute support sessions within 30 days of installation.',
                'scope_ar' => 'كل ما في SiteOS Standard؛ تثبيت واحد على استضافة cPanel أو VPS متوافقة؛ إعداد أولي؛ جلستا دعم بمدة 30 دقيقة كل منهما خلال 30 يومًا من التثبيت.',
                'exclusions_en' => 'Custom website design; additional development; hosting not provided.',
                'exclusions_ar' => 'تصميم موقع مخصص؛ تطوير إضافي؛ لا تشمل الاستضافة.',
                'category' => 'digital',
                'available' => true,
                'purchasable' => true,
                'quote_only' => false,
                'price_usd' => '99.00',
                'third_party_fee_usd' => null,
                'fee_note_en' => null,
                'fee_note_ar' => null,
                'sort_order' => 6,
            ],
        ];

        foreach ($services as $data) {
            BusinessService::updateOrCreate(['slug' => $data['slug']], $data);
        }

        // Complete Bundle — price NOT approved; shows "Request a Quote" publicly
        $bundle = BusinessBundle::updateOrCreate(
            ['slug' => 'complete-bundle'],
            [
                'name_en' => 'Complete Business Launch Bundle',
                'name_ar' => 'باقة إطلاق الأعمال الكاملة',
                'description_en' => 'All services in one guided engagement: company formation, EIN assistance, domain and hosting setup, and SiteOS Assisted.',
                'description_ar' => 'جميع الخدمات في مشاركة واحدة موجّهة: تأسيس الشركة، مساعدة EIN، إعداد الدومين والاستضافة، وSiteOS Assisted.',
                'active' => true,
                'featured' => true,
                'price_approved' => false,
                'bundle_price_usd' => null,
                'sort_order' => 1,
            ]
        );

        // Attach services to bundle
        $bundleServices = BusinessService::whereIn('slug', [
            'wyoming-company-formation',
            'ein-application-assistance',
            'domain-dns-hosting-setup',
            'siteos-assisted',
        ])->pluck('id');

        $sync = [];
        foreach ($bundleServices as $i => $serviceId) {
            $sync[$serviceId] = ['included' => true, 'sort_order' => $i + 1];
        }
        $bundle->services()->sync($sync);

        $this->command->info('Business Launch service catalog seeded (' . count($services) . ' services, 1 bundle).');
        $this->command->warn('NOTE: Bundle price NOT approved. Set price_approved=true in admin to publish bundle price.');
    }
}
