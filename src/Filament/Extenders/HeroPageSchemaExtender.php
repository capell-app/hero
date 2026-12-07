<?php

declare(strict_types=1);

namespace Capell\Hero\Filament\Extenders;

use Capell\Admin\Contracts\Extenders\PageSchemaExtender;
use Capell\Admin\Enums\PageTranslationSchemaHookEnum;
use Capell\Admin\Filament\Components\Forms\Page\SettingsSchema;
use Capell\Hero\Enums\PageHeroAssetSource;
use Capell\Hero\Enums\PageHeroStyle;
use Capell\Hero\Filament\Components\Forms\Page\HeroEditor;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Adds the page hero to the page editor: a Hero tab with the "Add hero"
 * switch and its display options, and the hero text in each language.
 */
class HeroPageSchemaExtender implements PageSchemaExtender
{
    #[Override]
    public function extendRelationManagers(Model $record, array $relationManagers): array
    {
        return $relationManagers;
    }

    #[Override]
    public function extendTabs(Schema $configurator, array $tabs): array
    {
        if (self::coreProvidesHeroSettings()) {
            return $tabs;
        }

        $tabs[] = $this->heroTab();

        return $tabs;
    }

    /**
     * @return array<int, Component>
     */
    #[Override]
    public function extendTranslationComponentsForHook(Schema $configurator, PageTranslationSchemaHookEnum $hook): array
    {
        if ($hook !== PageTranslationSchemaHookEnum::AfterTitle) {
            return [];
        }

        return [HeroEditor::make()];
    }

    #[Override]
    public function extendSidebarComponents(Schema $configurator): array
    {
        return [];
    }

    /**
     * Admin releases before the hero move still render their own hero settings on
     * the same meta keys; on those, this package adds only the hero text.
     */
    private static function coreProvidesHeroSettings(): bool
    {
        return method_exists(SettingsSchema::class, 'heroSettingsSection');
    }

    private static function hasStoredHeroChoice(Model $record): bool
    {
        $meta = $record->getAttribute('meta');

        // Themes hide the hero only for an explicit false, so a stored null is no choice.
        return is_array($meta) && isset($meta['show_hero']);
    }

    private function heroTab(): Tab
    {
        $whenHero = static fn (Get $get): bool => (bool) $get('meta.show_hero');

        return Tab::make(__('capell-hero::form.page_hero.tab'))
            ->columns(['default' => 1, '@lg' => 2])
            ->schema([
                // Themes show a hero when a page never stored a choice, so such a
                // page starts switched on and nothing is stored until it is switched off.
                Toggle::make('meta.show_hero')
                    ->label(__('capell-hero::form.page_hero.add'))
                    ->default(false)
                    ->live()
                    ->columnSpanFull()
                    ->afterStateHydrated(static function (Toggle $component, ?Model $record): void {
                        if ($record instanceof Model && ! self::hasStoredHeroChoice($record)) {
                            $component->state(true);
                        }
                    })
                    ->dehydrated(static fn (mixed $state, ?Model $record): bool => ! $record instanceof Model
                        || self::hasStoredHeroChoice($record)
                        || $state !== true),
                // Hidden options still save, so switching the hero off and on keeps them.
                Select::make('meta.hero_style')
                    ->label(__('capell-hero::form.page_hero.style'))
                    ->options(PageHeroStyle::options())
                    ->default(PageHeroStyle::Default->value)
                    ->visible($whenHero)
                    ->dehydratedWhenHidden(),
                Select::make('meta.hero_asset_source')
                    ->label(__('capell-hero::form.page_hero.asset_source'))
                    ->options(PageHeroAssetSource::options())
                    ->default(PageHeroAssetSource::Element->value)
                    ->visible($whenHero)
                    ->dehydratedWhenHidden(),
                TextInput::make('meta.hero_height')
                    ->label(__('capell-hero::form.page_hero.height'))
                    ->placeholder('min(760px, 92vh)')
                    ->maxLength(64)
                    ->visible($whenHero)
                    ->dehydratedWhenHidden(),
                Checkbox::make('meta.header_over_hero')
                    ->label(__('capell-hero::form.page_hero.header_over'))
                    ->visible($whenHero)
                    ->dehydratedWhenHidden(),
            ]);
    }
}
