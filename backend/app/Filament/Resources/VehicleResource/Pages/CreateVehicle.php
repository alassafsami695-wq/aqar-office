<?php

namespace App\Filament\Resources\VehicleResource\Pages;

use App\Filament\Resources\VehicleResource;
use App\Services\VehicleMediaService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    /** @var array{images: mixed} */
    protected array $pendingMedia = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingMedia = VehicleMediaService::extractPending($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        $added = app(VehicleMediaService::class)->attachPending($this->record, $this->pendingMedia);

        // تفريغ حقل الرفع المؤقت من حالة النموذج
        $this->data['new_images'] = [];

        Notification::make()
            ->title("تم إنشاء السيارة بالكود {$this->record->code}")
            ->body($added > 0 ? "تمت إضافة {$added} صورة." : 'يمكنك الآن إضافة الصور من تبويب «الوسائط».')
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
