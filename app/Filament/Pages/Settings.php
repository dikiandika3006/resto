<?php

namespace App\Filament\Pages;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::AdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Pengaturan outlet';

    protected static ?string $title = 'Pengaturan outlet';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole();
    }

    public function mount(): void
    {
        $setting = Setting::current()->load('outlet');

        $this->form->fill([
            ...$setting->only(['tax_percent', 'service_percent', 'tax_on_service', 'rounding', 'food_cost_target_percent', 'receipt_footer']),
            'outlet' => $setting->outlet->only(['name', 'address', 'phone']),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Outlet')->columns(2)->schema([
                    TextInput::make('outlet.name')->label('Nama outlet')->required(),
                    TextInput::make('outlet.phone')->label('Telepon'),
                    Textarea::make('outlet.address')->label('Alamat')->columnSpanFull(),
                ]),
                Section::make('Pajak & service charge')->columns(2)
                    ->description('Isi 0 kalau tidak dipakai. Baris pajak atau service tidak akan muncul di struk.')
                    ->schema([
                        TextInput::make('tax_percent')->label('Pajak restoran (PB1)')->numeric()->suffix('%')
                            ->minValue(0)->maxValue(100)->required(),
                        TextInput::make('service_percent')->label('Service charge')->numeric()->suffix('%')
                            ->minValue(0)->maxValue(100)->required(),
                        Toggle::make('tax_on_service')->label('PB1 dihitung dari subtotal + service')
                            ->helperText('Matikan kalau PB1 hanya dari subtotal.'),
                        TextInput::make('rounding')->label('Pembulatan total')->numeric()->prefix('Rp')->minValue(0)
                            ->helperText('Misal 100 atau 500. Isi 0 untuk tanpa pembulatan.'),
                    ]),
                Section::make('Target & struk')->columns(2)->schema([
                    TextInput::make('food_cost_target_percent')->label('Target food cost')->numeric()->suffix('%')
                        ->minValue(0)->maxValue(100)->required()
                        ->helperText('Menu dengan food cost di atas angka ini ditandai merah.'),
                    Textarea::make('receipt_footer')->label('Catatan kaki struk'),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = Setting::current();

        DB::transaction(function () use ($data, $setting) {
            Outlet::whereKey($setting->outlet_id)->update($data['outlet']);
            unset($data['outlet']);
            $data['rounding'] = (int) ($data['rounding'] ?? 0);
            $setting->update($data);
        });

        Notification::make()->title('Pengaturan disimpan')->success()->send();
    }
}
