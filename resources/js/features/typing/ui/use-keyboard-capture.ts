import { useEffect, useLayoutEffect, useRef } from 'react';
import type { EngineInput } from '../engine';
import { fromBeforeInput, normaliseChar } from '../engine';

/** Kept in the hidden textarea so Backspace always has something to delete. */
const SENTINEL = '​​';

/**
 * Captures typing from a hidden textarea. Works with physical keyboards,
 * phone keyboards (including Android's word-by-word composition) and
 * screen keyboards. Pasting and multi-character inserts are ignored.
 */
export function useKeyboardCapture(
    onInput: (input: EngineInput) => void,
    enabled: boolean,
) {
    const ref = useRef<HTMLTextAreaElement>(null);
    const handler = useRef(onInput);

    useLayoutEffect(() => {
        handler.current = onInput;
    });

    useEffect(() => {
        const el = ref.current;

        if (!el || !enabled) {
            return;
        }

        let composing = '';

        const reset = () => {
            el.value = SENTINEL;
            el.setSelectionRange(SENTINEL.length, SENTINEL.length);
        };

        const onBeforeInput = (event: InputEvent) => {
            if (
                event.inputType === 'insertFromPaste' ||
                event.inputType === 'insertFromDrop'
            ) {
                event.preventDefault();
            }
        };

        const onInputEvent = (event: Event) => {
            const e = event as InputEvent;

            if (e.isComposing || e.inputType === 'insertCompositionText') {
                // Android keyboards send the whole word being composed; turn
                // each one-character change into a keystroke.
                const data = e.data ?? '';

                if (
                    data.length === composing.length + 1 &&
                    data.startsWith(composing)
                ) {
                    handler.current({
                        kind: 'char',
                        char: normaliseChar(data.slice(-1)),
                    });
                } else if (
                    data.length === composing.length - 1 &&
                    composing.startsWith(data)
                ) {
                    handler.current({ kind: 'backspace' });
                }

                composing = data;

                return;
            }

            const value = el.value;
            let input: EngineInput | null = null;

            if (value.length < SENTINEL.length) {
                input = { kind: 'backspace' };
            } else if (
                value.startsWith(SENTINEL) &&
                value.length > SENTINEL.length
            ) {
                input = fromBeforeInput(
                    e.inputType || 'insertText',
                    value.slice(SENTINEL.length),
                );
            } else {
                input = fromBeforeInput(e.inputType, e.data);
            }

            if (input) {
                handler.current(input);
            }

            reset();
        };

        const onCompositionEnd = () => {
            composing = '';
            reset();
        };

        reset();
        el.addEventListener('beforeinput', onBeforeInput);
        el.addEventListener('input', onInputEvent);
        el.addEventListener('compositionend', onCompositionEnd);

        return () => {
            el.removeEventListener('beforeinput', onBeforeInput);
            el.removeEventListener('input', onInputEvent);
            el.removeEventListener('compositionend', onCompositionEnd);
        };
    }, [enabled]);

    return ref;
}
