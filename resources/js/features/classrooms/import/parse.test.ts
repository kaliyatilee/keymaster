import { describe, expect, it } from 'vitest';
import { cardsCsv, parseCsv, rowsFromGrid } from './parse';

describe('spreadsheet import', () => {
    it('reads first and last name columns in any order', () => {
        const result = rowsFromGrid(
            [
                ['Class 6B register'],
                ['Surname', 'First Name', 'Username'],
                ['Moyo', 'Amara', ''],
                ['', '', ''],
                ['Ncube', ' Tariro  ', 'tariro_n'],
            ],
            200,
        );

        expect(result).toEqual({
            ok: true,
            usedHeaders: true,
            rows: [
                { line: 3, name: 'Amara Moyo', username: null },
                { line: 5, name: 'Tariro Ncube', username: 'tariro_n' },
            ],
        });
    });

    it('uses a full-name column, or the first column when there are no headers', () => {
        expect(
            rowsFromGrid([['Student name'], ['Amara Moyo']], 200),
        ).toMatchObject({ ok: true, rows: [{ line: 2, name: 'Amara Moyo' }] });
        expect(
            rowsFromGrid(
                [
                    ['Amara Moyo', 12],
                    ['Tariro Ncube', 11],
                ],
                200,
            ),
        ).toMatchObject({
            ok: true,
            usedHeaders: false,
            rows: [{ name: 'Amara Moyo' }, { name: 'Tariro Ncube' }],
        });
    });

    it('rejects empty and oversized files', () => {
        expect(rowsFromGrid([['Name'], ['']], 200)).toMatchObject({
            ok: false,
        });
        expect(rowsFromGrid([['Name'], ['A'], ['B'], ['C']], 2)).toMatchObject({
            ok: false,
            error: expect.stringContaining('up to 2'),
        });
    });

    it('parses CSV with quotes, semicolons and Windows line endings', () => {
        expect(
            parseCsv(
                '﻿Name,Username\r\n"Moyo, Amara",amara\r\n"Say ""Hi""",\r\n',
            ),
        ).toEqual([
            ['Name', 'Username'],
            ['Moyo, Amara', 'amara'],
            ['Say "Hi"', ''],
        ]);
        expect(parseCsv('First name;Last name\nAmara;Moyo')).toEqual([
            ['First name', 'Last name'],
            ['Amara', 'Moyo'],
        ]);
    });

    it('exports cards safely for spreadsheets', () => {
        const csv = cardsCsv(
            [
                {
                    name: '=cmd()',
                    username: 'amara1234',
                    password: 'tiger-1234-maple',
                },
            ],
            'https://km.test/login',
        );

        expect(csv.split('\r\n')[1]).toBe(
            "'=cmd(),amara1234,tiger-1234-maple,https://km.test/login",
        );
    });
});
