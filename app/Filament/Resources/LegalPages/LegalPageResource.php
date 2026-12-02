<?php

namespace App\Filament\Resources\LegalPages;

use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Filament\Resources\LegalPages\Pages\ListLegalPages;
use App\Filament\Support\Translations;
use App\Models\LegalPage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Legal texts (terms, privacy, legal information, cookies, membership agreement, authorship statement). The pages already exist;
 * the admin only pastes or writes the text. A page goes public, with a link in
 * the footer, once it has text.
 */
class LegalPageResource extends Resource
{
    protected static ?string $model = LegalPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Conteúdo';

    protected static ?string $modelLabel = 'página legal';

    protected static ?string $pluralModelLabel = 'Páginas legais';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function form(Schema $schema): Schema
    {
        $tabs = [];
        foreach (['pt_BR', 'pt_PT', 'en'] as $locale) {
            $tabs[] = Tab::make(config("stigmacult.locales.{$locale}.name"))->schema([
                RichEditor::make("body.{$locale}")->label('Texto')
                    ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'], ['table'], ['undo', 'redo']])
                    ->helperText($locale === 'en' ? 'Opcional. Sem texto em inglês, a página mostra a versão em português.' : 'Pode colar direto do Word ou do Google Docs.'),
            ]);
        }

        return $schema->components([
            Section::make('Título em cada idioma')->collapsed()->schema([Translations::tabs('title', 'Título', ['pt_BR', 'pt_PT'])]),
            Section::make('Texto')
                ->description('Enquanto estiver vazia, a página não aparece no site. Se só um dos portugueses tiver texto, ele vale para os dois.')
                ->schema([Tabs::make('Texto')->tabs($tabs)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->label('Página')->state(fn (LegalPage $record) => $record->label('pt_BR', 'title')),
                IconColumn::make('published')->label('No site')->boolean()->state(fn (LegalPage $record) => $record->hasContent()),
                TextColumn::make('updated_at')->label('Atualizada')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('view')->label('Ver')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (LegalPage $record) => $record->url('pt_BR'), shouldOpenInNewTab: true)
                    ->visible(fn (LegalPage $record) => $record->hasContent()),
            ])
            ->toolbarActions([]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalPages::route('/'),
            'edit' => EditLegalPage::route('/{record}/edit'),
        ];
    }
}
