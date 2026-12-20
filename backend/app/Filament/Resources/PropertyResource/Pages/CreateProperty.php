<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use App\Services\PropertyMediaService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    /** @var array{images: mixed, video: mixed, blueprint: mixed, tour_url: mixed} */
    protected array $pendingMedia = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingMedia = PropertyMediaService::extractPending($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        $added = app(PropertyMediaService::class)->attachPending($this->record, $this->pendingMedia);

        // تفريغ حقول الرفع المؤقتة من حالة النموذج
        $this->data['new_images'] = [];
        $this->data['new_video'] = null;
        $this->data['new_blueprint'] = null;
        $this->data['new_tour_url'] = null;

        Notification::make()
            ->title("تم إنشاء العقار بالكود {$this->record->code}")
            ->body($added > 0 ? "تمت إضافة {$added} من الوسائط." : 'يمكنك الآن إضافة الصور والفيديو من تبويب «الوسائط».')
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
