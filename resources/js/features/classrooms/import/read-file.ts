import { parseCsv } from './parse';

/**
 * Reads the first sheet of an .xlsx file or a .csv file into a grid of
 * cells, entirely in the browser.
 */
export async function readSpreadsheet(file: File): Promise<unknown[][]> {
    const name = file.name.toLowerCase();

    if (name.endsWith('.csv') || name.endsWith('.txt')) {
        return parseCsv(await file.text());
    }

    if (name.endsWith('.xlsx')) {
        const { readSheet } = await import('read-excel-file/browser');

        return (await readSheet(file)) as unknown[][];
    }

    if (name.endsWith('.xls')) {
        throw new Error(
            'Old .xls files are not supported. In Excel, use File › Save As › Excel Workbook (.xlsx) or CSV.',
        );
    }

    throw new Error('Choose an Excel (.xlsx) or CSV file.');
}
