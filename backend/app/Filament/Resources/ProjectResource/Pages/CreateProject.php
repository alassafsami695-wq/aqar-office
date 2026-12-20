<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Services\PropertyMediaService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;

    protected array $pendingMedia = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingMedia = PropertyMediaService::extractPending($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        $added = app(PropertyMediaService::class)->attachPendingProject($this->record, $this->pendingMedia);

        $this->data['new_images'] = [];

        Notification::make()
            ->title('تم إنشاء المشروع بنجاح')
            ->body($added > 0 ? "تمت إضافة {$added} صورة للمشروع." : 'يمكنك الآن إضافة الأقساط والصور.')
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
