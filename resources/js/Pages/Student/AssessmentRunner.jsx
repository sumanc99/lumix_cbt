import { Head, router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import CountdownTimer from '../../Components/Cbt/CountdownTimer';
import QuestionCard from '../../Components/Cbt/QuestionCard';
import QuestionNavigator from '../../Components/Cbt/QuestionNavigator';
import SubmitConfirmModal from '../../Components/Cbt/SubmitConfirmModal';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export default function AssessmentRunner({
    attempt,
    student,
    assessment,
    questions,
    answers: initialAnswers = {},
}) {
    const [currentIndex, setCurrentIndex] = useState(0);
    const [answers, setAnswers] = useState(initialAnswers);
    const [saveState, setSaveState] = useState('idle'); // idle | saving | saved | error
    const [saveError, setSaveError] = useState(null);
    const [remainingSeconds, setRemainingSeconds] = useState(attempt.remaining_seconds);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [submitModalOpen, setSubmitModalOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [notice, setNotice] = useState(null);
    const submitTriggeredRef = useRef(false);

    const currentQuestion = questions[currentIndex] ?? null;
    const currentAnswer = currentQuestion
        ? (answers[String(currentQuestion.id)] ?? { option_id: null, is_flagged: false })
        : { option_id: null, is_flagged: false };

    const answeredCount = questions.filter((q) => Boolean(answers[String(q.id)]?.option_id)).length;
    const flaggedCount = questions.filter((q) => Boolean(answers[String(q.id)]?.is_flagged)).length;

    const persistAnswer = useCallback(async (questionId, payload) => {
        setSaveState('saving');
        setSaveError(null);

        try {
            const response = await fetch(`/cbt/attempts/${attempt.id}/answers`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    question_id: questionId,
                    option_id: payload.option_id,
                    is_flagged: payload.is_flagged,
                }),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(data.message ?? 'Could not save answer. Please retry.');
            }

            if (typeof data.remaining_seconds === 'number') {
                setRemainingSeconds(data.remaining_seconds);
            }

            setSaveState('saved');
        } catch (error) {
            setSaveState('error');
            setSaveError(error instanceof Error ? error.message : 'Network error while saving answer.');
        }
    }, [attempt.id]);

    const updateQuestionAnswer = (questionId, updater) => {
        const key = String(questionId);
        const existing = answers[key] ?? { option_id: null, is_flagged: false };
        const nextPayload = updater(existing);

        setAnswers((prev) => ({
            ...prev,
            [key]: nextPayload,
        }));

        persistAnswer(questionId, nextPayload);
    };

    const handleSelectOption = (optionId) => {
        if (!currentQuestion) {
            return;
        }

        updateQuestionAnswer(currentQuestion.id, (prev) => ({
            ...prev,
            option_id: optionId,
        }));
    };

    const handleClearOption = () => {
        if (!currentQuestion) {
            return;
        }

        updateQuestionAnswer(currentQuestion.id, (prev) => ({
            ...prev,
            option_id: null,
        }));
    };

    const handleToggleFlag = () => {
        if (!currentQuestion) {
            return;
        }

        updateQuestionAnswer(currentQuestion.id, (prev) => ({
            ...prev,
            is_flagged: !prev.is_flagged,
        }));
    };

    const submitAssessment = useCallback((auto = false) => {
        if (submitTriggeredRef.current) {
            return;
        }

        submitTriggeredRef.current = true;
        setSubmitting(true);

        if (auto) {
            setNotice('Time is up. Submitting your assessment automatically...');
        }

        router.post(
            `/cbt/attempts/${attempt.id}/submit`,
            { auto },
            {
                onError: () => {
                    submitTriggeredRef.current = false;
                    setSubmitting(false);
                    setNotice('Could not submit right now. Please try again.');
                },
            }
        );
    }, [attempt.id]);

    const handleExpire = useCallback(() => {
        submitAssessment(true);
    }, [submitAssessment]);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (submitModalOpen) {
                return;
            }

            if (event.key === 'ArrowRight' && currentIndex < questions.length - 1) {
                setCurrentIndex((idx) => idx + 1);
            } else if (event.key === 'ArrowLeft' && currentIndex > 0) {
                setCurrentIndex((idx) => idx - 1);
            }
        };

        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [currentIndex, questions.length, submitModalOpen]);

    if (!currentQuestion) {
        return (
            <div className="flex min-h-screen items-center justify-center bg-white p-6 text-black">
                <p className="text-sm text-neutral-600">No questions are available for this attempt.</p>
            </div>
        );
    }

    return (
        <>
            <Head title={assessment.title} />

            <div className="flex min-h-screen flex-col bg-white text-black">
                <header className="sticky top-0 z-30 border-b border-neutral-200 bg-white/95 backdrop-blur">
                    <div className="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                        <div className="flex min-w-0 flex-col">
                            <span className="truncate text-sm font-semibold text-black sm:text-base">
                                {assessment.title}
                            </span>
                            <span className="truncate text-xs text-neutral-500">
                                {student.fullname}
                                {student.class_name ? ` • ${student.class_name}` : ''}
                                {assessment.subject ? ` • ${assessment.subject}` : ''}
                            </span>
                        </div>

                        <div className="flex shrink-0 items-center gap-3">
                            <span className="hidden text-xs text-neutral-500 sm:inline" aria-live="polite">
                                {saveState === 'saving' && 'Saving...'}
                                {saveState === 'saved' && 'Saved'}
                                {saveState === 'error' && 'Save failed'}
                            </span>

                            <CountdownTimer
                                initialRemainingSeconds={remainingSeconds}
                                onExpire={handleExpire}
                            />

                            <button
                                type="button"
                                onClick={() => setDrawerOpen((open) => !open)}
                                className="inline-flex cursor-pointer items-center justify-center rounded-md border border-neutral-300 px-3 py-1.5 text-xs font-medium text-black transition hover:border-black lg:hidden"
                            >
                                {drawerOpen ? 'Hide Map' : `${answeredCount}/${questions.length}`}
                            </button>

                            <button
                                type="button"
                                onClick={() => setSubmitModalOpen(true)}
                                className="inline-flex cursor-pointer items-center justify-center rounded-md bg-black px-4 py-2 text-xs font-medium tracking-wide text-white transition hover:bg-neutral-800 sm:text-sm"
                            >
                                Submit
                            </button>
                        </div>
                    </div>
                </header>

                {saveError && (
                    <div className="border-b border-black bg-neutral-100 px-4 py-2.5 text-center text-xs font-medium text-black">
                        <span>{saveError} </span>
                        <button
                            type="button"
                            onClick={() => persistAnswer(currentQuestion.id, currentAnswer)}
                            className="cursor-pointer underline underline-offset-4"
                        >
                            Retry save
                        </button>
                    </div>
                )}

                {notice && (
                    <div className="border-b border-black bg-black px-4 py-2.5 text-center text-xs font-medium text-white">
                        {notice}
                    </div>
                )}

                <main className="mx-auto grid w-full max-w-6xl flex-1 grid-cols-1 gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[1fr_18rem] lg:py-8">
                    <div className="flex flex-col gap-6">
                        {drawerOpen && (
                            <div className="rounded-md border border-neutral-200 bg-white p-4 lg:hidden">
                                <QuestionNavigator
                                    questions={questions}
                                    answers={answers}
                                    currentIndex={currentIndex}
                                    onSelect={(index) => {
                                        setCurrentIndex(index);
                                        setDrawerOpen(false);
                                    }}
                                />
                            </div>
                        )}

                        <QuestionCard
                            question={currentQuestion}
                            totalQuestions={questions.length}
                            selectedOptionId={currentAnswer.option_id}
                            isFlagged={Boolean(currentAnswer.is_flagged)}
                            onSelectOption={handleSelectOption}
                            onClearOption={handleClearOption}
                            onToggleFlag={handleToggleFlag}
                        />

                        <div className="flex items-center justify-between gap-4">
                            <button
                                type="button"
                                disabled={currentIndex === 0}
                                onClick={() => setCurrentIndex((idx) => Math.max(0, idx - 1))}
                                className="inline-flex cursor-pointer items-center justify-center rounded-md border border-black bg-white px-5 py-2.5 text-sm font-medium text-black transition hover:bg-black hover:text-white disabled:cursor-not-allowed disabled:border-neutral-200 disabled:text-neutral-400 disabled:hover:bg-white"
                            >
                                &larr; Previous
                            </button>

                            {currentIndex < questions.length - 1 ? (
                                <button
                                    type="button"
                                    onClick={() => setCurrentIndex((idx) => Math.min(questions.length - 1, idx + 1))}
                                    className="inline-flex cursor-pointer items-center justify-center rounded-md bg-black px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800"
                                >
                                    Next &rarr;
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => setSubmitModalOpen(true)}
                                    className="inline-flex cursor-pointer items-center justify-center rounded-md bg-black px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800"
                                >
                                    Finish &amp; Submit
                                </button>
                            )}
                        </div>
                    </div>

                    <aside className="hidden lg:block">
                        <div className="sticky top-20 rounded-md border border-neutral-200 bg-white p-5">
                            <QuestionNavigator
                                questions={questions}
                                answers={answers}
                                currentIndex={currentIndex}
                                onSelect={setCurrentIndex}
                            />
                        </div>
                    </aside>
                </main>

                <SubmitConfirmModal
                    open={submitModalOpen}
                    totalQuestions={questions.length}
                    answeredCount={answeredCount}
                    flaggedCount={flaggedCount}
                    submitting={submitting}
                    onCancel={() => setSubmitModalOpen(false)}
                    onConfirm={() => submitAssessment(false)}
                />
            </div>
        </>
    );
}
