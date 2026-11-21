<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (config('white-label.enabled', false)) {
            return;
        }

        $sources = [
            'https://www.faa.gov/uas/getting_started/remote_id',
            'https://www.easa.europa.eu/en/domains/air-traffic-management/u-space',
            'https://docs.px4.io/v1.16/en/simulation/',
        ];

        $drafts = [
            'en' => [
                'title' => 'The Future of Unmanned Aviation: Global UAV Technologies and Emerging Trends, 2024–2026',
                'summary' => 'Editorial draft on civilian unmanned aviation. It examines industrial use cases, simulation, airspace integration and evidence needed to validate autonomy and sensing claims.',
                'body' => 'Infrastructure inspection, environmental observation and mapping provide distinct evaluation cases. Compare computer vision under changing light and weather, and document the limits of sensor data. Treat navigation and AI as research subjects with explicit human-oversight and safety requirements.',
                'methodology' => 'Initial review on 2026-11-21: FAA Remote ID guidance, EASA U-space overview and PX4 v1.16 simulation documentation. Verify dated regulatory texts and add ICAO, NASA, peer-reviewed sensing research, ArduPilot, ROS 2 and NVIDIA Jetson documentation before editorial approval.',
                'findings' => 'FAA guidance ties Remote ID obligations to registration, subject to applicable exceptions. EASA describes designated U-space airspace based on risk assessment. PX4 documents software-in-the-loop and hardware-in-the-loop simulation.',
                'engineering' => 'For AeroRadar, evaluate synthetic scenario replay and the visualization of incomplete observations. Compare simulation reproducibility before investigating GPU acceleration, and identify separate validation needs for real-world use.',
                'business' => 'Evaluate inspection and training workflows against customer requirements and regulatory obligations. Collect primary evidence before drawing conclusions on cost or adoption.',
                'limitations' => 'Preliminary review. No claim of flight approval, measured performance, live operational capability, global regulatory coverage or commercial readiness.',
            ],
            'ar' => [
                'title' => 'مستقبل الطيران غير المأهول: تقنيات الطائرات دون طيار والاتجاهات الناشئة عالميًا، 2024–2026',
                'summary' => 'مسودة تحريرية عن الاستخدامات المدنية والصناعية للطائرات دون طيار والمحاكاة وإدماج المجال الجوي.',
                'body' => 'تقارن الدراسة احتياجات فحص البنية التحتية والرصد البيئي وإعداد الخرائط. يقيّم محور الرؤية الحاسوبية أثر الإضاءة والطقس في جودة النتائج وحدود الاستشعار.',
                'methodology' => 'مراجعة أولية بتاريخ 2026-11-21 لإرشادات FAA ومادة EASA عن U-space ووثائق محاكاة PX4. تنتظر المسودة التحقق من المصادر التنظيمية والأبحاث المحكمة ووثائق ArduPilot وROS 2 وNVIDIA Jetson.',
                'findings' => 'تشرح FAA متطلبات التعريف عن بعد. وتصف EASA تعيين المجال الجوي وفق تقييم المخاطر. وتوثق PX4 المحاكاة البرمجية والمحاكاة باستخدام العتاد.',
                'engineering' => 'يدرس AeroRadar إعادة تشغيل سيناريوهات اصطناعية وعرض الملاحظات غير المكتملة لأغراض التدريب والبحث.',
                'business' => 'تقييم الاستخدامات المقترحة وفق متطلبات العملاء والتنظيم والأدلة المتاحة.',
                'limitations' => 'مسودة أولية بانتظار المراجعة الكاملة. لا تستند إلى قياسات أداء أو موافقات تشغيل.',
            ],
        ];

        foreach ($drafts as $locale => $draft) {
            DB::table('research_publications')->insert([
                'slug' => 'future-of-unmanned-aviation', 'locale' => $locale, 'category' => 'uas', 'status' => 'draft',
                'title' => $draft['title'], 'summary' => $draft['summary'],
                'details' => json_encode([
                    ...array_diff_key($draft, array_flip(['title', 'summary'])),
                    'sources' => $sources, 'author' => 'Nexvary Research', 'version' => '0.1',
                    'tags' => ['UAS', 'simulation'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // The preceding schema migration owns the table and its rollback.
    }
};
