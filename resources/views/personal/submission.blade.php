<article>
<h1>{{ $t('Submit a draft','تقديم مسودة للمراجعة') }}</h1>
@if(session('saved'))<p role="status">{{ $t('Submitted for owner review','أُرسلت للمراجعة') }}</p>@endif
<form method="post" class="grid" action="{{ route('admin.dashboard') }}/submit">@csrf
<label>{{ $t('Type','النوع') }}<select name="kind">@foreach(['research','projects','achievements'] as $k)<option value="{{ $k }}">{{ config("portfolio.types.$k.".(int)$ar) }}</option>@endforeach</select></label>
<label>{{ $t('Language','اللغة') }}<select name="locale"><option value="en">English</option><option value="ar">العربية</option></select></label>
@foreach(['title','summary','body'] as $field)<label class="wide">{{ $t(ucfirst($field),config('personal-fields.'.$field)) }}<textarea name="{{ $field }}" @required($field!=='body')>{{ old($field) }}</textarea></label>@endforeach
<button>{{ $t('Submit','تقديم') }}</button></form>
<form method="post" action="{{ route('logout') }}">@csrf<button>{{ $t('Sign out','خروج') }}</button></form>
</article>
