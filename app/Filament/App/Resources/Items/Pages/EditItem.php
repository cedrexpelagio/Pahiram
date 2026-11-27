<?php

namespace App\Filament\App\Resources\Items\Pages;

use App\Filament\App\Resources\Items\ItemResource;
use App\Models\Item;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    protected array $oldPhotos = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('Are you sure you want to delete this item? It cannot be restored.'),
        ];
    }

    protected function beforeSave(): void
    {
        $this->oldPhotos = $this->getRecord()->photos ?? [];
    }

    protected function afterSave(): void
    {
        $item = $this->getRecord();
        $removed = array_diff($this->oldPhotos, $item->photos ?? []);

        DB::afterCommit(function () use ($item, $removed) {
            foreach ($removed as $path) {
                $usedElsewhere = Item::withTrashed()
                    ->whereKeyNot($item->getKey())
                    ->whereJsonContains('photos', $path)
                    ->exists();

                if ($item->isOwnPhotoPath($path) && ! $usedElsewhere) {
                    Storage::disk('local')->delete($path);
                }
            }
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
