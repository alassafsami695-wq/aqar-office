<?php

namespace App\Filament\Resources\VehicleResource\Pages;

use App\Filament\Resources\VehicleResource;
use App\Services\VehicleMediaService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    /** @var array{images: mixed} */
    protected array $pendingMedia = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingMedia = VehicleMediaService::extractPending($data);

        return $data;
    }

    protected function afterSave(): void
    {
        $added = app(VehicleMediaService::class)->attachPending($this->record, $this->pendingMedia);

        // تفريغ حقل الرفع المؤقت من حالة النموذج
        $this->data['new_images'] = [];

        if ($added > 0) {
            Notification::make()
                ->title("تمت إضافة {$added} صورة إلى السيارة {$this->record->code}")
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
                ->url(fn () => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/car/'.$this->record->code)
                ->openUrlInNewTab(),

            Actions\DeleteAction::make()->label('حذف السيارة'),
        ];
    }
}
