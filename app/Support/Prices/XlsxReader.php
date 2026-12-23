<?php

namespace App\Support\Prices;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads one sheet of an Excel workbook (.xlsx) as rows of cell values, keyed by
 * column letter. Enough for the World Bank's price workbook; no formulas, styles or dates.
 */
class XlsxReader
{
    /** @return array<int, array<string, string>> row number => [column => value] */
    public static function sheet(string $path, string $sheetName): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Not an Excel workbook.');
        }
        try {
            $strings = [];
            if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
                foreach (self::xml($xml)->si as $si) {
                    $strings[] = self::text($si);
                }
            }
            $target = self::sheetPath($zip, $sheetName);
            $sheet = self::xml($zip->getFromName($target) ?: throw new RuntimeException("Sheet [$sheetName] is missing."));
            $rows = [];
            foreach ($sheet->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    $column = preg_replace('/\d+/', '', (string) $c['r']);
                    if ((string) $c['t'] === 'inlineStr' && isset($c->is)) {
                        $cells[$column] = self::text($c->is);
                    } elseif (isset($c->v)) {
                        $cells[$column] = (string) $c['t'] === 's' ? ($strings[(int) (string) $c->v] ?? '') : (string) $c->v;
                    }
                }
                $rows[(int) $row['r']] = $cells;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private static function sheetPath(ZipArchive $zip, string $name): string
    {
        $book = self::xml($zip->getFromName('xl/workbook.xml') ?: throw new RuntimeException('The workbook has no sheets.'));
        $rels = self::xml($zip->getFromName('xl/_rels/workbook.xml.rels') ?: '');
        $id = null;
        foreach ($book->sheets->sheet as $sheet) {
            if (trim((string) $sheet['name']) === $name) {
                $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            }
        }
        foreach ($rels->Relationship as $rel) {
            if ((string) $rel['Id'] === $id) {
                $target = ltrim((string) $rel['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }
        throw new RuntimeException("Sheet [$name] is missing.");
    }

    /** The text of a string item: plain <t>, or rich-text runs <r><t>. */
    private static function text(SimpleXMLElement $item): string
    {
        if (isset($item->t)) {
            return (string) $item->t;
        }
        $text = '';
        foreach ($item->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    private static function xml(string $xml): SimpleXMLElement
    {
        $doc = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if ($doc === false) {
            throw new RuntimeException('The workbook could not be read.');
        }

        return $doc;
    }
}
