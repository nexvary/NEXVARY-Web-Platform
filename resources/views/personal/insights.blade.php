<details id="analytics"><summary>{{ $t('Page views · last 30 days','مشاهدات الصفحات خلال 30 يومًا') }}</summary>
<p>{{ $t('Counts successful guest requests, including repeat views. No IP addresses or search terms are stored.','تُحتسب طلبات الضيوف الناجحة بما فيها الزيارات المتكررة، دون تسجيل عناوين الإنترنت أو كلمات البحث في هذا التقرير.') }}</p>
@foreach(Illuminate\Support\Facades\DB::table('personal_views')->where('day','>=',today()->subDays(29)->toDateString())->selectRaw('section,locale,sum(views) as total')->groupBy('section','locale')->orderByDesc('total')->get() as $row)
<div class="record">{{ $nav[$row->section]??$row->section }} · {{ strtoupper($row->locale) }} <b>{{ $row->total }}</b></div>
@endforeach
</details>
<details id="languages"><summary>{{ $t('Translation coverage','اكتمال الترجمة') }}</summary>
<p>{{ $t('Percentage of populated fields with both language variants. This does not judge translation quality.','نسبة الحقول المدخلة التي لها قيمة في اللغتين. لا يقيس هذا التقرير جودة الترجمة.') }}</p>
@foreach($groups as $key=>$group)
@php
$fields=array_flip(App\Support\PersonalCatalog::fields($group->first()['kind']));
$en=array_filter(array_intersect_key($group->get('en',[]),$fields));
$arabic=array_filter(array_intersect_key($group->get('ar',[]),$fields));
$ratio=round(100*count(array_intersect_key($en,$arabic))/max(1,count($en+$arabic)));
@endphp
<a href="{{ $prefix }}?edit={{ $key }}#edit" class="record">{{ $group->first()['title'] }} · {{ $ratio }}%</a>
@endforeach
</details>
<details id="updates" @if(session('channelStatus') || $errors->has('version')) open @endif><summary>{{ $t('Updates and runtime','التحديثات وبيئة التشغيل') }}</summary>
@include('personal.updates')
<p>Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }} · {{ config('database.default') }}</p>
<p>{{ $t('Only install a reviewed personal bundle. Verify its SHA-256 and restore a backup in staging before switching releases.','استخدم حزمة شخصية تمت مراجعتها. تحقّق من البصمة واختبر الاستعادة في بيئة معزولة قبل التحديث.') }}</p>
<a href="https://github.com/nexvary/NEXVARY-Web-Platform/blob/feature/me-nexvary-personal-portfolio/docs/personal-site/DEPLOYMENT.md">{{ $t('Update and rollback guide','دليل التحديث والتراجع') }} ↗</a>
</details>
