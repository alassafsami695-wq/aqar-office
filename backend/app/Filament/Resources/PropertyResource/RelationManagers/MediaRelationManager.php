<?php

namespace App\Filament\Resources\PropertyResource\RelationManagers;

use App\Enums\MediaType;
use App\Models\PropertyMedia;
use App\Services\ImageService;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    protected static ?string $title = 'وسائط العقار الحالية';

    protected static ?string $modelLabel = 'وسيط';

    protected static ?string $pluralModelLabel = 'الوسائط';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                \App\Filament\Columns\MediaImageColumn::make('preview')
                    ->label('معاينة')
                    ->getStateUsing(fn (PropertyMedia $record) => in_array($record->type, [MediaType::Image, MediaType::Blueprint], true) ? $record->thumbUrl() : null)
                    ->height(56)
                    ->width(80),

                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (MediaType $state) => $state->label())
                    ->color(fn (MediaType $state) => match ($state) {
                        MediaType::Image => 'success',
                        MediaType::Video => 'danger',
                        MediaType::Blueprint => 'info',
                        MediaType::Tour => 'warning',
                    }),

                Tables\Columns\TextColumn::make('original_name')
                    ->label('اسم الملف')
                    ->limit(32)
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('external_url')
                    ->label('رابط الجولة')
                    ->limit(34)
                    ->url(fn (PropertyMedia $record) => $record->type === MediaType::Tour ? $record->external_url : null)
                    ->openUrlInNewTab()
                    ->placeholder('—'),

                Tables\Columns\IconColumn::make('is_cover')
                    ->label('الغلاف')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُضيفت')
                    ->dateTime('Y-m-d H:i'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('النوع')
                    ->options(MediaType::options()),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('makeCover')
                    ->label('تعيين كغلاف')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->visible(fn (PropertyMedia $record) => $record->type === MediaType::Image && ! $record->is_cover)
                    ->action(function (PropertyMedia $record) {
                        $this->getOwnerRecord()->media()->where('type', MediaType::Image->value)->update(['is_cover' => false]);
                        $record->update(['is_cover' => true]);

                        Notification::make()->title('تم تعيين الصورة كصورة غلاف')->success()->send();
                    }),

                Tables\Actions\DeleteAction::make()
                    ->label('حذف')
                    ->using(function (PropertyMedia $record): void {
                        app(ImageService::class)->deleteMany([$record->path, $record->thumb_path]);
                        $record->delete();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records): void {
                            foreach ($records as $record) {
                                app(ImageService::class)->deleteMany([$record->path, $record->thumb_path]);
                                $record->delete();
                            }
                        }),
                ]),
            ])
            ->emptyStateHeading('لا توجد وسائط بعد')
            ->emptyStateDescription('أضف الصور والفيديو والمخطط المعماري من تبويب «الوسائط» في نموذج العقار أعلاه ثم اضغط حفظ.')
            ->emptyStateIcon('heroicon-o-photo');
    }
}
