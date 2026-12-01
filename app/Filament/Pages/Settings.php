<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Configurações';

    protected static ?string $title = 'Configurações';

    protected static ?int $navigationSort = 100;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'max_service_cities' => Setting::maxServiceCities(),
            'enabled_locales' => Setting::enabledLocales(),
            'contact_email' => Setting::get('contact_email') ?: config('stigmacult.contact.default_to'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Cidades de atendimento')->schema([
                TextInput::make('max_service_cities')
                    ->label('Quantas cidades extra cada profissional pode indicar, além da cidade base')
                    ->numeric()->minValue(0)->maxValue(20)->required(),
            ]),
            Section::make('Idiomas do site')
                ->description('Só os idiomas marcados aparecem no site. Ative um idioma depois de revisar a tradução.')
                ->schema([
                    CheckboxList::make('enabled_locales')->label('Idiomas ativos')
                        ->options(collect(config('stigmacult.locales'))->map(fn ($l) => $l['name']))
                        ->columns(3)->required(),
                ]),
            Section::make('Formulário de contato')->schema([
                TextInput::make('contact_email')
                    ->label('Email que recebe as mensagens do formulário de contato')
                    ->email()->required()->maxLength(190),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        Setting::put('max_service_cities', (int) $data['max_service_cities']);
        Setting::put('enabled_locales', array_values($data['enabled_locales']));
        Setting::put('contact_email', $data['contact_email']);

        Notification::make()->title('Configurações guardadas')->success()->send();
    }
}
