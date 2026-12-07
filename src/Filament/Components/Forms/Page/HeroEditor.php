<?php

declare(strict_types=1);

namespace Capell\Hero\Filament\Components\Forms\Page;

use Capell\Admin\Enums\TinyEditorProfile;
use Capell\Admin\Filament\Components\Forms\ContentEditor;
use Capell\Admin\Filament\Components\Forms\Editor\ContentBuilder;
use Capell\Admin\Filament\Components\Forms\Editor\RichEditor;
use Capell\Admin\Filament\Components\Forms\Editor\TinyEditor;
use Capell\Core\Contracts\Pageable;
use Capell\Core\Models\Translation;
use Capell\LayoutBuilder\Models\WidgetAsset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;

/**
 * The per-language hero text. It shows while the page's "Add hero" switch is
 * on, and stays out of the way when a hero widget on the page supplies it.
 */
class HeroEditor extends Group
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->statePath('meta')
            ->columnSpanFull()
            ->visible(function (null|Translation|Pageable $record, Get $get): bool {
                if ($record === null) {
                    return false;
                }

                $page = $record instanceof Pageable ? $record : $record->translatable;

                if (! $page instanceof Pageable) {
                    return false;
                }

                // This group sits in a translation row: two levels up is the page form.
                return (bool) $get('../../meta.show_hero') && ! $this->hasPageWidgetHeroAssets($page);
            })
            ->schema([
                ContentEditor::make('hero')
                    ->label(__('capell-hero::form.page_hero.text'))
                    ->tap(
                        fn (ContentBuilder|RichEditor|TinyEditor $component): ContentBuilder|RichEditor|TinyEditor => $component instanceof TinyEditor
                            ? $component->profile(TinyEditorProfile::Simple->value)
                            : $component,
                    ),
            ]);
    }

    protected function hasPageWidgetHeroAssets(Pageable $page): bool
    {
        $cache = cache();

        if (method_exists($cache, 'memo')) {
            $cache = $cache->memo();
        }

        return $cache->rememberForever(
            sprintf('page-%d-has-hero-widget-assets', $page->id),
            function () use ($page): bool {
                /** @var class-string<WidgetAsset> $model */
                $model = WidgetAsset::class;

                return $model::query()
                    ->where('pageable_type', $page->getMorphClass())
                    ->where('pageable_id', $page->getKey())
                    ->whereHas('widget', fn (Builder $query): Builder => $query->whereLike('key', 'hero%'))
                    ->exists();
            },
        );
    }
}
