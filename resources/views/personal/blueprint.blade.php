<svg viewBox="0 0 395 210" class="blueprint" role="img" aria-label="{{ $t('Illustrative reactor concept','تصوّر توضيحي لمفاعل') }}" dir="ltr">
<defs><radialGradient id="glow"><stop stop-color="#fff8ce"/><stop offset=".32" stop-color="#ffb331"/><stop offset="1" stop-color="#b86900" stop-opacity="0"/></radialGradient></defs>
<g fill="none" stroke="#dec38c" stroke-width=".9">
@foreach([0,4,9] as $i)<path d="M{{80+$i}} 190 V64 A{{54-$i}} {{54-$i}} 0 0 1 {{188-$i}} 64 V190 Z"/>@endforeach
<path d="M6 192H237V183H6Z M80 183H25V134H55V69H80M80 130H44V90H75M190 163H210V91H195M108 83H53V145H22V181M135 12V1M120 32V7H146V32M82 65H184M102 190V78H165V190"/>
<rect x="109" y="71" width="48" height="99" rx="20"/><ellipse cx="133" cy="130" rx="40" ry="47" fill="url(#glow)" stroke="none"/>
@for($i=0;$i<12;$i++)<path d="M{{116+$i*3}} 45 v115 M{{80+$i*10}} 176 v16 M{{25+$i*4}} 154 v28"/>@endfor
@foreach([74,78,84,145,148,171] as $y)<rect x="104" y="{{ $y }}" width="58" height="4" rx="2"/>@endforeach
@foreach(['Containment','Reactor Vessel','Reactor Core','Control Rods','Primary Coolant Loop','Heat Exchanger'] as $i=>$label)
<path d="M{{ 176-$i*6 }} {{ 80+$i*15 }}H226L255 {{ 72+$i*21 }}H271"/>
<text direction="ltr" x="276" y="{{ 75+$i*21 }}" font-size="10" fill="#f5f0e7" stroke="none">{{ $t($label,['الاحتواء','وعاء المفاعل','قلب المفاعل','قضبان التحكم','دورة التبريد','المبادل الحراري'][$i]) }}</text>
@endforeach
</g><text direction="ltr" x="239" y="36" fill="#efcf86" font-size="15">{{ $t('Nuclear Reactor','مفاعل نووي') }}</text><text direction="ltr" x="239" y="52" fill="#efcf86" font-size="12">{{ $t('(Illustrative concept)','(تصور توضيحي)') }}</text>
</svg>
