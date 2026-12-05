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

        {{-- Host ratings --}}
        <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold">Host ratings</h2>
                    @if ($host->host_reviews_count > 0)
                        <p class="mt-2 text-sm text-gray-600">
                            <span class="font-bold text-amber-600">{{ number_format((float) $host->host_reviews_avg_rating, 1) }} / 5</span>
                            <span class="text-amber-500" aria-label="{{ round($host->host_reviews_avg_rating) }} out of 5 stars">
                                {{ str_repeat('★', (int) round($host->host_reviews_avg_rating)) }}{{ str_repeat('☆', 5 - (int) round($host->host_reviews_avg_rating)) }}
                            </span>
                            &middot; {{ $host->host_reviews_count }} {{ \Illuminate\Support\Str::plural('rating', $host->host_reviews_count) }}
                        </p>
                    @else
                        <p class="mt-2 text-sm text-gray-500">No ratings yet.</p>
                    @endif
                </div>
            </div>

            @if (session('status'))
                <p class="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800" role="status">
                    {{ session('status') }}
                </p>
            @endif

            @if ($canReviewHost)
                <form method="POST" action="{{ route('host.reviews.store', $host) }}" class="mt-5 rounded-xl bg-gray-50 p-4">
                    @csrf
                    <h3 class="font-semibold">{{ $existingReview ? 'Update your rating' : 'Rate this host' }}</h3>
                    <fieldset class="mt-3">
                        <legend class="text-sm font-medium text-gray-700">Your rating</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (range(1, 5) as $rating)
                                <label class="cursor-pointer rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm hover:border-amber-400">
                                    <input class="mr-1 accent-amber-600" type="radio" name="rating" value="{{ $rating }}"
                                        @checked((int) old('rating', $existingReview?->rating) === $rating)>
                                    <span>{{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('rating')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <label for="review-comment" class="mt-4 block text-sm font-medium text-gray-700">Comment (optional)</label>
                    <textarea id="review-comment" name="comment" rows="3" maxlength="1000"
                        class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500"
                        placeholder="Share how your experience went">{{ old('comment', $existingReview?->comment) }}</textarea>
                    @error('comment')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="mt-3 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        {{ $existingReview ? 'Update rating' : 'Submit rating' }}
                    </button>
                </form>
            @elseif (! auth()->check())
                <p class="mt-4 text-sm text-gray-600">
                    <a href="{{ url('/app/login') }}" class="font-semibold text-amber-700 hover:text-amber-800">Log in</a>
                    with an approved member account to leave a rating.
                </p>
            @endif

            @if ($host->hostReviews->isNotEmpty())
                <div class="mt-6 divide-y divide-gray-100">
                    @foreach ($host->hostReviews as $review)
                        <article class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-semibold">{{ $review->reviewer?->name ?? 'Former member' }}</h3>
                                <time class="text-xs text-gray-500" datetime="{{ $review->created_at->toDateString() }}">
                                    {{ $review->created_at->format('M j, Y') }}
                                </time>
                            </div>
                            <p class="mt-1 text-amber-500" aria-label="{{ $review->rating }} out of 5 stars">
                                {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                            </p>
                            @if ($review->comment)
                                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $review->comment }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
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
