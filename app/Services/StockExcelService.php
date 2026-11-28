<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use ZipArchive;

final class StockExcelService
{
    public function stream(StockAvailabilityReport $report): never
    {
        $content = $this->build($report);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="rapport_stock_disponible_' . date('Ymd_His') . '.xlsx"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    public function build(StockAvailabilityReport $report): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('L’extension PHP ZIP est nécessaire pour exporter le rapport Excel.');
        }

        $path = tempnam(sys_get_temp_dir(), 'stock_xlsx_');
        if ($path === false) {
            throw new RuntimeException('Impossible de créer le fichier temporaire du rapport Excel.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Impossible de créer le rapport Excel.');
            }

            $files = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    . '<Default Extension="xml" ContentType="application/xml"/>'
                    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                    . '</Types>',
                '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                    . '</Relationships>',
                'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    . '<sheets><sheet name="Stock disponible" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                    . '</Relationships>',
                'xl/worksheets/sheet1.xml' => $this->worksheet($report),
            ];

            foreach ($files as $name => $content) {
                if (!$zip->addFromString($name, $content)) {
                    $zip->close();
                    throw new RuntimeException('Impossible de remplir le rapport Excel.');
                }
            }
            if (!$zip->close()) {
                throw new RuntimeException('Impossible de finaliser le rapport Excel.');
            }
            $content = file_get_contents($path);
            if ($content === false) {
                throw new RuntimeException('Impossible de lire le rapport Excel.');
            }
            return $content;
        } finally {
            unlink($path);
        }
    }

    private function worksheet(StockAvailabilityReport $report): string
    {
        $rows = [
            ['Rapport stock disponible'],
            ['Emplacement', $report->locationName],
            ['Généré le', $report->generatedAt],
            ['Produits listés', count($report->products)],
            [],
            array_values($report->columns()),
        ];
        foreach ($report->rows() as $row) {
            $rows[] = array_values($row);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols><col min="1" max="1" width="55" customWidth="1"/>'
            . '<col min="2" max="5" width="20" customWidth="1"/></cols><sheetData>';
        foreach ($rows as $index => $row) {
            $number = $index + 1;
            $xml .= '<row r="' . $number . '">';
            foreach ($row as $column => $value) {
                $reference = chr(65 + $column) . $number;
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="' . $reference . '" t="n"><v>' . $value . '</v></c>';
                } else {
                    $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value);
                    if ($text === null) {
                        throw new RuntimeException('Le rapport contient du texte UTF-8 invalide.');
                    }
                    $xml .= '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">'
                        . htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }
}
