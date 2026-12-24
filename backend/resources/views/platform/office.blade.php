<dialog id="office-{{ $a->id }}" aria-label="إدارة المكتب">
<div class="heading"><div><h2>{{ $a->name }}</h2><small dir="ltr">{{ $a->email }}</small></div>
<button class="icon" data-close aria-label="إغلاق">@svg('heroicon-o-x-mark')</button></div>
<div class="stack">
<div class="row"><span class="badge {{ $state }}">{{ $states[$state] }}</span>
<span>{{ $plans[$a->plan] ?? $a->plan }} · {{ $a->expires ?? 'دون انتهاء' }}</span>
<small dir="ltr">{{ $a->database_name }}</small></div>
@if(in_array($a->state,['active','suspended']))
@php($base=app()->environment('local') && $public==='localhost'?'http://localhost:3000':'https://'.$public)
<div class="row"><a href="{{ $base }}" target="_blank" rel="noopener">{{ $public }} @svg('heroicon-o-arrow-up-left')</a>
<a href="{{ $a->mount!==null?'https://'.$a->domain:$base }}/login" target="_blank" rel="noopener">دخول المكتب</a></div>
<form method="post" class="stack">@csrf<input type="hidden" name="domain" value="{{ $a->domain }}">
@include('designs',['selected'=>$a->design])
<button name="action" value="design">حفظ التصميم</button></form>
<details><summary>تجديد الاشتراك</summary>
<form class="stack" method="post">@csrf<input type="hidden" name="domain" value="{{ $a->domain }}">
@include('subscription')<button name="action" value="plan">تجديد الاشتراك</button></form></details>
<details><summary>تسجيل دفعة</summary>
<form class="stack" method="post">@csrf<input type="hidden" name="domain" value="{{ $a->domain }}">
<div class="pair"><label>المبلغ<input type="number" step=".01" min=".01" required name="amount"></label>
<label>العملة<input name="currency" value="USD" required maxlength="3" pattern="[A-Z]{3}"></label></div>
<button name="action" value="payment">تسجيل دفعة</button></form></details>
<form method="post" class="row">@csrf<input type="hidden" name="domain" value="{{ $a->domain }}">
@if($a->state==='active')
@if($state==='active')<button class="secondary" name="action" value="support">دخول الدعم @svg('heroicon-o-arrow-left')</button>@endif
<button class="danger" name="action" value="suspend" data-confirm="سيُحجب الموقع ولوحة المكتب حتى إعادة التفعيل. هل تريد المتابعة؟">إيقاف المكتب</button>
@else<button name="action" value="activate">إعادة تفعيل</button>@endif</form>
@endif
</div></dialog>
