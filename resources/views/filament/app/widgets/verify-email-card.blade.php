<x-filament::section style="border-left: 4px solid #f59e0b;">
    <x-slot name="heading">
        <span style="color: #92400e;">Verify your email</span>
    </x-slot>

    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
        <p style="margin: 0;">
            You can keep using Pahiram, but you will need a verified email before you can book items.
            We sent a link to {{ $this->getMaskedEmail() }}.
        </p>

        <x-filament::button
            color="warning"
            wire:click="resendVerificationEmail"
            wire:loading.attr="disabled"
            wire:target="resendVerificationEmail"
        >
            Resend verification email
        </x-filament::button>
    </div>
</x-filament::section>
