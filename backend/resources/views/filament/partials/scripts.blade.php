<script>
    (function () {
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function animateCounter(el) {
            if (el.dataset.aqCounted === '1') {
                return;
            }

            var raw = (el.textContent || '').trim();
            var target = parseInt(raw.replace(/[^\d-]/g, ''), 10);

            if (!isFinite(target) || target <= 0) {
                el.dataset.aqCounted = '1';
                return;
            }

            el.dataset.aqCounted = '1';

            if (reduceMotion) {
                return;
            }

            var duration = 1100;
            var start = null;

            el.textContent = '0';

            function frame(timestamp) {
                if (start === null) {
                    start = timestamp;
                }

                var progress = Math.min((timestamp - start) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);

                el.textContent = Math.round(target * eased).toLocaleString('en-US');

                if (progress < 1) {
                    window.requestAnimationFrame(frame);
                } else {
                    el.textContent = target.toLocaleString('en-US');
                }
            }

            window.requestAnimationFrame(frame);
        }

        function animateStats() {
            document.querySelectorAll('.fi-wi-stats-overview-stat-value').forEach(function (el, index) {
                if (el.dataset.aqCounted === '1') {
                    return;
                }

                // تدرّج بسيط يتماشى مع تأخير ظهور البطاقات
                window.setTimeout(function () {
                    animateCounter(el);
                }, 140 + index * 55);
            });
        }

        function init() {
            animateStats();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }

        document.addEventListener('livewire:navigated', function () {
            document.querySelectorAll('.fi-wi-stats-overview-stat-value').forEach(function (el) {
                delete el.dataset.aqCounted;
            });

            animateStats();
        });
    })();
</script>
