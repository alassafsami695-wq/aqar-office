<div class="aq-sidebar-footer">
    <div class="aq-sidebar-footer-card">
        <span class="aq-sidebar-footer-dot" aria-hidden="true"></span>
        <div class="min-w-0">
            <p class="aq-sidebar-footer-title">{{ \App\Support\Settings::get('office_name', 'مكتبك العقاري') }}</p>
            <p class="aq-sidebar-footer-text">إدارة العقارات والمشاريع</p>
        </div>
    </div>

    <a
        href="{{ rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/') }}"
        target="_blank"
        rel="noopener"
        class="aq-sidebar-footer-link"
    >
        <x-filament::icon icon="heroicon-m-globe-alt" class="h-4 w-4" />
        <span>زيارة الموقع</span>
    </a>
</div>
