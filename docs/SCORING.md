# Scoring Methodology

TypingLeague computes every result twice with identical code: live in the browser (`resources/js/features/typing/engine`) and officially on the server (`app/Domain/Typing/Replay`). Only the server's numbers are stored.

## Definitions

| Term                 | Meaning                                                                                                                |
| -------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| Characters typed     | Every accepted character keystroke, **including ones later deleted**. Backspace is not a character.                    |
| Characters correct   | Keystrokes that matched the target character at that position when typed. Capitals and punctuation must match exactly. |
| Characters incorrect | Typed − correct.                                                                                                       |
| Corrections          | Backspaces that removed a character.                                                                                   |
| Elapsed time         | From the first keystroke to the last (or to the time limit), minus paused time. Never the configured test length.      |

## Formulas

- Gross WPM = characters typed ÷ 5 ÷ elapsed minutes
- Net WPM = characters correct ÷ 5 ÷ elapsed minutes
- Accuracy = characters correct ÷ characters typed × 100

Because characters typed includes corrected mistakes, fixing an error still lowers accuracy. This rewards typing correctly the first time.

All arithmetic uses integer counts and milliseconds and rounds half-up to two decimals at the end (`roundDiv(a, b) = floor((2a + b) / 2b)`), so PHP and TypeScript always agree to the last digit.

## Edge cases

| Case                                       | Result                                                                    |
| ------------------------------------------ | ------------------------------------------------------------------------- |
| Under 1 second of typing, or nothing typed | 0 WPM; accuracy is null when nothing was typed; the attempt earns nothing |
| Learner stops early ("Finish now")         | Scored on what was typed; `completed = false`                             |
| Time limit reached                         | Ends at exactly the limit; later keys are ignored; `completed = true`     |
| Pause (untimed practice and lessons only)  | Paused time is excluded; typing while paused is invalid                   |
| Backspace rule `blocked`                   | Backspace does nothing                                                    |
| Backspace rule `errors_only`               | Backspace works only if the previous character was wrong                  |
| Paste, drop, or a multi-character insert   | Ignored in the browser; rejected by the server if present in a log        |

## The keystroke log

The browser records `[ms since first keystroke, kind, char?]` with kinds `c` (character), `b` (backspace), `p`/`r` (pause/resume) and `e` (end). On submission the server:

1. Locks the session and refuses it if already used (409) or expired (410).
2. Replays the log against the exact text stored on the session.
3. Rejects the attempt (nothing stored, session used up) if the log is malformed, implausibly long, or claims more typing time than the session existed (+2 s tolerance).
4. Flags it (stored, but no statistics, XP or rankings until reviewed) for net WPM over 250, a median key gap under 15 ms, or an unnaturally even rhythm (standard deviation of key gaps under 4 ms over 50+ keys).
5. Stores the server-computed result and the compressed log (kept 90 days).

## Parity

`tests/fixtures/scoring/*.json` holds hand-calculated cases. Vitest (`fixtures.test.ts`) and PHPUnit (`ScoringFixturesTest`) both run them. During development a fuzz test of 2,000 random logs produced zero differences between the two implementations.

## Text

All typing text passes through `TextNormaliser`: accents composed (NFC), smart quotes and dashes converted to keyboard characters, characters outside the Basic Multilingual Plane (emoji) removed, whitespace tidied. The browser maps smart punctuation from phone keyboards the same way.
