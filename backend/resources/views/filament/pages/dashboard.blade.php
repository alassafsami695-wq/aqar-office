<x-filament-panels::page class="fi-dashboard-page aq-dashboard">
    @php
        $user = auth()->user();
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
        $officeName = (string) \App\Support\Settings::get('office_name', 'مكتبك العقاري');
        $dateLabel = now()->locale('ar')->translatedFormat('l، j F Y');
        $listedCount = \App\Models\Property::query()->listed()->count();
        $newLeadsCount = \App\Models\Lead::query()->where('status', \App\Enums\LeadStatus::New)->count();
    @endphp

    <section class="aq-dashboard-hero">
        <div class="aq-dashboard-hero-content">
            <span class="aq-dashboard-eyebrow">
                <span class="aq-dashboard-eyebrow-dot" aria-hidden="true"></span>
                {{ $officeName }} • لوحة التحكم
            </span>
            <h2>{{ $greeting }}، {{ $user?->name ?? 'بك' }} 👋</h2>
            <p>نظرة سريعة على أداء موقعك اليوم — {{ $dateLabel }}</p>

            <div class="aq-dashboard-hero-chips">
                <span class="aq-hero-chip">
                    <x-filament::icon icon="heroicon-m-building-office-2" class="aq-hero-chip-icon" />
                    {{ number_format($listedCount) }} عقار معروض
                </span>
                <span class="aq-hero-chip">
                    <x-filament::icon icon="heroicon-m-user-group" class="aq-hero-chip-icon aq-hero-chip-icon--accent" />
                    {{ number_format($newLeadsCount) }} عميل جديد بانتظار المتابعة
                </span>
            </div>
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
