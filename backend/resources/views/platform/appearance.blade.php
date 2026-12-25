<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>عقار | {{ $agency->name }}</title>
<link rel="stylesheet" href="/platform/panel.css">
</head>
<body>
<main class="stack" style="max-width:820px;margin:auto;padding:24px">
<a href="{{ $panel }}#agencies">عودة إلى المكاتب</a>
<section class="card stack">
<h1>{{ $agency->name }}</h1>
@if($agency->state === 'active' && (!$agency->expires || $agency->expires >= today()->toDateString()))
<a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="row">
<strong>عرض إعلانات المكتب</strong><bdi dir="ltr">{{ $publicUrl }}</bdi> @svg('heroicon-o-arrow-up-left')</a>
@else
<p>الموقع غير متاح للزوار حالياً.</p>
@endif
</section>
<form method="post" action="{{ $panel }}" enctype="multipart/form-data" class="card stack">
@csrf
<input type="hidden" name="domain" value="{{ $agency->domain }}">
<input type="hidden" name="action" value="appearance">
<h2>مظهر موقع المكتب</h2>
@if(session('notice'))<p role="status">{{ session('notice') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@include('designs',['selected'=>old('design',$agency->design),'designs'=>['classic'=>'كلاسيكي','luxury'=>'فاخر','modern'=>'عصري']])
<div class="pair">
@foreach(['primary_color'=>'اللون الأساسي','accent_color'=>'اللون المميز','background_color'=>'الخلفية النهارية','dark_background_color'=>'الخلفية الليلية'] as $key=>$label)
<label>{{ $label }}<input style="height:52px;padding:4px" type="color" name="{{ $key }}" value="{{ old($key,$settings[$key]) }}" required></label>
@endforeach
</div>
<label>خط الموقع<select name="font_family">
@foreach(['Cairo'=>'القاهرة','Tajawal'=>'تجوال','Almarai'=>'المراعي'] as $font=>$name)
<option value="{{ $font }}" @selected(old('font_family',$settings['font_family'])===$font)>{{ $name }}</option>
@endforeach
</select></label>
<label>شعار المكتب (حتى 2 ميغابايت)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
@if(!empty($settings['office_logo']))<label><input type="checkbox" name="remove_logo" value="1"> إزالة الشعار الحالي</label>@endif
<button type="submit">حفظ المظهر</button>
</form>
</main>
</body></html>
