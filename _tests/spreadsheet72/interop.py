"""Independent integration fixtures and reader assertions for #72.

Run in a new scratch directory, with openpyxl and XlsxWriter available.
No dependencies are added to the CMS installation.
"""
from pathlib import Path
import sys
from zipfile import ZipFile, ZIP_DEFLATED
from xml.etree import ElementTree as ET


def make_large(source, output, count=50000):
    main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
    with ZipFile(source) as z, ZipFile(output, 'x', ZIP_DEFLATED) as result:
        names = ['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml']
        for name in z.namelist():
            if name not in names:
                result.writestr(name, z.read(name))
        with result.open(names[0], 'w') as strings:
            strings.write(f'<sst xmlns="{main}" count="{count}" uniqueCount="{count}">'.encode())
            for i in range(count):
                strings.write(f'<si><t>Ω{i:06d}{"x" * 160}</t></si>'.encode())
            strings.write(b'</sst>')
        with result.open(names[1], 'w') as sheet:
            sheet.write(f'<worksheet xmlns="{main}"><sheetData>'.encode())
            for i in range(1, count + 1):
                sheet.write(f'<row r="{i}"><c r="A{i}" t="s"><v>{count-i}</v></c></row>'.encode())
            sheet.write(b'</sheetData></worksheet>')


def fixtures():
    import openpyxl
    import xlsxwriter
    rows = [['Name', 'Code', 'Count'], ['café Ω', '0002', 42]]
    book = openpyxl.Workbook()
    for row in rows:
        book.active.append(row)
    with Path('openpyxl.xlsx').open('xb') as f:
        book.save(f)
    with Path('xlsxwriter.xlsx').open('xb') as f, xlsxwriter.Workbook(f, {'in_memory': True}) as workbook:
        sheet = workbook.add_worksheet()
        for i, row in enumerate(rows):
            sheet.write_row(i, 0, row)


def verify(path):
    import openpyxl
    with ZipFile(path) as book:
        assert book.testzip() is None
        sheet = ET.fromstring(book.read('xl/worksheets/sheet1.xml'))
        assert not sheet.findall('.//{*}f')
    for streaming in (True, False):
        book = openpyxl.load_workbook(path, read_only=streaming, data_only=False)
        assert list(book.active.values) == [('Name', 'Reference', 'Text'), ('café Ω 🚀', '000123', '=1+2'),
                                            ('A&B', '<hello>', 'line1\nline2')]
        assert book.active['C2'].data_type == 's'
        book.close()


if __name__ == '__main__':
    if sys.argv[1] == 'fixtures':
        fixtures()
    elif sys.argv[1] == 'large':
        make_large(sys.argv[2], sys.argv[3])
    elif sys.argv[1] == 'verify':
        verify(sys.argv[2])
    else:
        raise SystemExit('Expected fixtures, large or verify')
