<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * One tab per language for a translatable attribute.
 * The language list comes from config, so new languages show up here automatically.
 */
class Translations
{
    public static function tabs(string $attribute, string $label, array $required = ['pt_BR', 'pt_PT'], bool $textarea = false): Tabs
    {
        $tabs = [];
        foreach (config('stigmacult.locales') as $locale => $info) {
            $field = $textarea ? Textarea::make("{$attribute}.{$locale}")->rows(3) : TextInput::make("{$attribute}.{$locale}")->maxLength(255);
            $tabs[] = Tab::make($info['name'])
                ->schema([$field->label($label)->required(in_array($locale, $required, true))]);
        }

        return Tabs::make($label)->tabs($tabs)->columnSpanFull();
    }
}
