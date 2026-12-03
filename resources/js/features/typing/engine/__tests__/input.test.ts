import { describe, expect, it } from 'vitest';
import { fromBeforeInput, normaliseChar } from '../input';

describe('input normaliser', () => {
    it('accepts single typed characters', () => {
        expect(fromBeforeInput('insertText', 'a')).toEqual({
            kind: 'char',
            char: 'a',
        });
        expect(fromBeforeInput('insertText', 'é')).toEqual({
            kind: 'char',
            char: 'é',
        });
    });

    it('maps smart punctuation and non-breaking spaces from phone keyboards', () => {
        expect(normaliseChar('’')).toBe("'");
        expect(normaliseChar('“')).toBe('"');
        expect(normaliseChar(' ')).toBe(' ');
        expect(normaliseChar('a')).toBe('a');
    });

    it('rejects pasting, dropping and multi-character inserts', () => {
        expect(fromBeforeInput('insertFromPaste', 'hello')).toBeNull();
        expect(fromBeforeInput('insertFromDrop', 'hello')).toBeNull();
        expect(fromBeforeInput('insertText', 'hello')).toBeNull();
        expect(fromBeforeInput('insertReplacementText', 'word')).toBeNull();
    });

    it('treats Enter as a line break and Backspace as backspace', () => {
        expect(fromBeforeInput('insertLineBreak', null)).toEqual({
            kind: 'char',
            char: '\n',
        });
        expect(fromBeforeInput('deleteContentBackward', null)).toEqual({
            kind: 'backspace',
        });
    });

    it('ignores word deletion and history shortcuts', () => {
        expect(fromBeforeInput('deleteWordBackward', null)).toBeNull();
        expect(fromBeforeInput('historyUndo', null)).toBeNull();
    });
});
