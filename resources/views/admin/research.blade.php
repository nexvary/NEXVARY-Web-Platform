@php
    use App\Models\ResearchPublication;
    $ar = app()->isLocale('ar');
    $t = fn ($en, $arabic) => $ar ? $arabic : $en;
    $details = $publication?->details ?? [];
@endphp
<!doctype html>
<html lang="{{ $ar ? 'ar' : 'en' }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $t('Research management', 'إدارة الأبحاث') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-950 text-slate-100">
<main class="mx-auto max-w-5xl space-y-4 p-6 [&_a]:underline [&_form_label]:grid [&_input:not([type=checkbox])]:rounded [&_input:not([type=checkbox])]:bg-slate-800 [&_select]:bg-slate-800 [&_textarea]:bg-slate-800">
    <a href="{{ route('admin.content') }}">{{ $t('Back to content administration', 'العودة إلى إدارة المحتوى') }}</a>
    <h1>{{ $t('Research management', 'إدارة الأبحاث') }}</h1>
    @if (session('research_saved'))<p role="status">{{ $t('Publication saved.', 'تم حفظ المنشور.') }}</p>@endif
    @if ($errors->any())
        <ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <ul>
        @foreach ($entries as $entry)
            <li><a href="{{ route('admin.research', ['edit' => $entry->id]) }}">{{ $entry->title }} · {{ $entry->locale }} · {{ $entry->status }}</a></li>
        @endforeach
    </ul>
    @if ($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}">{{ $t('Previous', 'السابق') }}</a>@endif
    @if ($entries->nextPageUrl())<a href="{{ $entries->nextPageUrl() }}">{{ $t('Next', 'التالي') }}</a>@endif
    <a href="{{ route('admin.research') }}">{{ $t('New draft', 'مسودة جديدة') }}</a>
    <a href="{{ route('admin.research', ['starter' => $ar ? 'ar' : 'en']) }}">{{ $t('Open UAV starter draft', 'فتح مسودة الطيران غير المأهول') }}</a>
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.research.save') }}" class="grid gap-3">
        @csrf
        @if ($publication?->exists)<input type="hidden" name="id" value="{{ $publication->id }}">@endif
        <label>{{ $t('Title', 'العنوان') }} <input name="title" required maxlength="200" value="{{ old('title', $publication?->title) }}"></label>
        <label>{{ $t('URL slug (use the same slug for translations)', 'معرّف الرابط (استخدم نفس المعرّف للترجمات)') }} <input dir="ltr" name="slug" required maxlength="120" value="{{ old('slug', $publication?->slug) }}"></label>
        <label>{{ $t('Language', 'اللغة') }}
            <select name="locale">@foreach (['en' => 'English', 'ar' => 'العربية'] as $key => $label)
                <option value="{{ $key }}" @selected(old('locale', $publication?->locale) === $key)>{{ $label }}</option>
            @endforeach</select>
        </label>
        <label>{{ $t('Category', 'الفئة') }}
            <select name="category">@foreach (ResearchPublication::CATEGORIES as $key => $labels)
                <option value="{{ $key }}" @selected(old('category', $publication?->category) === $key)>{{ $labels[$ar ? 1 : 0] }}</option>
            @endforeach</select>
        </label>
        <label>{{ $t('Status', 'الحالة') }}
            <select name="status">@foreach (['draft'=>['Draft','مسودة'],'published'=>['Published','منشور'],'archived'=>['Archived','مؤرشف']] as $key => $labels)
                <option value="{{ $key }}" @selected(old('status', $publication?->status) === $key)>{{ $labels[$ar ? 1 : 0] }}</option>
            @endforeach</select>
        </label>
        <label><input type="checkbox" name="featured" value="1" @checked(old('featured', $publication?->featured))> {{ $t('Featured', 'مميز') }}</label>
        <label>{{ $t('Executive summary', 'الملخص التنفيذي') }} <textarea required name="summary" maxlength="1200">{{ old('summary', $publication?->summary) }}</textarea></label>
        @foreach (['subtitle'=>['Subtitle','العنوان الفرعي'],'author'=>['Author','المؤلف'],'version'=>['Research version','إصدار البحث'],'verified'=>['Last verified','آخر تحقق']] as $key => $labels)
            <label>{{ $labels[$ar ? 1 : 0] }} <input type="{{ $key === 'verified' ? 'date' : 'text' }}" name="details[{{ $key }}]" value="{{ old('details.'.$key, $details[$key] ?? '') }}"></label>
        @endforeach
        @foreach (ResearchPublication::SECTIONS as $key => $labels)
            <label>{{ $labels[$ar ? 1 : 0] }} <textarea name="details[{{ $key }}]" rows="4">{{ old('details.'.$key, $details[$key] ?? '') }}</textarea></label>
        @endforeach
        <label>{{ $t('HTTPS references, one per line', 'مراجع HTTPS، رابط لكل سطر') }} <textarea name="sources_text" rows="4">{{ old('sources_text', implode("\n", $details['sources'] ?? [])) }}</textarea></label>
        <label>{{ $t('Tags, comma separated', 'الوسوم، مفصولة بفاصلة') }} <input name="tags_text" maxlength="300" value="{{ old('tags_text', implode(', ', $details['tags'] ?? [])) }}"></label>
        <label>{{ $t('Cover image', 'صورة الغلاف') }} <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
        <button>{{ $t('Save', 'حفظ') }}</button>
    </form>
    @if ($publication)
        <section>
            <h2>{{ $t('Private preview', 'معاينة خاصة') }}</h2>
            <h3>{{ $publication->title }}</h3><p>{{ $publication->summary }}</p>
            @foreach (ResearchPublication::SECTIONS as $key => $labels)
                @if (filled($details[$key] ?? null))
                    <h4>{{ $labels[$ar ? 1 : 0] }}</h4><p>{!! nl2br(e($details[$key])) !!}</p>
                @endif
            @endforeach
        </section>
    @endif
</main>
</body>
</html>
