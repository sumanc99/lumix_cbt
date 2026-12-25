import { useEffect, useRef, useState } from 'react';

function formatCountdown(totalSeconds) {
    const safe = Math.max(0, totalSeconds);
    const hours = Math.floor(safe / 3600);
    const minutes = Math.floor((safe % 3600) / 60);
    const seconds = safe % 60;

    if (hours > 0) {
        return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
    }

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
}

export default function CountdownTimer({ initialRemainingSeconds, onExpire }) {
    const deadlineRef = useRef(Date.now() + Math.max(0, initialRemainingSeconds) * 1000);
    const expiredCalledRef = useRef(false);
    const [remaining, setRemaining] = useState(Math.max(0, initialRemainingSeconds));

    useEffect(() => {
        deadlineRef.current = Date.now() + Math.max(0, initialRemainingSeconds) * 1000;
        setRemaining(Math.max(0, initialRemainingSeconds));
    }, [initialRemainingSeconds]);

    useEffect(() => {
        const interval = setInterval(() => {
            const next = Math.max(0, Math.ceil((deadlineRef.current - Date.now()) / 1000));
            setRemaining(next);

            if (next === 0 && !expiredCalledRef.current) {
                expiredCalledRef.current = true;
                onExpire?.();
            }
        }, 500);

        return () => clearInterval(interval);
    }, [onExpire]);

    const isCritical = remaining <= 60;
    const isWarning = remaining > 60 && remaining <= 300;

    return (
        <div
            role="timer"
            aria-live="polite"
            className={[
                'inline-flex items-center gap-2 rounded-md border px-3 py-1.5 font-mono text-sm font-semibold tracking-wider transition',
                isCritical
                    ? 'animate-pulse border-black bg-black text-white'
                    : isWarning
                        ? 'border-black bg-neutral-100 text-black'
                        : 'border-neutral-300 bg-white text-black',
            ].join(' ')}
        >
            <span className="text-[10px] font-sans font-medium tracking-[0.15em] uppercase opacity-75">
                Time
            </span>
            <span>{formatCountdown(remaining)}</span>
        </div>
    );
}
