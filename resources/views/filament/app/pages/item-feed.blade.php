<x-filament-panels::page>
    @php($items = $this->items)
    <div style="max-width: 640px; margin: 0 auto; width: 100%;">
        @forelse ($items as $item)
            @php($photos = array_values($item->photos ?? []))
            <x-filament::section wire:key="item-{{ $item->id }}" style="margin-bottom: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem; min-width: 0;">
                    @if ($item->user?->profile_photo_path)
                        <img src="{{ route('host.photo', $item->user) }}" alt="{{ $item->user->first_name }} {{ $item->user->last_name }}"
                            loading="lazy" decoding="async" style="width: 2.75rem; height: 2.75rem; border-radius: 9999px; object-fit: cover; flex: none;">
                    @else
                        <div aria-hidden="true" style="width: 2.75rem; height: 2.75rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: #fef3c7; color: #92400e; font-weight: 700; flex: none;">
                            {{ strtoupper(substr($item->user?->first_name ?? $item->user?->name ?? '?', 0, 1)) }}
                        </div>
                    @endif
                    <div style="min-width: 0; flex: 1;">
                        <a href="{{ route('host.show', $item->user) }}" style="font-weight: 700; text-decoration: none;">
                            {{ trim(($item->user?->first_name ?? '') . ' ' . ($item->user?->last_name ?? '')) ?: $item->user?->name }}
                        </a>
                        <div style="font-size: 0.875rem; opacity: 0.72;">
                            {{ $item->user?->barangay?->name ? 'Barangay ' . $item->user->barangay->name : 'Member' }}
                            · {{ $item->created_at?->diffForHumans() }}
                        </div>
                    </div>
                </div>

                @if (count($photos) > 0)
                    <div style="position: relative; margin-bottom: 1rem;">
                        <img src="{{ route('item.photo.thumb', [$item, 0]) }}" alt="{{ $item->name }}"
                            loading="{{ $loop->index < 2 ? 'eager' : 'lazy' }}" decoding="async" @if ($loop->first) fetchpriority="high" @endif
                            style="aspect-ratio: 4 / 3; object-fit: cover; width: 100%; border-radius: 0.75rem; display: block;">
                        @if (count($photos) > 1)
                            <div style="position: absolute; right: 0.75rem; bottom: 0.75rem;">
                                <x-filament::badge color="gray">+{{ count($photos) - 1 }} photos</x-filament::badge>
                            </div>
                        @endif
                    </div>
                @else
                    <div aria-label="No item photo" style="aspect-ratio: 4 / 3; width: 100%; border-radius: 0.75rem; background: #f3f4f6; margin-bottom: 1rem;"></div>
                @endif

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; min-width: 0;">
                    <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0; overflow-wrap: anywhere;">{{ $item->name }}</h2>
                    @if ($item->category)
                        <x-filament::badge color="warning">{{ $item->category->name }}</x-filament::badge>
                    @endif
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 0.375rem; margin-top: 0.625rem; min-width: 0;">
                    @foreach ($item->tags->take(3) as $tag)
                        <x-filament::badge color="gray">{{ $tag->name }}</x-filament::badge>
                    @endforeach
                    @if ($item->tags->count() > 3)
                        <x-filament::badge color="gray">+{{ $item->tags->count() - 3 }}</x-filament::badge>
                    @endif
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem;">
                    <x-filament::badge color="gray">{{ \App\Models\Item::CONDITIONS[$item->condition] ?? $item->condition }}</x-filament::badge>
                    <x-filament::badge color="warning">&#8369;{{ number_format((float) $item->price_per_hour, 2) }} / hour</x-filament::badge>
                    @if ($item->price_per_day !== null)
                        <x-filament::badge color="warning">&#8369;{{ number_format((float) $item->price_per_day, 2) }} / day</x-filament::badge>
                    @endif
                    @if ($item->weekly_discount_percent > 0)
                        <x-filament::badge color="success">Weekly -{{ number_format($item->weekly_discount_percent) }}%</x-filament::badge>
                    @endif
                    @if ((float) $item->security_deposit > 0)
                        <x-filament::badge color="gray">&#8369;{{ number_format((float) $item->security_deposit, 2) }} refundable deposit</x-filament::badge>
                    @else
                        <x-filament::badge color="gray">No deposit</x-filament::badge>
                    @endif
                </div>

                <p style="margin: 0.75rem 0 0; overflow-wrap: anywhere;">{{ \Illuminate\Support\Str::limit($item->description ?? '', 120) }}</p>
                <p style="margin: 0.5rem 0 0; font-size: 0.875rem; opacity: 0.75;">Pickup: {{ $item->barangay?->name ?? 'Not specified' }}</p>

                <div style="margin-top: 1rem;">
                    <x-filament::button :href="route('host.show', $item->user)" tag="a" color="gray" size="sm">View host</x-filament::button>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p style="margin: 0; text-align: center; padding: 1.5rem;">No items to show yet. Check back soon.</p>
            </x-filament::section>
        @endforelse

        @if ($items->isNotEmpty())
            <div style="display: flex; flex-direction: column; align-items: center; gap: 0.75rem; padding: 0.75rem 0 1.5rem;">
                @if ($this->hasMore && $perPage < 90)
                    <x-filament::button wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore" color="gray">
                        Load more
                    </x-filament::button>
                    <div wire:loading wire:target="loadMore" style="display: flex; align-items: center; gap: 0.5rem;">
                        <x-filament::loading-indicator />
                        <span>Loading more items…</span>
                    </div>
                @elseif ($perPage >= 90 && $this->hasMore)
                    <p style="margin: 0;">That's all for now.</p>
                @else
                    <p style="margin: 0;">You're all caught up.</p>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>