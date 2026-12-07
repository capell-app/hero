<?php

declare(strict_types=1);

use Capell\Admin\Filament\Resources\Pages\Pages\EditPage;
use Capell\Core\Models\Page;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Models\WidgetAsset;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

beforeEach(function (): void {
    // The shared package test app boots the AI assistant, whose page actions read its settings.
    test()->registerAndMigrateSettings(
        [
            '2026_05_10_190871_01_create_ai-orchestrator_settings',
            '2026_09_04_213000_01_encrypt_ai_orchestrator_api_key',
        ],
        dirname(__DIR__, 3) . '/ai-orchestrator/database/settings',
    );
    $this->actingAsAdmin();
});

/** @param  array<string, mixed>  $pageMeta */
function heroPageWithText(array $pageMeta): Page
{
    $page = Page::factory()->withTranslations()->createOne(['meta' => $pageMeta]);
    $translation = $page->translations()->firstOrFail();
    $translation->update(['meta' => [...($translation->meta ?? []), 'hero' => '<p>Spring sale</p>']]);

    return $page;
}

it('keeps the hero text and options hidden while the hero is off', function (): void {
    $page = heroPageWithText(['show_hero' => false, 'hero_style' => 'immersive']);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSeeText([__('capell-hero::form.page_hero.tab'), __('capell-hero::form.page_hero.add')])
        ->assertDontSeeText(__('capell-hero::form.page_hero.text'))
        ->assertFormFieldHidden('meta.hero_style')
        ->call('save')
        ->assertHasNoFormErrors();

    // Hidden options are kept, so switching the hero back on restores them.
    expect($page->refresh()->meta)->toMatchArray(['show_hero' => false, 'hero_style' => 'immersive']);
});

it('reveals the hero text and options when the hero is added and saves the choice', function (): void {
    $page = heroPageWithText(['show_hero' => false]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['meta.show_hero' => true])
        ->assertSeeText(__('capell-hero::form.page_hero.text'))
        ->assertFormFieldVisible('meta.hero_style')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->meta)->toHaveKey('show_hero', true);
});

it('shows an older page as having a hero and stores nothing until someone switches it off', function (): void {
    // Themes render a hero when no choice was ever stored, so the editor must agree.
    $page = heroPageWithText([]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['meta.show_hero' => true])
        ->assertSeeText(__('capell-hero::form.page_hero.text'))
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->meta)->not->toHaveKey('show_hero');

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['meta.show_hero' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->meta)->toHaveKey('show_hero', false);
});

it('leaves the hero text to a hero widget placed on the page', function (): void {
    $page = heroPageWithText(['show_hero' => true]);
    WidgetAsset::factory()
        ->widget(Widget::factory()->createOne(['key' => 'hero-banner']))
        ->page($page)
        ->createOne();

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertFormFieldVisible('meta.hero_style')
        ->assertDontSeeText(__('capell-hero::form.page_hero.text'));
});

it('treats a stored null like no choice, so a save without edits keeps the live hero', function (): void {
    // Themes hide the hero only for an explicit false; null still renders it.
    $page = heroPageWithText(['show_hero' => null]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['meta.show_hero' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->meta['show_hero'] ?? null)->not->toBeFalse();
});
