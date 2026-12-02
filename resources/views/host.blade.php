<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $host->name }} | Pahiram</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 text-gray-800 antialiased">

    {{-- Navbar --}}
    <header class="border-b border-gray-200 bg-white">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <a href="/" class="text-2xl font-extrabold text-amber-600">Pahiram</a>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ auth()->user()->is_admin ? url('/admin') : url('/app') }}"
                        class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        Go to Dashboard
                    </a>
                @else
                    <a href="{{ url('/app/login') }}" class="text-sm font-semibold hover:text-amber-600">Log in</a>
                    <a href="{{ url('/app/apply') }}"
                        class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        Sign up
                    </a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-12">

        {{-- Profile card --}}
        <section
            class="flex flex-col items-center gap-6 rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-sm sm:flex-row sm:text-left">
            @if ($host->profile_photo_path)
                <img src="{{ route('host.photo', $host) }}" alt="{{ $host->name }}"
                    class="h-28 w-28 rounded-full object-cover ring-4 ring-amber-100">
            @else
                <div
                    class="flex h-28 w-28 items-center justify-center rounded-full bg-amber-100 text-4xl font-bold text-amber-700">
                    {{ strtoupper(substr($host->first_name ?? $host->name, 0, 1)) }}
                </div>
            @endif

            <div>
                <h1 class="text-3xl font-extrabold">{{ $host->name }}</h1>
                <p class="mt-1 text-gray-600">
                    Barangay {{ $host->barangay?->name ?? 'not set' }}, Lopez, Quezon
                </p>
                <div class="mt-4 flex flex-wrap justify-center gap-3 text-sm sm:justify-start">
                    <span class="rounded-full bg-amber-100 px-3 py-1 font-semibold text-amber-700">
                        Verified member
                    </span>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">
                        Member since {{ $host->created_at->format('F Y') }}
                    </span>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">
                        {{ $items->count() }} {{ \Illuminate\Support\Str::plural('item', $items->count()) }} listed
                    </span>
                </div>
            </div>
        </section>

        {{-- Ratings placeholder --}}
        <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold">Ratings</h2>
            <p class="mt-2 text-gray-500">No reviews yet.</p>
        </section>

        {{-- Items --}}
        <section class="mt-10">
            <h2 class="mb-4 text-2xl font-extrabold">Items from {{ $host->first_name ?? $host->name }}</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                @forelse ($items as $item)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-lg font-bold">{{ $item->name }}</h3>
                            <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                &#8369;{{ number_format($item->price_per_hour, 2) }}/hr
                            </span>
                        </div>
                        @if ($item->price_per_day)
                            <p class="mt-1 text-sm font-semibold text-amber-700">
                                &#8369;{{ number_format($item->price_per_day, 2) }}/day
                                @if ($item->weekly_discount_percent > 0)
                                    &middot; {{ $item->weekly_discount_percent }}% off weekly
                                @endif
                            </p>
                        @endif
                        <p class="mt-1 text-sm font-semibold text-amber-700">
                            @if ((float) $item->security_deposit > 0)
                                &#8369;{{ number_format((float) $item->security_deposit, 2) }} refundable deposit
                            @else
                                No deposit
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $item->category?->name }} &middot; {{ ucfirst($item->condition) }}
                        </p>
                        <p class="mt-3 text-sm text-gray-600">
                            {{ \Illuminate\Support\Str::limit($item->description, 110) }}
                        </p>
                    </div>
                @empty
                    <p
                        class="col-span-full rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-gray-500">
                        This member has no available items right now.
                    </p>
                @endforelse
            </div>
        </section>
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-6 text-center text-sm text-gray-600">
            <span class="font-bold text-amber-600">Pahiram</span> &copy; {{ date('Y') }}. Peer-to-peer rental for Lopez,
            Quezon.
        </div>
    </footer>
</body>

</html>