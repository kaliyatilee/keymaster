import type { EngineInput } from './engine';
import { codePointLength, firstCodePoint } from './text';

/**
 * Characters that phone keyboards and some layouts substitute
 * automatically. They are mapped to what the lesson text uses so a learner
 * is not marked wrong for their keyboard's "smart" punctuation.
 */
const EQUIVALENTS: Record<string, string> = {
    ' ': ' ', // non-breaking space
    '‘': "'",
    '’': "'",
    '‚': "'",
    '“': '"',
    '”': '"',
    '„': '"',
};

export function normaliseChar(char: string): string {
    const composed = char.normalize('NFC');

    return EQUIVALENTS[composed] ?? composed;
}

/**
 * Turns a browser `beforeinput` event into an engine input, or null when
 * the event must be ignored. Pasting, dropping and multi-character inserts
 * are rejected so they cannot inflate a score.
 */
export function fromBeforeInput(
    inputType: string,
    data: string | null,
): EngineInput | null {
    switch (inputType) {
        case 'insertText':
        case 'insertCompositionText':
        case 'insertReplacementText': {
            if (data === null) {
                return null;
            }

            const composed = data.normalize('NFC');

            if (codePointLength(composed) !== 1) {
                return null;
            }

            return {
                kind: 'char',
                char: normaliseChar(firstCodePoint(composed)),
            };
        }

        case 'insertLineBreak':
        case 'insertParagraph':
            return { kind: 'char', char: '\n' };

        case 'deleteContentBackward':
            return { kind: 'backspace' };

        default:
            // insertFromPaste, insertFromDrop, deleteWordBackward, history, etc.
            return null;
    }
}
