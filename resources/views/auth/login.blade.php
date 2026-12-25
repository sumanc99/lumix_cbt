<x-layout title="Sign In — Lumix CBT">
    <div class="flex min-h-screen flex-col bg-white text-black">
        <header class="flex w-full items-center justify-between border-b border-neutral-200 px-6 py-4 sm:px-10">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-sm font-semibold tracking-[0.18em] text-black uppercase">
                <span class="inline-block size-2.5 bg-black" aria-hidden="true"></span>
                <span>Lumix CBT</span>
            </a>

            <a
                href="{{ route('home') }}"
                class="inline-flex items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-medium text-black transition hover:border-black focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
            >
                Back
            </a>
        </header>

        <main class="flex flex-1 items-center justify-center px-6 py-12">
            <div class="flex w-full max-w-sm flex-col gap-8">
                <div class="flex flex-col gap-2 text-center">
                    <h1 class="text-2xl font-semibold tracking-tight text-black sm:text-3xl">
                        Sign in
                    </h1>
                    <p class="text-sm text-neutral-500">
                        Enter your email and password to continue.
                    </p>
                </div>

                <form action="{{ route('login.store') }}" method="POST" class="flex flex-col gap-5">
                    @csrf

                    <div class="flex flex-col gap-2">
                        <label for="email" class="text-xs font-medium tracking-[0.15em] text-neutral-600 uppercase">
                            Email
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="you@example.com"
                            autocomplete="email"
                            required
                            autofocus
                            class="w-full rounded-md border border-neutral-300 bg-white px-4 py-3 text-sm text-black transition placeholder:text-neutral-400 focus:border-black focus:outline-none focus:ring-1 focus:ring-black"
                        >
                        @error('email')
                            <p class="text-xs font-medium text-black">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="password" class="text-xs font-medium tracking-[0.15em] text-neutral-600 uppercase">
                            Password
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                            class="w-full rounded-md border border-neutral-300 bg-white px-4 py-3 text-sm text-black transition placeholder:text-neutral-400 focus:border-black focus:outline-none focus:ring-1 focus:ring-black"
                        >
                        @error('password')
                            <p class="text-xs font-medium text-black">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-black px-5 py-3.5 text-sm font-medium tracking-wide text-white transition hover:bg-neutral-800 active:bg-neutral-900 focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                    >
                        Sign in
                    </button>
                </form>
            </div>
        </main>

        <footer class="px-6 py-5 text-center text-xs text-neutral-400">
            &copy; {{ date('Y') }} Lumix CBT
        </footer>
    </div>
</x-layout>
