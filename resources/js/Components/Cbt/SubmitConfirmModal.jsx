export default function SubmitConfirmModal({
    open,
    totalQuestions,
    answeredCount,
    flaggedCount,
    submitting = false,
    onCancel,
    onConfirm,
}) {
    if (!open) {
        return null;
    }

    const unansweredCount = totalQuestions - answeredCount;

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="submit-modal-title"
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
        >
            <div className="flex w-full max-w-md flex-col gap-6 rounded-md border border-black bg-white p-6 text-black">
                <div className="flex flex-col gap-2">
                    <h2 id="submit-modal-title" className="text-lg font-semibold tracking-tight text-black">
                        Submit Assessment?
                    </h2>
                    <p className="text-sm text-neutral-600">
                        Once submitted, you will not be able to change your answers.
                    </p>
                </div>

                <div className="grid grid-cols-3 gap-3 rounded-md border border-neutral-200 p-4 text-center">
                    <div className="flex flex-col gap-1">
                        <span className="font-mono text-xl font-semibold text-black">{answeredCount}</span>
                        <span className="text-xs text-neutral-500 uppercase">Answered</span>
                    </div>
                    <div className="flex flex-col gap-1">
                        <span className="font-mono text-xl font-semibold text-black">{unansweredCount}</span>
                        <span className="text-xs text-neutral-500 uppercase">Unanswered</span>
                    </div>
                    <div className="flex flex-col gap-1">
                        <span className="font-mono text-xl font-semibold text-black">{flaggedCount}</span>
                        <span className="text-xs text-neutral-500 uppercase">Flagged</span>
                    </div>
                </div>

                {unansweredCount > 0 && (
                    <p className="rounded border border-black bg-neutral-50 px-3 py-2 text-xs font-medium text-black">
                        You still have {unansweredCount} unanswered {unansweredCount === 1 ? 'question' : 'questions'}.
                    </p>
                )}

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={onCancel}
                        disabled={submitting}
                        className="inline-flex cursor-pointer items-center justify-center rounded-md border border-neutral-300 bg-white px-4 py-2.5 text-sm font-medium text-black transition hover:border-black disabled:opacity-60"
                    >
                        Review Answers
                    </button>
                    <button
                        type="button"
                        onClick={onConfirm}
                        disabled={submitting}
                        className="inline-flex cursor-pointer items-center justify-center rounded-md bg-black px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 disabled:opacity-60"
                    >
                        {submitting ? 'Submitting...' : 'Confirm Submit'}
                    </button>
                </div>
            </div>
        </div>
    );
}
