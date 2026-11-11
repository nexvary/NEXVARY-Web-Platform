@extends('white-label.owner-layout', ['module' => 'schema'])
@section('owner-content')
@php($ar = $locale === 'ar')
<p>{{ $ar?'بيانات Organization تولد تلقائيًا من هوية الشركة. اختر نوعًا يمثل محتوى حقيقيًا في الصفحة، ثم أكمل الحقول الخاصة به. المعلومات المحفوظة ستظهر للزائر أيضًا.':'Organization data comes from company identity. Select a type that represents real page content, then complete its fields. Saved information is also visible to visitors.' }}</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form class="panel wide" method="post" action="{{ route('admin.white-label.schema.save') }}">@csrf
<h2><img class="card-icon" src="/assets/admin/icons/structured.svg" width="30" height="30" alt="">{{ $ar?'إعداد بيانات الصفحة':'Page metadata setup' }}</h2>
<fieldset><legend>{{ $ar?'الصفحة واللغة والنوع':'Page, language and type' }}</legend><div class="form-grid">
<label>{{ $ar?'الصفحة':'Page' }}<select name="path">@foreach(\App\Support\Brand::paths() as $path=>$labels)<option value="{{ $path }}">{{ $labels[$ar?1:0] }}</option>@endforeach</select></label>
<label>{{ $ar?'لغة المحتوى':'Content language' }}<select name="locale">@foreach(\App\Support\PublicLocales::labels() as $code=>$label)<option value="{{ $code }}" @selected($code===$locale)>{{ $label }}</option>@endforeach</select></label>
<label class="full">{{ $ar?'نوع البيانات':'Data type' }}<select name="type">@foreach(\App\Services\WhiteLabel\StructuredData::TYPES as $type)<option>{{ $type }}</option>@endforeach<option value="remove">{{ $ar?'حذف البيانات الإضافية':'Remove additional data' }}</option></select></label>
</div></fieldset>
<div class="form-grid">
<fieldset><legend>{{ $ar?'الاسم والوصف':'Name and description' }}</legend>
<label>{{ $ar?'الاسم أو العنوان':'Name or headline' }}<input name="name" maxlength="160" value="{{ old('name') }}"></label><label>{{ $ar?'الوصف':'Description' }}<textarea name="description" maxlength="1000">{{ old('description') }}</textarea></label><p>{{ $ar?'للنشاط المحلي أو التطبيق أو المنتج أو المقال.':'For a local business, application, product or article.' }}</p></fieldset>
<fieldset><legend>{{ $ar?'عنوان النشاط المحلي':'Local business address' }}</legend>
<label>{{ $ar?'عنوان الشارع':'Street address' }}<input name="address" maxlength="300" value="{{ old('address') }}"></label><label>{{ $ar?'المدينة':'City' }}<input name="city" maxlength="100" value="{{ old('city') }}"></label><label>{{ $ar?'رمز الدولة من حرفين':'Two-letter country code' }}<input name="country" maxlength="2" value="{{ old('country') }}" placeholder="EG"></label></fieldset>
<fieldset><legend>{{ $ar?'بيانات التطبيق':'Application details' }}</legend><label>{{ $ar?'تصنيف التطبيق':'Application category' }}<select name="category"><option value="">{{ $ar?'غير محدد':'Not specified' }}</option>@foreach(['BusinessApplication','DeveloperApplication','SecurityApplication','EducationalApplication','UtilitiesApplication'] as $category)<option>{{ $category }}</option>@endforeach</select></label><label>{{ $ar?'نظام التشغيل':'Operating system' }}<input name="operating_system" maxlength="100" value="{{ old('operating_system') }}"></label></fieldset>
<fieldset><legend>{{ $ar?'بيانات المقال':'Article details' }}</legend><label>{{ $ar?'اسم الكاتب':'Author name' }}<input name="author" maxlength="160" value="{{ old('author') }}"></label><label>{{ $ar?'تاريخ النشر':'Publication date' }}<input type="date" name="published" value="{{ old('published') }}"></label></fieldset>
</div>
<fieldset><legend>{{ $ar?'الأسئلة الشائعة — ثلاثة كحد أقصى':'Frequently asked questions — up to three' }}</legend>
@for($i=0;$i<3;$i++)<div class="form-grid"><label>{{ $ar?'السؤال':'Question' }} {{ $i+1 }}<input name="faq[{{ $i }}][question]" maxlength="300" value="{{ old('faq.'.$i.'.question') }}"></label><label>{{ $ar?'الإجابة':'Answer' }} {{ $i+1 }}<textarea name="faq[{{ $i }}][answer]" maxlength="2000">{{ old('faq.'.$i.'.answer') }}</textarea></label></div>@endfor
</fieldset>
<label><input type="checkbox" name="truthful" value="1" required>{{ $ar?'أؤكد أن البيانات صحيحة وتمثل محتوى الصفحة؛ ستظهر المعلومات المحفوظة للزائر.':'I confirm the data is accurate and represents the page; saved information will be visible to visitors.' }}</label>
<div class="action-bar"><button class="button"><img src="/assets/admin/icons/verified.svg" width="23" height="23" alt="">{{ $ar?'حفظ بيانات الصفحة':'Save page metadata' }}</button></div>
<p class="help-note">{{ $ar?'هذا تحقق حقول أساسي، وليس تحققًا كاملًا من schema.org أو ضمانًا لنتائج Google المنسقة.':'Field validation is not full schema.org validation or a guarantee of Google rich results.' }}</p>
</form>
@endsection
