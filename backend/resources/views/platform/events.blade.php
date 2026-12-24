@forelse($items as $event)
@php($kind = explode(' ', $event->action)[0])
<div class="event">
<span class="tile {{ $kind==='payment'?'mint':'gray' }}">@svg('heroicon-o-'.($kind==='payment'?'banknotes':'clock'))</span>
<div><b>{{ $actions[$kind] ?? $event->action }}</b>
<small dir="ltr">{{ $event->domain }}</small>
@if($full)<small dir="ltr">{{ $event->operator }} · {{ $event->action }}</small>@endif
</div>
<div class="end">@if($event->amount !== null)<b dir="ltr">{{ number_format($event->amount,2) }} {{ $event->currency }}</b>@endif
<small dir="ltr">{{ $event->created_at }}</small></div>
</div>
@empty
<div class="empty">@svg('heroicon-o-clipboard-document-list') لا توجد سجلات حتى الآن</div>
@endforelse
@if($full)
<div class="row pager">
@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">الأحدث</a>@endif
@if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">الأقدم</a>@endif
</div>
@endif
