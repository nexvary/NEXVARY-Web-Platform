@php($phone=$site['phone']??'+1 283 207 7007')
<span class="direct">
@if(($site['email_visibility']??'')!=='Hidden')
<a dir="ltr" href="mailto:{{ $site['contact_email']??'founder@nexvary.com' }}">{{ $site['contact_email']??'founder@nexvary.com' }}</a>
@endif
@if(($site['phone_visibility']??'')!=='Hidden')
<a dir="ltr" href="tel:{{ str_replace(' ','',$phone) }}">{{ $phone }}</a>
@endif
</span>
