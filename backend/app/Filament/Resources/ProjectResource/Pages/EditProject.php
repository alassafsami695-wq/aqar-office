<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Services\PropertyMediaService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected array $pendingMedia = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingMedia = PropertyMediaService::extractPending($data);

        return $data;
    }

    protected function afterSave(): void
    {
        $added = app(PropertyMediaService::class)->attachPendingProject($this->record, $this->pendingMedia);

        $this->data['new_images'] = [];

        if ($added > 0) {
            Notification::make()
                ->title("تمت إضافة {$added} صورة إلى المشروع")
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('visit')
                ->label('عرض في الموقع')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/projects/'.$this->record->slug)
                ->openUrlInNewTab(),

            Actions\DeleteAction::make()->label('حذف المشروع'),
        ];
    }
}
