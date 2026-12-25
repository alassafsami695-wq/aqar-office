<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'المستخدمون والصلاحيات';

    protected static ?string $modelLabel = 'مستخدم';

    protected static ?string $pluralModelLabel = 'المستخدمون';

    protected static ?int $navigationSort = 13;

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return (auth()->user()?->isAdmin() ?? false) && auth()->id() !== $record->id;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('name')
                    ->label('الاسم الكامل')
                    ->required()
                    ->maxLength(120),

                Forms\Components\TextInput::make('email')
                    ->label('البريد الإلكتروني')
                    ->email()
                    ->required()
                    ->maxLength(190)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => config('platform.shared')
                        ? $rule->where('office_id', \App\Support\Platform::officeId()) : $rule),

                Forms\Components\TextInput::make('phone')
                    ->label('رقم الهاتف')
                    ->tel()
                    ->maxLength(30),

                Forms\Components\Select::make('role')
                    ->label('الدور')
                    ->options(UserRole::options())
                    ->disabled(fn (?User $record) => $record?->id === auth()->id())
                    ->default(UserRole::Agent->value)
                    ->required()
                    ->helperText('مدير المكتب: يصل إلى الإعدادات والمستخدمين. الموظف: يدير العقارات والمشاريع والعملاء.'),

                Forms\Components\TextInput::make('password')
                    ->label('كلمة المرور')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation === 'create')
                    ->minLength(12)->maxLength(72)
                    ->helperText('اتركها فارغة عند التعديل لعدم تغييرها.'),

                Forms\Components\Toggle::make('is_active')
                    ->label('الحساب مفعّل')
                    ->disabled(fn (?User $record) => $record?->id === auth()->id())
                    ->default(true)
                    ->helperText('عند تعطيله لا يستطيع المستخدم الدخول إلى لوحة التحكم.'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الاسم')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('email')->label('البريد الإلكتروني')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('phone')->label('الهاتف')->placeholder('—'),
                Tables\Columns\TextColumn::make('role')
                    ->label('الدور')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state) => $state->label())
                    ->color(fn (UserRole $state) => $state === UserRole::Admin ? 'warning' : 'info'),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّل')->disabled(fn (User $record) => $record->id === auth()->id()),
                Tables\Columns\TextColumn::make('created_at')->label('أُضيف')->dateTime('Y-m-d'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')->label('الدور')->options(UserRole::options()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }
}
