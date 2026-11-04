@extends('public.layout')

@section('title', app()->getLocale() === 'ar' ? 'الشروط | NEXVARY' : 'Terms | NEXVARY')
@section('description', app()->getLocale() === 'ar' ? 'الشروط العامة لاستخدام موقع NEXVARY والمحتوى والمنتجات المنشورة.' : 'General terms for use of the NEXVARY website, public content and published product information.')
@section('canonical', 'https://nexvary.com/terms')

@section('content')
@php($ar = app()->getLocale() === 'ar')
<main id="main-content" class="nx-section nx-page-body">
    <div class="nx-section-title">@include('public.icon', ['icon'=>'document'])<p>{{ __($ar ? 'الشروط' : 'TERMS') }}</p><h1>{{ __($ar ? 'شروط الاستخدام' : 'Terms of Use') }}</h1><p class="nx-lead">{{ __($ar ? 'شروط عامة لاستخدام الموقع ومعلومات المنتجات المنشورة.' : 'General conditions for use of the website and published product information.') }}</p></div>
    <div class="nx-ssr-copy">
        @if($ar)
            <p>{{ __('المحتوى العام في NEXVARY مخصص للمعلومات والتعريف بالمنتجات والخدمات. حالة كل مشروع — مثل Available أو Beta أو Private Preview أو Internal — هي التي تحدد مستوى توفره، ولا يعني ظهوره في الموقع وجود حق تلقائي في التنزيل أو الوصول.') }}</p>
            <p>{{ __('لا يجوز استخدام الموقع أو الأدوات العامة في نشاط غير قانوني أو في محاولة للوصول غير المصرح به إلى أنظمة أو بيانات. الروابط والإصدارات والملفات الرسمية يجب الحصول عليها من قنوات NEXVARY المنشورة.') }}</p>
            <p>الرسومات المعمارية تصورات فنية وليست دليلًا على مقر أو فريق فعلي. عرض اسم جهة تقنية أو رابطها لا يعني شراكة أو اعتمادًا منها. لا ينشئ استخدام الموقع وحده عقدًا لتقديم خدمات أو ضمانًا لنتائج منتج.</p><p>{{ __('قد تتغير خصائص المنتجات وحالة التوفر مع تطور الإصدارات. تواصل عبر info@nexvary.com للأسئلة المتعلقة بشروط الوصول إلى منتج محدد.') }}</p>
        @else
            <p>{{ __('Public NEXVARY content is provided for product, service and technical information. A project\'s stated lifecycle — such as Available, Beta, Private Preview or Internal — determines its availability; appearing on the website does not create an automatic right to download or access a product.') }}</p>
            <p>{{ __('The website and public tools must not be used for unlawful activity or unauthorized access to systems or data. Official releases, links and packages should be obtained through published NEXVARY channels.') }}</p>
            <p>{{ __('Architectural illustrations are concepts, not evidence of physical offices or staff. Mentioning or linking to a technology provider does not imply partnership or endorsement. Website use alone does not establish a service contract or guarantee product outcomes.') }}</p><p>{{ __('Product capabilities and availability may change as releases evolve. Questions about access terms for a specific product can be sent to info@nexvary.com.') }}</p>
        @endif
    </div>
</main>
@endsection
