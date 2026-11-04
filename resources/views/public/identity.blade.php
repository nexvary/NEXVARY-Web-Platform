<section class="nc-section nc-identity" aria-labelledby="identity-title"><div><p class="nc-eyebrow">{{ __($ar ? 'الهوية المؤسسية' : 'CORPORATE IDENTITY') }}</p><h2 id="identity-title">Nexvary Inc</h2><p>{{ __($ar ? 'بيانات مؤسسية واضحة وقابلة للمراجعة.' : 'Clear company information, open to review.') }}</p></div><dl>
<div><dt>{{ __($ar ? 'الاسم القانوني المقدّم' : 'Supplied legal name') }}</dt><dd>{{ config('corporate-identity.legal_name') }}</dd></div>
<div><dt>{{ __($ar ? 'جهة التأسيس المقدّمة' : 'Supplied jurisdiction') }}</dt><dd>{{ __($ar ? 'وايومنغ، الولايات المتحدة' : config('corporate-identity.jurisdiction')) }}</dd></div>
<div><dt>{{ __($ar ? 'عام التأسيس' : 'Incorporation year') }}</dt><dd>{{ substr((string) config('corporate-identity.incorporated'), 0, 4) }}</dd></div>
<div><dt>{{ __($ar ? 'البريد الإلكتروني' : 'Contact email') }}</dt><dd><a href="mailto:info@nexvary.com">info@nexvary.com</a></dd></div>
@if(config('corporate-identity.registry_verified'))<div><dt>{{ __($ar ? 'رقم الكيان' : 'Entity ID') }}</dt><dd>{{ config('corporate-identity.entity_id') }}</dd></div>@endif
</dl></section>
