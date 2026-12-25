export default function QuestionNavigator({
    questions,
    answers,
    currentIndex,
    onSelect,
}) {
    const answeredCount = questions.filter((q) => Boolean(answers[String(q.id)]?.option_id)).length;
    const flaggedCount = questions.filter((q) => Boolean(answers[String(q.id)]?.is_flagged)).length;
    const unansweredCount = questions.length - answeredCount;

    return (
        <div className="flex flex-col gap-5">
            <div className="flex flex-col gap-1">
                <h2 className="text-xs font-semibold tracking-[0.15em] text-neutral-600 uppercase">
                    Question Navigator
                </h2>
                <p className="text-xs text-neutral-500">
                    {answeredCount} of {questions.length} answered
                </p>
            </div>

            <div className="grid grid-cols-5 gap-2">
                {questions.map((question, index) => {
                    const entry = answers[String(question.id)];
                    const isCurrent = index === currentIndex;
                    const isAnswered = Boolean(entry?.option_id);
                    const isFlagged = Boolean(entry?.is_flagged);

                    return (
                        <button
                            key={question.id}
                            type="button"
                            onClick={() => onSelect(index)}
                            aria-current={isCurrent ? 'step' : undefined}
                            aria-label={`Question ${question.number}${isAnswered ? ', answered' : ', unanswered'}${isFlagged ? ', flagged' : ''}`}
                            className={[
                                'relative flex h-10 cursor-pointer items-center justify-center rounded-md border font-mono text-xs font-medium transition focus:outline-none focus:ring-2 focus:ring-black focus:ring-offset-1',
                                isCurrent
                                    ? 'border-black bg-black text-white'
                                    : isAnswered
                                        ? 'border-black bg-neutral-100 text-black hover:bg-neutral-200'
                                        : 'border-neutral-300 bg-white text-neutral-600 hover:border-black hover:text-black',
                            ].join(' ')}
                        >
                            <span>{question.number}</span>
                            {isFlagged && (
                                <span
                                    aria-hidden="true"
                                    className={[
                                        'absolute top-1 right-1 size-1.5 rounded-full',
                                        isCurrent ? 'bg-white' : 'bg-black',
                                    ].join(' ')}
                                />
                            )}
                        </button>
                    );
                })}
            </div>

            <div className="flex flex-col gap-2 border-t border-neutral-200 pt-4 text-xs text-neutral-600">
                <div className="flex items-center justify-between">
                    <span className="inline-flex items-center gap-2">
                        <span className="inline-block size-3 rounded-sm border border-black bg-neutral-100" />
                        Answered
                    </span>
                    <span className="font-mono font-medium text-black">{answeredCount}</span>
                </div>
                <div className="flex items-center justify-between">
                    <span className="inline-flex items-center gap-2">
                        <span className="inline-block size-3 rounded-sm border border-neutral-300 bg-white" />
                        Unanswered
                    </span>
                    <span className="font-mono font-medium text-black">{unansweredCount}</span>
                </div>
                <div className="flex items-center justify-between">
                    <span className="inline-flex items-center gap-2">
                        <span className="inline-block size-2 rounded-full bg-black" />
                        Flagged
                    </span>
                    <span className="font-mono font-medium text-black">{flaggedCount}</span>
                </div>
            </div>
        </div>
    );
}
