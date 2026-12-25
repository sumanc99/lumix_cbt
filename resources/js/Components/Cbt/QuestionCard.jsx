const OPTION_LABELS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

export default function QuestionCard({
    question,
    totalQuestions,
    selectedOptionId,
    isFlagged,
    onSelectOption,
    onClearOption,
    onToggleFlag,
}) {
    return (
        <section className="flex flex-col gap-6 rounded-md border border-neutral-200 bg-white p-5 sm:p-8">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-200 pb-4">
                <div className="flex items-center gap-3">
                    <span className="font-mono text-xs font-semibold tracking-[0.15em] text-black uppercase">
                        Question {question.number} / {totalQuestions}
                    </span>
                    <span className="rounded border border-neutral-300 px-2 py-0.5 font-mono text-xs text-neutral-600">
                        {question.mark} {question.mark === 1 ? 'mark' : 'marks'}
                    </span>
                </div>

                <button
                    type="button"
                    onClick={onToggleFlag}
                    aria-pressed={isFlagged}
                    className={[
                        'inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-1.5 text-xs font-medium transition focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-1',
                        isFlagged
                            ? 'border-black bg-black text-white'
                            : 'border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black',
                    ].join(' ')}
                >
                    <span>{isFlagged ? 'Flagged' : 'Flag for Review'}</span>
                </button>
            </div>

            <div className="flex flex-col gap-5">
                <p className="whitespace-pre-line text-base leading-relaxed font-medium text-black sm:text-lg">
                    {question.question}
                </p>

                {question.image_url && (
                    <div className="overflow-hidden rounded-md border border-neutral-200 bg-neutral-50 p-3">
                        <img
                            src={question.image_url}
                            alt={`Illustration for question ${question.number}`}
                            className="mx-auto max-h-80 w-auto object-contain"
                        />
                    </div>
                )}
            </div>

            <div role="radiogroup" aria-label={`Options for question ${question.number}`} className="flex flex-col gap-3">
                {question.options.map((option, idx) => {
                    const isSelected = selectedOptionId === option.id;
                    const label = OPTION_LABELS[idx] ?? String(idx + 1);

                    return (
                        <button
                            key={option.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => onSelectOption(option.id)}
                            className={[
                                'flex w-full cursor-pointer items-start gap-4 rounded-md border p-4 text-left transition focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-1',
                                isSelected
                                    ? 'border-black bg-black text-white'
                                    : 'border-neutral-300 bg-white text-black hover:border-black',
                            ].join(' ')}
                        >
                            <span
                                className={[
                                    'flex size-6 shrink-0 items-center justify-center rounded border font-mono text-xs font-semibold',
                                    isSelected
                                        ? 'border-white bg-white text-black'
                                        : 'border-neutral-400 text-neutral-700',
                                ].join(' ')}
                            >
                                {label}
                            </span>
                            <span className="flex flex-1 flex-col gap-2 text-sm leading-relaxed sm:text-base">
                                <span>{option.option_text}</span>
                                {option.image_url && (
                                    <img
                                        src={option.image_url}
                                        alt={`Option ${label}`}
                                        className="max-h-40 w-auto rounded object-contain"
                                    />
                                )}
                            </span>
                        </button>
                    );
                })}
            </div>

            {selectedOptionId !== null && (
                <div className="flex justify-end">
                    <button
                        type="button"
                        onClick={onClearOption}
                        className="cursor-pointer text-xs font-medium text-neutral-500 underline underline-offset-4 transition hover:text-black"
                    >
                        Clear selection
                    </button>
                </div>
            )}
        </section>
    );
}
