import { Form, Head, Link } from '@inertiajs/react';

function formatTime(totalSeconds) {
    const mins = Math.floor(totalSeconds / 60);
    const secs = totalSeconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

export default function AssessmentInstructions({ student, assessment, canResume = false, remainingSeconds = null }) {
    return (
        <>
            <Head title={assessment.title} />

            <div className="flex min-h-screen flex-col bg-white text-black">
                <header className="flex w-full items-center justify-between border-b border-neutral-200 px-6 py-4 sm:px-10">
                    <div className="inline-flex items-center gap-2.5 text-sm font-semibold tracking-[0.18em] text-black uppercase">
                        <span className="inline-block size-2.5 bg-black" aria-hidden="true" />
                        <span>Lumix CBT</span>
                    </div>

                    <div className="flex items-center gap-4">
                        <span className="hidden text-sm text-neutral-500 sm:inline">
                            {student.fullname}
                        </span>
                        <Link
                            href="/cbt/exit"
                            method="post"
                            as="button"
                            className="inline-flex cursor-pointer items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-medium text-black transition hover:border-black focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2"
                        >
                            Exit
                        </Link>
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-2xl flex-1 flex-col justify-center gap-8 px-6 py-12 sm:px-10">
                    <div className="flex flex-col gap-3">
                        <div className="flex flex-wrap items-center gap-2">
                            {assessment.category && (
                                <span className="rounded border border-black px-2.5 py-0.5 text-xs font-medium tracking-[0.12em] uppercase">
                                    {assessment.category}
                                </span>
                            )}
                            {assessment.type_name && (
                                <span className="text-xs font-medium tracking-[0.12em] text-neutral-500 uppercase">
                                    {assessment.type_name}
                                </span>
                            )}
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight text-black sm:text-3xl">
                            {assessment.title}
                        </h1>
                        <p className="text-sm text-neutral-500">
                            {student.fullname}
                            {student.admission_number ? ` (${student.admission_number})` : ''}
                            {student.class_name ? ` — ${student.class_name}` : ''}
                        </p>
                    </div>

                    <div className="grid grid-cols-2 gap-4 rounded-md border border-neutral-200 p-5 sm:grid-cols-4">
                        <div className="flex flex-col gap-1">
                            <span className="text-xs tracking-[0.12em] text-neutral-500 uppercase">Subject</span>
                            <span className="text-sm font-medium text-black">{assessment.subject ?? '—'}</span>
                        </div>
                        <div className="flex flex-col gap-1">
                            <span className="text-xs tracking-[0.12em] text-neutral-500 uppercase">Duration</span>
                            <span className="font-mono text-sm font-medium text-black">{assessment.duration} min</span>
                        </div>
                        <div className="flex flex-col gap-1">
                            <span className="text-xs tracking-[0.12em] text-neutral-500 uppercase">Questions</span>
                            <span className="font-mono text-sm font-medium text-black">{assessment.total_questions}</span>
                        </div>
                        <div className="flex flex-col gap-1">
                            <span className="text-xs tracking-[0.12em] text-neutral-500 uppercase">Total Marks</span>
                            <span className="font-mono text-sm font-medium text-black">{assessment.total_marks}</span>
                        </div>
                    </div>

                    {canResume && remainingSeconds !== null && (
                        <div className="rounded-md border border-black bg-neutral-50 px-4 py-3 text-sm text-black">
                            You have an assessment already in progress. Remaining time:{' '}
                            <span className="font-mono font-semibold">{formatTime(remainingSeconds)}</span>.
                        </div>
                    )}

                    {assessment.instructions && (
                        <section className="flex flex-col gap-2 rounded-md border border-neutral-200 p-5">
                            <h2 className="text-xs font-semibold tracking-[0.15em] text-neutral-600 uppercase">
                                Instructions
                            </h2>
                            <p className="whitespace-pre-line text-sm leading-relaxed text-neutral-700">
                                {assessment.instructions}
                            </p>
                        </section>
                    )}

                    <Form action="/cbt/start" method="post" className="flex flex-col gap-4 border-t border-neutral-200 pt-6">
                        {({ errors, processing }) => (
                            <>
                                {errors.access_code && (
                                    <p className="text-sm font-medium text-black">{errors.access_code}</p>
                                )}

                                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <Link
                                        href="/cbt/exit"
                                        method="post"
                                        as="button"
                                        className="inline-flex cursor-pointer items-center justify-center rounded-md border border-neutral-300 bg-white px-5 py-3 text-sm font-medium text-black transition hover:border-black"
                                    >
                                        Cancel
                                    </Link>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="inline-flex cursor-pointer items-center justify-center rounded-md bg-black px-6 py-3 text-sm font-medium tracking-wide text-white transition hover:bg-neutral-800 active:bg-neutral-900 focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {processing
                                            ? 'Loading...'
                                            : canResume
                                                ? 'Resume Assessment'
                                                : 'Start Assessment'}
                                    </button>
                                </div>
                            </>
                        )}
                    </Form>
                </main>

                <footer className="px-6 py-5 text-center text-xs text-neutral-400">
                    &copy; {new Date().getFullYear()} Lumix CBT
                </footer>
            </div>
        </>
    );
}
