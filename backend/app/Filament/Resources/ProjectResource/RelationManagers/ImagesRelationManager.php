<?php

namespace App\Filament\Resources\ProjectResource\RelationManagers;

use App\Models\ProjectImage;
use App\Services\ImageService;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'معرض صور المشروع';

    protected static ?string $modelLabel = 'صورة';

    protected static ?string $pluralModelLabel = 'الصور';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                \App\Filament\Columns\MediaImageColumn::make('preview')
                    ->label('الصورة')
                    ->getStateUsing(fn (ProjectImage $record) => $record->thumbUrl())
                    ->height(60)
                    ->width(84),

                Tables\Columns\TextColumn::make('path')
                    ->label('الملف')
                    ->limit(40),

                Tables\Columns\IconColumn::make('is_cover')
                    ->label('الغلاف')
                    ->getStateUsing(fn (ProjectImage $record) => $record->project?->cover_image === $record->path)
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُضيفت')
                    ->dateTime('Y-m-d H:i'),
            ])
            ->filters([])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('setCover')
                    ->label('تعيين كغلاف')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->visible(fn (ProjectImage $record) => $record->project?->cover_image !== $record->path)
                    ->action(function (ProjectImage $record) {
                        $record->project?->update(['cover_image' => $record->path]);
                        Notification::make()->title('تم تعيين الصورة كغلاف للمشروع')->success()->send();
                    }),

                Tables\Actions\DeleteAction::make()
                    ->label('حذف')
                    ->using(function (ProjectImage $record): void {
                        $project = $record->project;
                        $wasCover = $project && $project->cover_image === $record->path;

                        app(ImageService::class)->deleteMany([$record->path, $record->thumb_path]);
                        $record->delete();

                        if ($wasCover && $project) {
                            $next = $project->images()->first();
                            $project->update(['cover_image' => $next?->path]);
                        }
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
            ->emptyStateHeading('لا توجد صور بعد')
            ->emptyStateDescription('أضف صور المشروع من تبويب «الوسائط» في نموذج المشروع أعلاه ثم اضغط حفظ.')
            ->emptyStateIcon('heroicon-o-photo');
    }
}
