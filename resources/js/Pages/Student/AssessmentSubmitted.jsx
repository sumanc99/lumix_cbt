import { Head, Link } from '@inertiajs/react';

export default function AssessmentSubmitted({ student, assessment, submission, result = null }) {
    return (
        <>
            <Head title={`Submitted — ${assessment.title}`} />

            <div className="flex min-h-screen flex-col bg-white text-black">
                <header className="flex w-full items-center justify-between border-b border-neutral-200 px-6 py-4 sm:px-10">
                    <div className="inline-flex items-center gap-2.5 text-sm font-semibold tracking-[0.18em] text-black uppercase">
                        <span className="inline-block size-2.5 bg-black" aria-hidden="true" />
                        <span>Lumix CBT</span>
                    </div>

                    <span className="text-sm text-neutral-500">{student.fullname}</span>
                </header>

                <main className="mx-auto flex w-full max-w-xl flex-1 flex-col justify-center gap-8 px-6 py-12 sm:px-10">
                    <div className="flex flex-col gap-3 text-center">
                        <div className="flex items-center justify-center gap-2">
                            {assessment.category && (
                                <span className="rounded border border-black px-2.5 py-0.5 text-xs font-medium tracking-[0.12em] uppercase">
                                    {assessment.category}
                                </span>
                            )}
                            <span className="rounded bg-black px-2.5 py-0.5 text-xs font-medium tracking-[0.12em] text-white uppercase">
                                {submission.status}
                            </span>
                        </div>

                        <h1 className="text-2xl font-semibold tracking-tight text-black sm:text-3xl">
                            Assessment Submitted
                        </h1>
                        <p className="text-sm text-neutral-500">
                            {assessment.title}
                            {assessment.subject ? ` • ${assessment.subject}` : ''}
                        </p>
                    </div>

                    <div className="flex flex-col gap-3 rounded-md border border-neutral-200 p-5 text-sm">
                        <div className="flex items-center justify-between">
                            <span className="text-neutral-500">Student</span>
                            <span className="font-medium text-black">
                                {student.fullname}
                                {student.admission_number ? ` (${student.admission_number})` : ''}
                            </span>
                        </div>
                        <div className="flex items-center justify-between">
                            <span className="text-neutral-500">Questions Answered</span>
                            <span className="font-mono font-medium text-black">
                                {submission.answered_count} / {submission.total_questions}
                            </span>
                        </div>
                        {submission.submitted_at && (
                            <div className="flex items-center justify-between">
                                <span className="text-neutral-500">Submitted At</span>
                                <span className="font-medium text-black">{submission.submitted_at}</span>
                            </div>
                        )}
                    </div>

                    {result !== null ? (
                        <section className="flex flex-col gap-5 rounded-md border border-black p-6">
                            <div className="flex flex-col gap-1 text-center">
                                <span className="text-xs font-medium tracking-[0.15em] text-neutral-500 uppercase">
                                    Your Score
                                </span>
                                <p className="font-mono text-4xl font-semibold tracking-tight text-black">
                                    {result.score} / {result.total_marks}
                                </p>
                                <p className="font-mono text-sm text-neutral-600">{result.percentage}%</p>
                            </div>

                            <div className="grid grid-cols-3 gap-3 border-t border-neutral-200 pt-4 text-center">
                                <div className="flex flex-col gap-1">
                                    <span className="font-mono text-lg font-semibold text-black">{result.correct_answers}</span>
                                    <span className="text-xs text-neutral-500 uppercase">Correct</span>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <span className="font-mono text-lg font-semibold text-black">{result.wrong_answers}</span>
                                    <span className="text-xs text-neutral-500 uppercase">Wrong</span>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <span className="font-mono text-lg font-semibold text-black">{result.unanswered}</span>
                                    <span className="text-xs text-neutral-500 uppercase">Unanswered</span>
                                </div>
                            </div>
                        </section>
                    ) : (
                        <div className="rounded-md border border-neutral-200 bg-neutral-50 p-4 text-center text-sm text-neutral-600">
                            Your responses have been recorded. Results will be released by your school administrator.
                        </div>
                    )}

                    <div className="flex justify-center">
                        <Link
                            href="/cbt/exit"
                            method="post"
                            as="button"
                            className="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-black px-6 py-3.5 text-sm font-medium tracking-wide text-white transition hover:bg-neutral-800 sm:w-auto"
                        >
                            Finish &amp; Return Home
                        </Link>
                    </div>
                </main>

                <footer className="px-6 py-5 text-center text-xs text-neutral-400">
                    &copy; {new Date().getFullYear()} Lumix CBT
                </footer>
            </div>
        </>
    );
}
