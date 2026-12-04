<?php
// Minimal one-sheet .xlsx writer (ZipArchive + SpreadsheetML), so reports need no extra library.
// Cell values: string -> text, int|float -> number (money format), DateTimeInterface -> date, null -> empty.
// shortcut: one sheet, fixed styles; switch to phpoffice/phpspreadsheet if reports need charts or several sheets.
declare(strict_types=1);

/** Builds the workbook and returns the path of a temp file (caller deletes it). $totals: column index => true adds a SUM row. */
function xlsx_build(string $sheetName, array $header, array $rows, array $widths = [], array $totals = []): string
{
    $col = function (int $i): string { // 0 -> A, 26 -> AA
        for ($s = ''; $i >= 0; $i = intdiv($i, 26) - 1) $s = chr(65 + $i % 26) . $s;
        return $s;
    };
    $esc = fn(string $v) => htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    // Styles: 0 plain, 1 bold header, 2 date, 3 money, 4 bold money (totals row)
    $cell = function (string $ref, $v, bool $bold = false) use ($esc): string {
        if ($v === null || $v === '') return '';
        if ($v instanceof DateTimeInterface) return sprintf('<c r="%s" s="2"><v>%s</v></c>', $ref, ($v->getTimestamp() + $v->getOffset()) / 86400 + 25569);
        if (is_int($v) || is_float($v)) return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $ref, $bold ? 4 : 3, $v);
        return sprintf('<c r="%s" t="inlineStr"%s><is><t xml:space="preserve">%s</t></is></c>', $ref, $bold ? ' s="1"' : '', $esc((string)$v));
    };

    $xmlRows = '';
    foreach (array_merge([$header], $rows) as $r => $values) {
        $xmlRows .= '<row r="' . ($r + 1) . '">';
        foreach (array_values($values) as $c => $v) $xmlRows .= $r === 0 ? $cell($col($c) . '1', (string)$v, true) : $cell($col($c) . ($r + 1), $v);
        $xmlRows .= '</row>';
    }
    if ($totals && $rows) {
        $n = count($rows) + 2;
        $xmlRows .= "<row r=\"$n\">" . $cell("A$n", 'Total', true);
        foreach (array_keys($totals) as $c) $xmlRows .= sprintf('<c r="%s%d" s="4"><f>SUM(%1$s2:%1$s%d)</f></c>', $col($c), $n, $n - 1);
        $xmlRows .= '</row>';
    }
    $cols = '';
    foreach ($widths as $i => $w) $cols .= sprintf('<col min="%d" max="%1$d" width="%s" customWidth="1"/>', $i + 1, $w);

    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $esc(mb_substr($sheetName, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="yyyy-mm-dd"/><numFmt numFmtId="165" formatCode="#,##0.00"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="5"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="165" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/></cellXfs></styleSheet>',
        'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . ($cols ? "<cols>$cols</cols>" : '') . "<sheetData>$xmlRows</sheetData></worksheet>",
    ];

    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Cannot create xlsx file.');
    foreach ($files as $name => $xml) $zip->addFromString($name, $xml);
    $zip->close();
    return $path;
}
