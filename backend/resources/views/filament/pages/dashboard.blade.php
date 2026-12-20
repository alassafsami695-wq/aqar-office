<x-filament-panels::page class="fi-dashboard-page aq-dashboard">
    @php
        $user = auth()->user();
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
        $officeName = (string) \App\Support\Settings::get('office_name', 'مكتبك العقاري');
        $dateLabel = now()->locale('ar')->translatedFormat('l، j F Y');
    @endphp

    <section class="aq-dashboard-hero">
        <div class="aq-dashboard-hero-content">
            <span class="aq-dashboard-eyebrow">{{ $officeName }} • لوحة التحكم</span>
            <h2>{{ $greeting }}، {{ $user?->name ?? 'بك' }} 👋</h2>
            <p>نظرة سريعة على أداء موقعك اليوم — {{ $dateLabel }}</p>
        </div>

        <div class="aq-dashboard-hero-actions">
            <x-filament::button
                tag="a"
                :href="\App\Filament\Resources\PropertyResource::getUrl('create')"
                icon="heroicon-m-plus"
                size="lg"
            >
                إضافة عقار
            </x-filament::button>

            <x-filament::button
                tag="a"
                :href="\App\Filament\Resources\ProjectResource::getUrl('create')"
                icon="heroicon-m-building-library"
                color="gray"
                size="lg"
                outlined
            >
                إضافة مشروع
            </x-filament::button>

            <x-filament::button
                tag="a"
                :href="\App\Filament\Pages\SettingsPage::getUrl()"
                icon="heroicon-m-cog-6-tooth"
                color="gray"
                size="lg"
                outlined
            >
                الإعدادات
            </x-filament::button>
        </div>
    </section>

    @if (method_exists($this, 'filtersForm'))
        {{ $this->filtersForm }}
    @endif

    <x-filament-widgets::widgets
        :columns="$this->getColumns()"
        :data="[
            ...(property_exists($this, 'filters') ? ['filters' => $this->filters] : []),
            ...$this->getWidgetData(),
        ]"
        :widgets="$this->getVisibleWidgets()"
    />
</x-filament-panels::page>
