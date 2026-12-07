<?php

declare(strict_types=1);

use Capell\Admin\Enums\PageTranslationSchemaHookEnum;
use Capell\Hero\Filament\Components\Forms\Page\HeroEditor;
use Capell\Hero\Filament\Extenders\HeroPageSchemaExtender;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

it('adds the hero tab and puts the hero text after each translated title', function (): void {
    $extender = new HeroPageSchemaExtender;

    $tabs = $extender->extendTabs(Schema::make(), []);
    $tab = $tabs[0] ?? null;

    expect($tabs)->toHaveCount(1)
        ->and($tab)->toBeInstanceOf(Tab::class);
    assert($tab instanceof Tab);

    expect($tab->getLabel())->toBe(__('capell-hero::form.page_hero.tab'))
        ->and($extender->extendTranslationComponentsForHook(Schema::make(), PageTranslationSchemaHookEnum::AfterTitle))
        ->sequence(fn ($component) => $component->toBeInstanceOf(HeroEditor::class))
        ->and($extender->extendTranslationComponentsForHook(Schema::make(), PageTranslationSchemaHookEnum::AfterContentEditor))
        ->toBe([])
        ->and($extender->extendSidebarComponents(Schema::make()))->toBe([]);
});
