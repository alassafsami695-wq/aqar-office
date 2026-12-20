<?php

namespace App\Filament\Resources;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Filament\Resources\LeadResource\Pages;
use App\Models\Lead;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'العملاء';

    protected static ?string $navigationLabel = 'العملاء المحتملون (Leads)';

    protected static ?string $modelLabel = 'عميل محتمل';

    protected static ?string $pluralModelLabel = 'العملاء المحتملون';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Lead::query()->where('status', LeadStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['property', 'project', 'vehicle', 'assignee']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('بيانات العميل')
                ->schema([
                    Forms\Components\TextInput::make('name')->label('الاسم')->disabled(),
                    Forms\Components\TextInput::make('phone')->label('رقم الهاتف')->disabled(),
                    Forms\Components\Placeholder::make('property_info')
                        ->label('العقار المطلوب')
                        ->content(fn (?Lead $record) => $record?->property
                            ? "{$record->property->title} ({$record->property->code})"
                            : ($record?->project
                                ? "مشروع: {$record->project->title}"
                                : ($record?->vehicle ? "سيارة: {$record->vehicle->title} ({$record->vehicle->code})" : '—'))),
                    Forms\Components\Placeholder::make('source_info')
                        ->label('المصدر')
                        ->content(fn (?Lead $record) => $record?->source?->label() ?? '—'),
                    Forms\Components\Textarea::make('message')
                        ->label('رسالة العميل')
                        ->disabled()
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Forms\Components\Section::make('متابعة المكتب')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->label('حالة المتابعة')
                        ->options(LeadStatus::options())
                        ->required(),

                    Forms\Components\Select::make('assigned_to')
                        ->label('مسؤول المتابعة')
                        ->relationship('assignee', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    Forms\Components\Textarea::make('notes')
                        ->label('ملاحظات المتابعة')
                        ->rows(4)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('العميل')
                    ->searchable()
                    ->weight('bold')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->copyable()
                    ->copyMessage('تم نسخ الرقم')
                    ->searchable(),

                Tables\Columns\TextColumn::make('property.code')
                    ->label('العقار')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('property.title')
                    ->label('عنوان العقار')
                    ->limit(30)
                    ->tooltip(fn (Lead $record) => $record->property?->title)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('vehicle.code')
                    ->label('السيارة')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('project.title')
                    ->label('المشروع')
                    ->limit(28)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('source')
                    ->label('المصدر')
                    ->badge()
                    ->formatStateUsing(fn (LeadSource $state) => $state->label())
                    ->color('gray'),

                Tables\Columns\TextColumn::make('message')
                    ->label('الرسالة')
                    ->limit(45)
                    ->placeholder('—')
                    ->wrap(),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => match ($state) {
                        LeadStatus::New => 'danger',
                        LeadStatus::Contacted => 'warning',
                        LeadStatus::Qualified => 'info',
                        LeadStatus::Closed => 'success',
                    }),

                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('المسؤول')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(LeadStatus::options()),

                Tables\Filters\SelectFilter::make('source')
                    ->label('المصدر')
                    ->options(LeadSource::options()),

                Tables\Filters\SelectFilter::make('assigned_to')
                    ->label('المسؤول')
                    ->relationship('assignee', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('متابعة')
                    ->modalHeading(fn (Lead $record) => "متابعة العميل: {$record->name}"),

                Tables\Actions\Action::make('whatsapp')
                    ->label('واتساب')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(function (Lead $record) {
                        $digits = preg_replace('/\D+/', '', (string) $record->phone);
                        if (str_starts_with($digits, '0')) {
                            $digits = '963'.substr($digits, 1);
                        } elseif (str_starts_with($digits, '9') && strlen($digits) === 9) {
                            $digits = '963'.$digits;
                        }

                        $text = "مرحباً {$record->name}، معك مكتب العقارات بخصوص استفسارك";
                        if ($record->property) {
                            $text .= " عن العقار رقم {$record->property->code} ({$record->property->title})";
                        } elseif ($record->vehicle) {
                            $text .= " عن السيارة رقم {$record->vehicle->code} ({$record->vehicle->title})";
                        }
                        $text .= '. كيف يمكننا مساعدتك؟';

                        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
                    })
                    ->openUrlInNewTab()
                    ->visible(fn (Lead $record) => strlen((string) preg_replace('/\D+/', '', (string) $record->phone)) >= 8),

                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkStatus')
                        ->label('تغيير حالة المتابعة')
                        ->icon('heroicon-o-arrow-path')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label('الحالة الجديدة')
                                ->options(LeadStatus::options())
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            foreach ($records as $record) {
                                $record->update(['status' => LeadStatus::from($data['status'])]);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لا يوجد عملاء محتملون بعد')
            ->emptyStateDescription('ستظهر هنا طلبات التواصل الواردة من نماذج الموقع (اتصل بنا / استفسار عن عقار / استفسار عن مشروع).')
            ->emptyStateIcon('heroicon-o-user-group');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'message'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string | Htmlable
    {
        return $record->name.' — '.$record->phone;
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'الحالة' => $record->status?->label() ?? '—',
            'المصدر' => $record->source?->label() ?? '—',
            'التاريخ' => $record->created_at?->locale('ar')->translatedFormat('j F Y') ?? '—',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLeads::route('/'),
        ];
    }
}
