<fieldset><legend>تصميم الموقع</legend><div class="choices">
@foreach($designs as $value=>$label)
<div><label class="choice">
<img src="/platform/{{ $value }}.webp" alt="" loading="lazy">
<span><input type="radio" name="design" required value="{{ $value }}" @checked($selected===$value)> {{ $label }}</span></label>
@include('platform.preview')
</div>
@endforeach
</div></fieldset>
