<dialog id="office-{{ $a->id }}" aria-label="إدارة المكتب">
<div class="heading"><div><h2>{{ $a->name }}</h2><small dir="ltr">{{ $a->email }}</small></div>
<button class="icon" data-close aria-label="إغلاق">@svg('heroicon-o-x-mark')</button></div>
<div class="stack">
<div class="row"><span class="badge {{ $state }}">{{ $states[$state] }}</span>
<span>{{ $plans[$a->plan] ?? $a->plan }} · {{ $a->expires ?? 'دون انتهاء' }}</span>
<small dir="ltr">#{{ $a->id }}</small></div>
@if(in_array($a->state,['active','suspended']))
@php($base=\App\Support\Platform::publicUrl($a))
<div class="row"><a href="?office={{ $a->id }}">صفحة المكتب والمظهر</a>
<a href="{{ $base }}" target="_blank" rel="noopener">عرض الإعلانات @svg('heroicon-o-arrow-up-left')</a>
<a href="{{ config('platform.shared') ? $base : ($a->mount===null ? preg_replace('~/listings$~', '', $base) : 'https://'.$a->domain) }}/login" target="_blank" rel="noopener">دخول موظفي المكتب</a></div>
@if(config('platform.shared'))
<details><summary>تغيير رابط المكتب</summary>
<form method="post" class="stack">@csrf
<input type="hidden" name="domain" value="{{ $a->domain }}">
<label>نوع الرابط<select name="address">
<option value="path" @selected($a->mount!==null)>مسار على {{ config('platform.main') }}</option>
<option value="custom" @selected($a->mount===null)>نطاق مخصص موثّق</option>
</select></label>
<label>المسار<input name="slug" dir="ltr" maxlength="54" value="{{ $a->mount }}"></label>
<label>النطاق المخصص<select name="custom" dir="ltr">
<option value="">اختر نطاقاً موثّقاً</option>
@foreach(config('platform.verified_domains') as $verified)
<option @selected($verified===$a->domain)>{{ $verified }}</option>
@endforeach
</select></label>
<label>كلمة مرور مدير المنصة<input type="password" name="password" autocomplete="current-password" required></label>
<button name="action" value="address" data-confirm="سيتوقف الرابط السابق. هل تريد المتابعة؟">تحديث الرابط</button>
</form></details>
@endif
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
@if($state==='active')
<button class="secondary" name="action" value="invite">إعادة إرسال الدعوة</button>
<button class="secondary" name="action" value="revoke">إلغاء رابط الدعوة</button>
@endif
@if($state==='active')<button class="secondary" name="action" value="support">دخول الدعم @svg('heroicon-o-arrow-left')</button>@endif
<button class="danger" name="action" value="suspend" data-confirm="سيُحجب الموقع ولوحة المكتب حتى إعادة التفعيل. هل تريد المتابعة؟">إيقاف المكتب</button>
@else<button name="action" value="activate">إعادة تفعيل</button>@endif</form>
@endif
</div></dialog>
