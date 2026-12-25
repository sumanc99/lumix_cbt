<x-layout title="Dashboard — Lumix CBT">
    <div class="flex min-h-screen flex-col bg-white text-black">
        <header class="flex w-full items-center justify-between border-b border-neutral-200 px-6 py-4 sm:px-10">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-sm font-semibold tracking-[0.18em] text-black uppercase">
                <span class="inline-block size-2.5 bg-black" aria-hidden="true"></span>
                <span>Lumix CBT</span>
            </a>

            <div class="flex items-center gap-4">
                <span class="hidden text-sm text-neutral-500 sm:inline">
                    {{ auth()->user()->name }}
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex cursor-pointer items-center justify-center rounded-md border border-black bg-white px-4 py-2 text-sm font-medium text-black transition hover:bg-black hover:text-white focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center gap-10 px-6 py-12 sm:px-10">
            <div class="flex flex-col gap-2">
                <p class="text-xs font-medium tracking-[0.18em] text-neutral-500 uppercase">
                    Dashboard
                </p>
                <h1 class="text-2xl font-semibold tracking-tight text-black sm:text-3xl">
                    Welcome, {{ auth()->user()->name }}
                </h1>
                <p class="text-sm text-neutral-500">
                    Manage your students and computer-based tests from one place.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <section class="flex flex-col justify-between gap-8 rounded-md border border-neutral-200 bg-white p-6 transition hover:border-black">
                    <div class="flex flex-col gap-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium tracking-[0.15em] text-neutral-500 uppercase">
                                Students
                            </span>
                            <span class="inline-block size-2 bg-black" aria-hidden="true"></span>
                        </div>

                        <div class="flex flex-col gap-1">
                            <p class="font-mono text-4xl font-semibold tracking-tight text-black">
                                {{ $studentCount }}
                            </p>
                            <p class="text-sm text-neutral-500">
                                Registered students and exam access records.
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-neutral-200 pt-4">
                        <a
                            href="#"
                            class="inline-flex items-center gap-2 text-sm font-medium text-black transition hover:opacity-70 focus:outline-none focus:underline"
                        >
                            <span>Manage Students</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </section>

                <section class="flex flex-col justify-between gap-8 rounded-md border border-neutral-200 bg-white p-6 transition hover:border-black">
                    <div class="flex flex-col gap-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium tracking-[0.15em] text-neutral-500 uppercase">
                                CBT
                            </span>
                            <span class="inline-block size-2 bg-black" aria-hidden="true"></span>
                        </div>

                        <div class="flex flex-col gap-1">
                            <p class="font-mono text-4xl font-semibold tracking-tight text-black">
                                {{ $cbtCount }}
                            </p>
                            <p class="text-sm text-neutral-500">
                                Computer-based tests, questions, and results.
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-neutral-200 pt-4">
                        <a
                            href="#"
                            class="inline-flex items-center gap-2 text-sm font-medium text-black transition hover:opacity-70 focus:outline-none focus:underline"
                        >
                            <span>Manage CBTs</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </section>
            </div>
        </main>

        <footer class="px-6 py-5 text-center text-xs text-neutral-400">
            &copy; {{ date('Y') }} Lumix CBT
        </footer>
    </div>
</x-layout>
