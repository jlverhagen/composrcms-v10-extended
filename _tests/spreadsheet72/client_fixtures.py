"""Generate only the three fixed preference fixtures, outside the CMS.

Run in a new private directory with openpyxl, XlsxWriter and soffice.
After clients.php succeeds, pass the PHP output path as the sole argument
to check both openpyxl modes and produce back.xlsx with Calc.
"""
import subprocess
import sys
import tempfile
from pathlib import Path
from zipfile import ZipFile

import openpyxl
import xlsxwriter

ROWS = [('ID', 'Username', 'Auto mark read'), (7201, 'Import72A', 1),
        (7202, 'Import72B', 0), (7203, 'Import72C', 1)]


def check(path, expected):
    with ZipFile(path) as archive:
        if archive.testzip() is not None:
            raise ValueError('Workbook CRC mismatch')
    for streaming in (True, False):
        book = openpyxl.load_workbook(path, read_only=streaming, data_only=False)
        try:
            if len(book.sheetnames) != 1 or list(book.active.values) != expected:
                raise ValueError(f'Unexpected cells in {path}')
        finally:
            book.close()


def calc(source, target, expected):
    with tempfile.TemporaryDirectory() as tmp:
        folder = Path(tmp).resolve()
        subprocess.run(['soffice', '-env:UserInstallation=' + (folder / 'profile').as_uri(),
                        '--headless', '--convert-to', 'xlsx', '--outdir', str(folder),
                        str(source.resolve())], check=True, timeout=90)
        output = folder / source.name
        check(output, expected)
        with target.open('xb') as stream:
            stream.write(output.read_bytes())


def generate():
    book = openpyxl.Workbook()
    for row in ROWS:
        book.active.append(row)
    with Path('inline.xlsx').open('xb') as file:
        book.save(file)
    book.close()
    with Path('shared.xlsx').open('xb') as file, xlsxwriter.Workbook(file) as book:
        sheet = book.add_worksheet()
        for i, row in enumerate(ROWS):
            sheet.write_row(i, 0, row)
    check('inline.xlsx', ROWS)
    check('shared.xlsx', ROWS)
    calc(Path('shared.xlsx'), Path('calc.xlsx'), ROWS)


if __name__ == '__main__':
    if len(sys.argv) == 1:
        generate()
    elif len(sys.argv) == 2:
        text_rows = [tuple(map(str, row)) for row in ROWS]
        path = Path(sys.argv[1])
        check(path, text_rows)
        calc(path, Path('back.xlsx'), text_rows)
    else:
        raise SystemExit('Expected no arguments or a single PHP-generated workbook')
