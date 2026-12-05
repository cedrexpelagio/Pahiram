<?php

namespace App\Filament\App\Pages;

use App\Models\Item;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class ItemFeed extends Page
{
    private const INITIAL_PAGE_SIZE = 6;

    private const LOAD_MORE_STEP = 6;

    private const MAX_ITEMS = 90;

    protected static ?string $navigationLabel = 'Item Feed';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Item Feed';

    protected static ?string $slug = 'item-feed';

    protected string $view = 'filament.app.pages.item-feed';

    public int $perPage = self::INITIAL_PAGE_SIZE;

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + self::LOAD_MORE_STEP, self::MAX_ITEMS);

        unset($this->fetchedItems);
    }

    #[Computed]
    public function fetchedItems(): Collection
    {
        return Item::query()
            ->with([
                'user:id,first_name,last_name,barangay_id,profile_photo_path',
                'user.barangay',
                'category',
                'barangay',
                'tags',
            ])
            ->where('is_available', true)
            ->whereNull('hidden_at')
            ->where('user_id', '!=', auth()->id())
            ->whereHas('user', fn (Builder $query) => $query
                ->where('status', 'approved')
                ->where('is_admin', false)
                ->whereNull('deactivated_at'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($this->perPage + 1)
            ->get();
    }

    #[Computed]
    public function items(): Collection
    {
        return $this->fetchedItems->take($this->perPage);
    }

    #[Computed]
    public function hasMore(): bool
    {
        return $this->fetchedItems->count() > $this->perPage;
    }
}
