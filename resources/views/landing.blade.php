<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pahiram: Rent from your neighbors</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 antialiased">

    {{-- Navbar --}}
    <header class="sticky top-0 z-50 border-b border-gray-200 bg-white/90 backdrop-blur">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <a href="/" class="text-2xl font-extrabold text-amber-600">Pahiram</a>

            <div class="hidden items-center gap-6 text-sm font-medium md:flex">
                <a href="#categories" class="hover:text-amber-600">Categories</a>
                <a href="#how" class="hover:text-amber-600">How it works</a>
                <a href="#faq" class="hover:text-amber-600">FAQ</a>
            </div>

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

    {{-- Hero --}}
    <section class="bg-gradient-to-b from-amber-50 to-gray-50">
        <div class="mx-auto max-w-6xl px-4 py-20 text-center md:py-28">
            <p class="mb-4 inline-block rounded-full bg-amber-100 px-4 py-1 text-sm font-semibold text-amber-700">
                Lopez, Quezon
            </p>
            <h1 class="text-4xl font-extrabold tracking-tight md:text-6xl">
                Rent what you need,<br>
                <span class="text-amber-600">from your neighbors.</span>
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg text-gray-600">
                Tools, gadgets, and gear from people in your barangay. Borrow what you need
                for a day, and earn from the things you already own.
            </p>

            <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                <a href="{{ url('/app/apply') }}"
                   class="w-full rounded-xl bg-amber-600 px-8 py-3 font-semibold text-white shadow hover:bg-amber-700 sm:w-auto">
                    Get started
                </a>
                <a href="#how"
                   class="w-full rounded-xl border border-gray-300 bg-white px-8 py-3 font-semibold hover:border-amber-600 sm:w-auto">
                    How it works
                </a>
            </div>
        </div>
    </section>
        {{-- Categories --}}
    <section id="categories" class="scroll-mt-20 mx-auto max-w-6xl px-4 py-16">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold">Browse by category</h2>
            <p class="mt-2 text-gray-600">Find the gear you need, from tools to party supplies.</p>
        </div>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($categories as $category)
                <a href="{{ url('/app/apply') }}"
                   class="group rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm transition hover:border-amber-500 hover:shadow-md">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-xl font-bold text-amber-700 group-hover:bg-amber-600 group-hover:text-white">
                        {{ strtoupper(substr($category->name, 0, 1)) }}
                    </div>
                    <p class="font-semibold">{{ $category->name }}</p>
                </a>
            @empty
                <p class="col-span-full text-center text-gray-500">No categories yet.</p>
            @endforelse
        </div>
    </section>    {{-- Stats --}}
    <section class="bg-amber-600">
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-6 px-4 py-12 text-center text-white sm:grid-cols-3">
            <div>
                <p class="text-4xl font-extrabold">{{ number_format($stats['items']) }}</p>
                <p class="mt-1 text-amber-100">Items available</p>
            </div>
            <div>
                <p class="text-4xl font-extrabold">{{ number_format($stats['members']) }}</p>
                <p class="mt-1 text-amber-100">Verified members</p>
            </div>
            <div>
                <p class="text-4xl font-extrabold">{{ number_format($stats['categories']) }}</p>
                <p class="mt-1 text-amber-100">Categories</p>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="scroll-mt-20 mx-auto max-w-6xl px-4 py-16"></section>
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold">How it works</h2>
            <p class="mt-2 text-gray-600">Three simple steps, and everything is handled in person.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-600 text-xl font-bold text-white">1</div>
                <h3 class="text-lg font-bold">Browse</h3>
                <p class="mt-2 text-gray-600">Search items from verified neighbors in your barangay.</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-600 text-xl font-bold text-white">2</div>
                <h3 class="text-lg font-bold">Book</h3>
                <p class="mt-2 text-gray-600">Pick your time, send a request, and meet the owner to pick it up.</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-600 text-xl font-bold text-white">3</div>
                <h3 class="text-lg font-bold">Return</h3>
                <p class="mt-2 text-gray-600">Bring it back on time, pay face to face, and leave a review.</p>
            </div>
        </div>
    </section>

        {{-- FAQ --}}
    <section id="faq" class="scroll-mt-20 mx-auto max-w-3xl px-4 py-16">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold">Frequently asked questions</h2>
        </div>

        <div class="space-y-3">
            <details class="group rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer items-center justify-between font-semibold">
                    Who can use Pahiram?
                    <span class="text-amber-600 transition group-open:rotate-45">+</span>
                </summary>
                <p class="mt-3 text-gray-600">Residents of Lopez, Quezon. Every account is reviewed by an admin, using a valid ID and a photo of you holding it, before you can sign in.</p>
            </details>

            <details class="group rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer items-center justify-between font-semibold">
                    How do I pay?
                    <span class="text-amber-600 transition group-open:rotate-45">+</span>
                </summary>
                <p class="mt-3 text-gray-600">Payment is face to face. You pay the owner in cash when you pick up the item, and the owner records it in the app.</p>
            </details>

            <details class="group rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer items-center justify-between font-semibold">
                    Can I rent out my own things?
                    <span class="text-amber-600 transition group-open:rotate-45">+</span>
                </summary>
                <p class="mt-3 text-gray-600">Yes. Every member can both rent and list items from the same account. Add photos, set your price, and the admin keeps listings in check.</p>
            </details>

            <details class="group rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer items-center justify-between font-semibold">
                    What if an item is damaged?
                    <span class="text-amber-600 transition group-open:rotate-45">+</span>
                </summary>
                <p class="mt-3 text-gray-600">The owner can report the damage, and either side can open a dispute that an admin reviews.</p>
            </details>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="border-t border-gray-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-gray-600 sm:flex-row">
            <p><span class="font-bold text-amber-600">Pahiram</span> &copy; {{ date('Y') }}. Peer-to-peer rental for Lopez, Quezon.</p>
            <div class="flex gap-6">
                <a href="{{ url('/app/login') }}" class="hover:text-amber-600">Log in</a>
                <a href="{{ url('/app/apply') }}" class="hover:text-amber-600">Sign up</a>
                <a href="#categories" class="hover:text-amber-600">Categories</a>
            </div>
        </div>
    </footer>

</body>
</html>