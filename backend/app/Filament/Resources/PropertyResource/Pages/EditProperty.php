<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use App\Services\PropertyMediaService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    /** @var array{images: mixed, video: mixed, blueprint: mixed, tour_url: mixed} */
    protected array $pendingMedia = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingMedia = PropertyMediaService::extractPending($data);

        return $data;
    }

    protected function afterSave(): void
    {
        $added = app(PropertyMediaService::class)->attachPending($this->record, $this->pendingMedia);

        // تفريغ حقول الرفع المؤقتة من حالة النموذج
        $this->data['new_images'] = [];
        $this->data['new_video'] = null;
        $this->data['new_blueprint'] = null;
        $this->data['new_tour_url'] = null;

        if ($added > 0) {
            Notification::make()
                ->title("تمت إضافة {$added} من الوسائط إلى العقار {$this->record->code}")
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
                ->url(fn () => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/property/'.$this->record->code)
                ->openUrlInNewTab(),

            Actions\DeleteAction::make()->label('حذف العقار'),
        ];
    }
}
