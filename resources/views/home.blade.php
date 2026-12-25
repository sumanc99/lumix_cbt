<x-layout title="Lumix CBT">
    <div class="flex min-h-screen flex-col bg-white text-black">
        <header class="flex w-full items-center justify-between border-b border-neutral-200 px-6 py-4 sm:px-10">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-sm font-semibold tracking-[0.18em] text-black uppercase">
                <span class="inline-block size-2.5 bg-black" aria-hidden="true"></span>
                <span>Lumix CBT</span>
            </a>

            @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center justify-center rounded-md border border-black bg-white px-4 py-2 text-sm font-medium text-black transition hover:bg-black hover:text-white focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                >
                    Dashboard
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="inline-flex items-center justify-center rounded-md border border-black bg-white px-4 py-2 text-sm font-medium text-black transition hover:bg-black hover:text-white focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                >
                    Sign in
                </a>
            @endauth
        </header>

        <main class="flex flex-1 items-center justify-center px-6 py-12">
            <div class="flex w-full max-w-sm flex-col gap-8">
                <div class="flex flex-col gap-2 text-center">
                    <h1 class="text-2xl font-semibold tracking-tight text-black sm:text-3xl">
                        Enter Access Code
                    </h1>
                    <p class="text-sm text-neutral-500">
                        Provide your exam access code to begin your session.
                    </p>
                </div>

                <form action="#" method="POST" class="flex flex-col gap-4">
                    @csrf

                    <div class="flex flex-col gap-2">
                       
                        <input
                            id="access_code"
                            name="access_code"
                            type="text"
                            value="{{ old('access_code') }}"
                            placeholder="Enter access code"
                            autocomplete="off"
                            spellcheck="false"
                            required
                            autofocus
                            class="w-full rounded-md border border-neutral-300 bg-white px-4 py-3.5 text-center font-mono text-base tracking-[0.2em] text-black uppercase transition placeholder:font-sans placeholder:tracking-normal placeholder:normal-case placeholder:text-neutral-400 focus:border-black focus:outline-none focus:ring-1 focus:ring-black"
                        >
                        @error('access_code')
                            <p class="text-center text-xs font-medium text-black">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-black px-5 py-3.5 text-sm font-medium tracking-wide text-white transition hover:bg-neutral-800 active:bg-neutral-900 focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                    >
                        Start
                    </button>
                </form>
            </div>
        </main>

        <footer class="px-6 py-5 text-center text-xs text-neutral-400">
            &copy; {{ date('Y') }} Lumix CBT
        </footer>
    </div>
</x-layout>
