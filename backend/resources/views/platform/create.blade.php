<dialog id="create" aria-label="إضافة مكتب">
<div class="heading"><h2>إضافة مكتب جديد</h2><button class="icon" data-close aria-label="إغلاق">@svg('heroicon-o-x-mark')</button></div>
<form method="post" class="stack" id="wizard">@csrf
<div class="steps"><b>١ · معلومات المكتب</b><b>٢ · التصميم</b><b>٣ · الاشتراك</b></div>
<section class="stack">
<label>اسم المكتب<input name="name" required maxlength="150" placeholder="مثال: مكتب الشام العقاري"></label>
<label>عنوان الموقع<select name="address">
<option value="custom">نطاق مستقل</option>
@if(config('platform.main'))
<option value="subdomain">نطاق فرعي · agency.{{ config('platform.main') }}</option>
<option value="path">مسار · {{ config('platform.main') }}/agency</option>
@endif
</select></label>
<label>النطاق أو الاسم المختصر<input name="domain" dir="ltr" required placeholder="agency.example.com" pattern="[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,63}">
<input disabled hidden name="slug" dir="ltr" placeholder="agency" maxlength="54" pattern="[a-z0-9][a-z0-9\-]*"></label>
<div class="pair"><label>بريد مدير المكتب<input type="email" name="email" required dir="ltr" autocomplete="off"></label>
<label>كلمة المرور<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required placeholder="12 محرفاً على الأقل"></label></div>
</section>
<section hidden>@include('designs',['selected'=>'classic'])</section>
<section class="stack" hidden>
<div id="review" class="notice"></div>
@include('subscription')
<p>أضف النطاق في cPanel واضبط سجلات DNS وشهادة HTTPS قبل استخدامه.</p>
@if(!config('platform.cpanel') || !config('platform.token') || !config('platform.user'))
<div class="alert">إنشاء قاعدة بيانات جديدة يتطلب إعداد اتصال cPanel. يمكنك تجربة الخطوات محلياً.</div>
@endif
</section>
<div class="row"><button type="button" class="secondary" id="back">السابق</button><button type="button" id="forward">التالي @svg('heroicon-o-arrow-left')</button>
<button name="action" value="create" hidden @disabled(!config('platform.cpanel') || !config('platform.token') || !config('platform.user'))>إنشاء المكتب وقاعدة البيانات</button></div>
</form></dialog>
