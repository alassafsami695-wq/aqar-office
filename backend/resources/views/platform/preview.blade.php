@if(config('platform.main'))
<a target="_blank" rel="noopener" href="https://{{ config('platform.main') }}/preview/{{ $value }}">معاينة مباشرة @svg('heroicon-o-arrow-up-left')</a>
@else
<a target="_blank" rel="noopener" href="/platform/{{ $value }}.webp">تكبير الصورة @svg('heroicon-o-arrow-up-left')</a>
@endif
