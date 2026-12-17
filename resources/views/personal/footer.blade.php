<footer class="endbar">
<a href="/">{{ $site['brand']??$name }}</a>
@foreach($menu as $key)<a href="{{ $key==='home'?'/':'/'.$key }}">{{ $nav[$key] }}</a>@endforeach
<a href="https://github.com/nexvary">@include('personal.mark',['mark'=>'git-branch']) GitHub</a>
@foreach($rows->where('kind','profiles')->where('featured',true) as $profile)
<a href="{{ $profile['url']??$path($profile) }}">{{ $profile['title'] }}</a>
@endforeach
<a href="/contact">@include('personal.mark',['mark'=>$site['icon_contact']??'mail']) {{ $site['contact_label']??'me.nexvary.com' }}</a>
@if(isset($site['footer_title'])||isset($site['footer_text']))<div><strong>{{ $site['footer_title']??'' }}</strong> {{ $site['footer_text']??'' }}</div>@endif
</footer>
