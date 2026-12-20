@php
    $canCreateProperty = \App\Filament\Resources\PropertyResource::canAccess()
        && \App\Filament\Resources\PropertyResource::canCreate();
@endphp

@if ($canCreateProperty)
    <a
        href="{{ \App\Filament\Resources\PropertyResource::getUrl('create') }}"
        class="aq-topbar-quick-add"
        title="إضافة عقار جديد"
    >
        <x-filament::icon icon="heroicon-m-plus" class="aq-topbar-quick-add-icon" />
        <span>إضافة عقار</span>
    </a>
@endif
