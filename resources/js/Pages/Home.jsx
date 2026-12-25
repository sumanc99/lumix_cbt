import { Form, Head } from '@inertiajs/react';

export default function Home({ adminLoginUrl = '/admin/login' }) {
    return (
        <>
            <Head title="Access Code" />

            <div className="flex min-h-screen flex-col bg-white text-black">
                <header className="flex w-full items-center justify-between border-b border-neutral-200 px-6 py-4 sm:px-10">
                    <div className="inline-flex items-center gap-2.5 text-sm font-semibold tracking-[0.18em] text-black uppercase">
                        <span className="inline-block size-2.5 bg-black" aria-hidden="true" />
                        <span>Lumix CBT</span>
                    </div>

                    <a
                        href={adminLoginUrl}
                        className="inline-flex items-center justify-center rounded-md border border-black bg-white px-4 py-2 text-sm font-medium text-black transition hover:bg-black hover:text-white focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                    >
                        Sign in
                    </a>
                </header>

                <main className="flex flex-1 items-center justify-center px-6 py-12">
                    <div className="flex w-full max-w-sm flex-col gap-8">
                        <div className="flex flex-col gap-2 text-center">
                            <h1 className="text-2xl font-semibold tracking-tight text-black sm:text-3xl">
                                Enter Access Code
                            </h1>
                            <p className="text-sm text-neutral-500">
                                Provide the access code issued for your test or examination.
                            </p>
                        </div>

                        <Form action="/access-code" method="post" className="flex flex-col gap-4">
                            {({ errors, processing }) => (
                                <>
                                    <div className="flex flex-col gap-2">
                                        <label
                                            htmlFor="access_code"
                                            className="text-xs font-medium tracking-[0.15em] text-neutral-600 uppercase"
                                        >
                                            Access Code
                                        </label>
                                        <input
                                            id="access_code"
                                            name="access_code"
                                            type="text"
                                            placeholder="Enter access code"
                                            autoComplete="off"
                                            spellCheck={false}
                                            required
                                            autoFocus
                                            className="w-full rounded-md border border-neutral-300 bg-white px-4 py-3.5 text-center font-mono text-base tracking-[0.2em] text-black uppercase transition placeholder:font-sans placeholder:tracking-normal placeholder:normal-case placeholder:text-neutral-400 focus:border-black focus:outline-none focus:ring-1 focus:ring-black"
                                        />
                                        {errors.access_code && (
                                            <p className="text-center text-xs font-medium text-black">
                                                {errors.access_code}
                                            </p>
                                        )}
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-black px-5 py-3.5 text-sm font-medium tracking-wide text-white transition hover:bg-neutral-800 active:bg-neutral-900 focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {processing ? 'Verifying...' : 'Start'}
                                    </button>
                                </>
                            )}
                        </Form>
                    </div>
                </main>

                <footer className="px-6 py-5 text-center text-xs text-neutral-400">
                    &copy; {new Date().getFullYear()} Lumix CBT
                </footer>
            </div>
        </>
    );
}
