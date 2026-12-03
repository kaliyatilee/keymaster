/**
 * Turns a spreadsheet (already read into a grid of cells) into student
 * rows. Works with or without a header row:
 *
 * - Headers like "First name" / "Last name", "Name" / "Student name" and
 *   "Username" are recognised in any order and case.
 * - Without recognised headers, every row is a student and the first
 *   column is the full name.
 */
export type ImportRow = {
    /** Spreadsheet row number, for messages ("row 7"). */
    line: number;
    name: string;
    username: string | null;
};

export type ParseResult =
    | { ok: true; rows: ImportRow[]; usedHeaders: boolean }
    | { ok: false; error: string };

type Column = 'first' | 'last' | 'name' | 'username';

const HEADERS: Record<Column, string[]> = {
    first: [
        'first name',
        'firstname',
        'first',
        'given name',
        'given names',
        'forename',
        'forenames',
        'first names',
    ],
    last: ['last name', 'lastname', 'last', 'surname', 'family name'],
    name: [
        'name',
        'full name',
        'fullname',
        'student name',
        'student',
        'learner',
        'learner name',
        'pupil',
        'pupil name',
    ],
    username: ['username', 'user name', 'login', 'user'],
};

function cellText(value: unknown): string {
    if (value === null || value === undefined) {
        return '';
    }

    if (
        typeof value !== 'string' &&
        typeof value !== 'number' &&
        typeof value !== 'boolean'
    ) {
        return ''; // dates, formulas' objects: not names
    }

    return String(value).replace(/\s+/g, ' ').trim();
}

function headerColumn(text: string): Column | null {
    const normalised = text
        .toLowerCase()
        .replace(/[_.:*]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    for (const [column, names] of Object.entries(HEADERS) as [
        Column,
        string[],
    ][]) {
        if (names.includes(normalised)) {
            return column;
        }
    }

    return null;
}

/** Looks in the first five rows for a header row naming the columns. */
function findHeader(
    grid: unknown[][],
): { index: number; columns: Partial<Record<Column, number>> } | null {
    for (let i = 0; i < Math.min(5, grid.length); i++) {
        const columns: Partial<Record<Column, number>> = {};

        grid[i].forEach((cell, c) => {
            const column = headerColumn(cellText(cell));

            if (column && columns[column] === undefined) {
                columns[column] = c;
            }
        });

        if (
            columns.name !== undefined ||
            columns.first !== undefined ||
            columns.last !== undefined
        ) {
            return { index: i, columns };
        }
    }

    return null;
}

export function rowsFromGrid(grid: unknown[][], maxRows: number): ParseResult {
    const header = findHeader(grid);
    const start = header ? header.index + 1 : 0;
    const columns = header?.columns ?? { name: 0 };
    const rows: ImportRow[] = [];

    for (let i = start; i < grid.length; i++) {
        const cells = grid[i] ?? [];
        const get = (column: Column) => {
            const index = columns[column];

            return index === undefined ? '' : cellText(cells[index]);
        };

        const name =
            columns.name !== undefined && get('name') !== ''
                ? get('name')
                : [get('first'), get('last')].filter(Boolean).join(' ');
        const username = get('username');

        if (name === '' && username === '') {
            continue; // blank line
        }

        rows.push({
            line: i + 1,
            name,
            username: username === '' ? null : username,
        });
    }

    if (rows.length === 0) {
        return {
            ok: false,
            error: 'No student names found. Put one student per row, with a "Name" column or "First name" and "Last name" columns.',
        };
    }

    if (rows.length > maxRows) {
        return {
            ok: false,
            error: `The file has ${rows.length} students. Import up to ${maxRows} at a time.`,
        };
    }

    return { ok: true, rows, usedHeaders: header !== null };
}

/**
 * Minimal CSV reader (RFC 4180 quoting). Detects comma, semicolon or tab
 * separators, since Excel uses semicolons in some regions.
 */
export function parseCsv(text: string): string[][] {
    const clean = text.replace(/^﻿/, '');
    const firstLine = clean.split(/\r?\n/, 1)[0] ?? '';
    const best = [',', ';', '\t']
        .map((d) => ({ d, n: firstLine.split(d).length - 1 }))
        .sort((a, b) => b.n - a.n)[0];
    const delimiter = best.n > 0 ? best.d : ',';

    const rows: string[][] = [];
    let row: string[] = [];
    let field = '';
    let quoted = false;

    for (let i = 0; i < clean.length; i++) {
        const char = clean[i];

        if (quoted) {
            if (char === '"' && clean[i + 1] === '"') {
                field += '"';
                i++;
            } else if (char === '"') {
                quoted = false;
            } else {
                field += char;
            }
        } else if (char === '"' && field === '') {
            quoted = true;
        } else if (char === delimiter) {
            row.push(field);
            field = '';
        } else if (char === '\n' || char === '\r') {
            if (char === '\r' && clean[i + 1] === '\n') {
                i++;
            }

            row.push(field);
            rows.push(row);
            row = [];
            field = '';
        } else {
            field += char;
        }
    }

    if (field !== '' || row.length > 0) {
        row.push(field);
        rows.push(row);
    }

    return rows;
}

/** A starter file teachers can fill in. */
export const TEMPLATE_CSV =
    'First name,Last name,Username (optional)\r\nAmara,Moyo,\r\nTariro,Ncube,\r\n';

/** Usernames and one-time passwords as a CSV, built in the browser only. */
export function cardsCsv(
    cards: { name: string; username: string; password: string }[],
    loginUrl: string,
): string {
    const escape = (value: string) => {
        const safe = /^[=+\-@\t\r]/.test(value) ? `'${value}` : value;

        return /[",\r\n]/.test(safe) ? `"${safe.replace(/"/g, '""')}"` : safe;
    };

    return [
        ['Name', 'Username', 'One-time password', 'Sign in at'],
        ...cards.map((c) => [c.name, c.username, c.password, loginUrl]),
    ]
        .map((r) => r.map(escape).join(','))
        .join('\r\n');
}

export function downloadText(
    filename: string,
    text: string,
    type = 'text/csv;charset=utf-8',
): void {
    const url = URL.createObjectURL(new Blob(['﻿', text], { type }));
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}
