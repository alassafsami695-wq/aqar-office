<div class="pair"><label>خطة الاشتراك<select name="plan">
<option value="monthly">شهري</option><option value="yearly">سنوي</option><option value="trial">تجريبي 14 يوماً</option>
</select></label>
<label>انتهاء مخصص (اختياري)<input name="expires" type="date" min="{{ today()->toDateString() }}"></label></div>
