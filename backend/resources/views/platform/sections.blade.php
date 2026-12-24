<section class="card" data-view="home"><div class="heading"><h2>آخر النشاطات</h2><a href="#activity">السجل الكامل @svg('heroicon-o-arrow-left')</a></div>
@include('platform.events',['items'=>$recent,'full'=>false])</section>
<section class="card" data-view="activity"><h2>سجل النشاط</h2>@include('platform.events',['items'=>$events,'full'=>true])</section>
<section class="card" data-view="payments">
<h2>المدفوعات المسجّلة</h2>
<div class="row">@foreach($totals as $totalPaid)<div class="notice"><b dir="ltr">{{ number_format($totalPaid->total,2) }} {{ $totalPaid->currency }}</b> · {{ $totalPaid->entries }} دفعات</div>@endforeach</div>
@include('platform.events',['items'=>$payments,'full'=>true])
<a href="#agencies">اختر مكتباً لتسجيل دفعة @svg('heroicon-o-arrow-left')</a></section>
<section data-view="templates" class="stack"><h2>تصاميم المواقع</h2>
<div class="choices">
@foreach($designs as $value=>$label)
<article class="card"><img src="/platform/{{ $value }}.webp" alt="{{ $label }}">
<div class="heading"><h2>{{ $label }}</h2><small>المكاتب · {{ $agencies->where('design',$value)->count() }}</small></div>
@include('platform.preview')</article>
@endforeach
</div><a href="#agencies">اختر مكتباً لتغيير تصميمه @svg('heroicon-o-arrow-left')</a></section>
<section data-view="domains" class="card stack">
<h2>تسجيل نطاق لمدة سنة عبر Namecheap</h2>
<p>{{ config('platform.live')?'الشراء الفعلي مفعّل':'الوضع التجريبي · لا يتم خصم أي رسوم' }}</p>
<form method="post" class="stack">@csrf
<div class="pair"><label>النطاق<input name="domain" dir="ltr" required placeholder="example.com"></label><label>تأكيد النطاق<input name="confirm" dir="ltr" required placeholder="example.com"></label></div>
<label><input name="approve" type="checkbox" required> أوافق على خصم رسوم التسجيل من حساب المسجّل عند الشراء الفعلي</label>
@if(config('platform.registrar') && config('platform.api_key') && config('platform.ip') && is_file(config('platform.contact')))
<button name="action" value="purchase" data-confirm="تأكيد إرسال طلب تسجيل النطاق؟">تسجيل النطاق</button>
@else<div class="alert">يلزم إعداد حساب Namecheap وبيانات التسجيل لتقديم طلب.</div>@endif
</form>
<h2>طلبات التسجيل</h2>
@forelse($orders as $order)<div dir="ltr">{{ $order->domain }} · {{ $order->status }}</div>@empty<p>لا توجد طلبات تسجيل بعد.</p>@endforelse
</section>
<section data-view="settings" class="card stack"><h2>إعدادات المنصة</h2>
<p>حساب المدير العام · <bdi>{{ $operator->email }}</bdi></p>
<p>نطاق الإدارة · <bdi>{{ config('platform.host') }}</bdi></p>
<p>النطاق الرئيسي · <bdi>{{ config('platform.main') ?: 'غير محدد' }}</bdi></p>
<button data-theme class="secondary">@svg('heroicon-o-moon') تبديل المظهر الليلي والنهاري</button></section>
