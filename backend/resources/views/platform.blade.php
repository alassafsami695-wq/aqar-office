<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>عقار | إدارة المنصة</title>
<link rel="stylesheet" href="/platform/panel.css">
<script>try{document.documentElement.dataset.mode=localStorage.getItem('panel-mode')||'light'}catch{}</script>
<script defer src="/platform/panel.js"></script>
</head>
<body>
@empty($operator)
<main class="signin">
<section class="welcome">@include('platform.brand')<h1>كل مكاتبك<br>في مكان واحد.</h1>@include('platform.skyline')</section>
<form method="post" class="stack">@csrf
<span class="tile mint">@svg('heroicon-o-lock-closed')</span>
<h1>تسجيل الدخول</h1><p>مرحباً بعودتك إلى لوحة المدير العام</p>
@foreach($errors->all() as $error)<div class="alert">{{ $error }}</div>@endforeach
<label>البريد الإلكتروني<input name="email" type="email" dir="ltr" autocomplete="username" placeholder="name@example.com" required></label>
<label>كلمة المرور<input name="password" type="password" dir="ltr" autocomplete="current-password" required></label>
@unless($passwordOnly)
<label>رمز تطبيق المصادقة<input name="otp" inputmode="numeric" dir="ltr" autocomplete="one-time-code" pattern="[0-9]{6}" required></label>
@endunless
<button name="action" value="login">دخول @svg('heroicon-o-arrow-left')</button>
</form></main>
@else
@php
    $today=today()->toDateString();
    $week=today()->addDays(7)->toDateString();
    $valid=$agencies->filter(fn($a)=>$a->state==='active' && (!$a->expires || $a->expires >= $today));
    $soon=$valid->filter(fn($a)=>$a->expires && $a->expires <= $week);
    $expired=$agencies->filter(fn($a)=>$a->state==='active' && $a->expires && $a->expires < $today);
    $paused=$agencies->where('state','suspended')->count();
    $total=$agencies->count();
    $pct=$total ? round($valid->count()*100/$total) : 0;
    $nav=['home'=>['نظرة عامة','squares-2x2'],'agencies'=>['المكاتب','building-office-2'],'subscriptions'=>['الاشتراكات','calendar-days'],'payments'=>['المدفوعات','banknotes'],'templates'=>['التصاميم','swatch'],'domains'=>['النطاقات','globe-alt'],'activity'=>['سجل النشاط','clock'],'settings'=>['الإعدادات','cog-6-tooth']];
    $plans=['legacy'=>'أساسي','monthly'=>'شهري','yearly'=>'سنوي','trial'=>'تجريبي'];
    $states=['active'=>'نشط','expired'=>'منتهي','suspended'=>'موقوف','pending'=>'قيد التجهيز','failed'=>'تعذر الإنشاء'];
    $designs=['classic'=>'كلاسيكي','luxury'=>'فاخر','modern'=>'عصري'];
    $actions=['appearance'=>'تحديث مظهر المكتب','payment'=>'تسجيل دفعة','plan'=>'تجديد اشتراك','activate'=>'إعادة تفعيل','suspend'=>'إيقاف مكتب','design'=>'تغيير التصميم','create'=>'طلب إنشاء مكتب','support'=>'طلب دخول الدعم','support-login'=>'دخول الدعم','purchase'=>'طلب تسجيل نطاق'];
@endphp
<aside id="sidebar">
@include('platform.brand')
<nav>
@foreach($nav as $id=>[$title,$icon])
@if($id==='home')<small>مساحة العمل</small>@elseif($id==='templates')<small>إدارة المنصة</small>@endif
<a href="#{{ $id }}" data-nav="{{ $id }}">@svg('heroicon-o-'.$icon) {{ $title }}
@if($id==='agencies')<span>{{ $total }}</span>@endif</a>
@endforeach
</nav>
<form class="account" method="post">@csrf
<span class="avatar">{{ strtoupper(substr($operator->email,0,1)) }}</span><div>المدير العام<small dir="ltr">{{ $operator->email }}</small></div>
<button class="icon" name="action" value="logout" title="تسجيل الخروج" aria-label="تسجيل الخروج">@svg('heroicon-o-arrow-right-on-rectangle')</button></form>
</aside>
<button class="veil" aria-label="إغلاق القائمة"></button>
<main class="workspace">
<header><button class="icon mobile" id="menu" aria-label="القائمة">@svg('heroicon-o-bars-3')</button>
<span class="crumb">إدارة المنصة @svg('heroicon-o-chevron-left')</span><b id="current">نظرة عامة</b>
<div class="row tools">
<button class="icon" data-theme title="تبديل المظهر" aria-label="تبديل المظهر">@svg('heroicon-o-moon')@svg('heroicon-o-sun')</button>
<a class="icon" href="#subscriptions" title="الاشتراكات القريبة من الانتهاء" aria-label="الاشتراكات">@svg('heroicon-o-bell')@if($soon->count())<i></i>@endif</a>
<button data-open="create">@svg('heroicon-o-plus') إضافة مكتب</button>
</div></header>
<div class="page">
@foreach($errors->all() as $error)<div class="alert" role="alert">{{ $error }}</div>@endforeach
@if(session('notice'))<div class="notice" role="status">{{ session('notice') }}</div>@endif
<section data-view="home" class="stack">
<div class="welcome">
@include('platform.skyline')
<div class="date">@svg('heroicon-o-calendar-days') {{ today()->locale('ar')->translatedFormat('l، j F Y') }}</div>
<h1>مرحباً بك، المدير العام</h1>
<p>@if($soon->count())اشتراكات تقترب من الانتهاء خلال أسبوع · {{ $soon->count() }}@else لا توجد اشتراكات نشطة تنتهي خلال الأسبوع المقبل.@endif</p>
<a href="#subscriptions">مراجعة الاشتراكات @svg('heroicon-o-arrow-left')</a>
</div>
<div class="metrics">
@foreach([['إجمالي المكاتب',$total,'building-office-2','blue','all'],['المكاتب النشطة',$valid->count(),'check-badge','mint','active'],['تنتهي خلال أسبوع',$soon->count(),'calendar-days','amber','soon'],['المكاتب الموقوفة',$paused,'pause-circle','rose','suspended']] as [$label,$count,$icon,$color,$filter])
<a href="#agencies" class="card metric" data-filter="{{ $filter }}"><span class="tile {{ $color }}">@svg('heroicon-o-'.$icon)</span><div>{{ $label }}<b>{{ $count }}</b></div>@svg('heroicon-o-arrow-up-left')</a>
@endforeach
</div>
</section>
<div class="columns">
<section class="card directory" data-view="home agencies subscriptions">
<div class="heading"><h2 id="list-title">المكاتب العقارية</h2><a href="#agencies" data-view="home">عرض الكل @svg('heroicon-o-arrow-left')</a></div>
<div class="row filters">
<label class="search">@svg('heroicon-o-magnifying-glass')<input type="search" id="query" placeholder="ابحث باسم المكتب أو النطاق أو البريد" aria-label="بحث المكاتب"></label>
<select id="filter" aria-label="تصفية الحالة"><option value="all">كل الحالات</option><option value="soon">تنتهي خلال أسبوع</option>
@foreach($states as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
</div>
<div class="office labels"><span>المكتب</span><span>الحالة</span><span>الاشتراك</span><span>الإدارة</span></div>
@foreach($agencies as $a)
@php
    $state=$expired->has($loop->index)?'expired':$a->state;
    $public=$a->mount!==null?config('platform.main').'/'.$a->mount:$a->domain;
@endphp
<div class="office entry" data-state="{{ $state }}" data-soon="{{ (int)$soon->has($loop->index) }}" data-search="{{ $a->name }} {{ $public }} {{ $a->domain }} {{ $a->email }}">
<div class="identity"><span class="tile mint">@svg('heroicon-o-building-office')</span><div>@if(in_array($a->state,['active','suspended']))<a href="?office={{ $a->id }}"><b>{{ $a->name }}</b> · صفحة المكتب</a>@else<b>{{ $a->name }}</b>@endif<small dir="ltr">{{ $public }}</small></div></div>
<span class="badge {{ $state }}">{{ $states[$state] }}</span>
<div class="period">{{ $plans[$a->plan] ?? $a->plan }}<small>{{ $a->expires ?? 'دون انتهاء' }}</small></div>
<button class="secondary" data-open="office-{{ $a->id }}">إدارة @svg('heroicon-o-chevron-left')</button>
</div>
@include('platform.office')
@endforeach
<div id="none" class="empty" hidden>@svg('heroicon-o-building-office-2') لا توجد مكاتب مطابقة</div>
<div class="row pager"><small id="result"></small><button class="icon" id="prev" aria-label="السابق">@svg('heroicon-o-chevron-right')</button><button class="icon" id="next" aria-label="التالي">@svg('heroicon-o-chevron-left')</button></div>
</section>
<section class="card breakdown" data-view="home subscriptions">
<h2>حالة المكاتب</h2>
<div class="ring" style="--percent:{{ $pct }}%"><div><b>{{ $pct }}%</b><small>نسبة النشاط</small></div></div>
@foreach([['نشطة',$valid->count(),'active'],['منتهية',$expired->count(),'expired'],['موقوفة',$paused,'suspended'],['أخرى',$total-$valid->count()-$expired->count()-$paused,'pending']] as [$label,$value,$key])
@if($value || $key!=='pending')<div class="legend"><i class="{{ $key }}"></i>{{ $label }}<b>{{ $value }}</b></div>@endif
@endforeach
</section>
</div>
@include('platform.sections')
</div>
</main>
@include('platform.create')
@endempty
</body></html>
