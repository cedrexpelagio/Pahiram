<x-filament-panels::page.simple>
    <form wire:submit="submit" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-col gap-3">
            <x-filament::button
                type="submit"
                class="w-full"
                wire:loading.attr="disabled"
                wire:target="submit"
            >
                <span wire:loading.remove wire:target="submit">
                    {{ $this->resubmitId ? 'Resubmit application' : 'Submit application' }}
                </span>
                <span wire:loading wire:target="submit">
                    Submitting...
                </span>
            </x-filament::button>

            <div class="text-center text-sm">
                <x-filament::link :href="route('filament.app.auth.login')">
                    Back to login
                </x-filament::link>
            </div>
        </div>
    </form>
</x-filament-panels::page.simple>
