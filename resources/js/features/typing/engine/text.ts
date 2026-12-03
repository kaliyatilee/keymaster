/**
 * Number of Unicode code points in a string (what PHP's mb_strlen counts).
 * Typing text is normalised to the Basic Multilingual Plane on the server,
 * so code points and UTF-16 units line up for every target character.
 */
export function codePointLength(value: string): number {
    let count = 0;

    for (const _ of value) {
        count += 1;
    }

    return count;
}

/** The first code point of a string, or '' when empty. */
export function firstCodePoint(value: string): string {
    for (const char of value) {
        return char;
    }

    return '';
}
