<?php

declare(strict_types=1);

use App\Services\DocumentPdfService;
use App\Services\StockAvailabilityReport;
use App\Services\StockExcelService;

require __DIR__ . '/../app/Services/StockAvailabilityReport.php';
require __DIR__ . '/../app/Services/StockExcelService.php';
require __DIR__ . '/../app/Services/DocumentPdfService.php';
require __DIR__ . '/../pages/pdf/fpdf.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function sheetData(string $content): DOMXPath
{
    $path = tempnam(sys_get_temp_dir(), 'test_stock_');
    check($path !== false, 'Temporary file creation failed');
    try {
        check(file_put_contents($path, $content) !== false, 'Workbook write failed');
        $zip = new ZipArchive();
        check($zip->open($path) === true, 'Workbook is not a ZIP archive');
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        check($sheet !== false, 'Worksheet missing');
        check($zip->getFromName('xl/workbook.xml') !== false, 'Workbook missing');
        $zip->close();
        $xml = new DOMDocument();
        check($xml->loadXML($sheet), 'Worksheet XML invalid');
        $xpath = new DOMXPath($xml);
        $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        return $xpath;
    } finally {
        unlink($path);
    }
}

function cell(DOMXPath $sheet, string $reference): string
{
    return $sheet->evaluate('string(//s:c[@r="' . $reference . '"])');
}

function pdfTable(StockAvailabilityReport $report): string
{
    $pdf = new FPDF();
    $pdf->SetMargins(12, 12, 12);
    $pdf->SetAutoPageBreak(true, 30);
    $pdf->SetCompression(false);
    $pdf->AddPage();
    $method = new ReflectionMethod(DocumentPdfService::class, 'renderStockAvailabilityItems');
    $method->invoke(new DocumentPdfService(), $pdf, $report);
    return $pdf->Output('S');
}

$product = [
    'name' => '=Produit & spécial',
    'sku' => 'ABC-01',
    'unit_symbol' => 'pc',
    'unit_name' => 'pièce',
    'current_stock' => '12.50',
    'central_stock' => '8.25',
    'minimum_stock' => '2.00',
];
$service = new StockExcelService();

foreach ([false, true] as $shop) {
    $report = new StockAvailabilityReport([$product], $shop ? 'Extension A' : 'Stock général', $shop, '28/11/2026 18:00');
    $sheet = sheetData($service->build($report));
    check(cell($sheet, 'B2') === $report->locationName, 'Wrong location');
    check(cell($sheet, 'B3') === $report->generatedAt, 'Wrong date');
    check(cell($sheet, 'B4') === '1', 'Wrong product count');
    check(cell($sheet, 'A6') === 'Produit' && cell($sheet, 'B6') === 'Unité', 'Wrong column labels');
    check(cell($sheet, 'C6') === 'Disponible', 'Missing available stock');
    check(cell($sheet, 'D6') === ($shop ? 'Stock gén.' : 'Seuil min.'), 'Wrong location columns');
    check(cell($sheet, 'A7') === '=Produit & spécial (ABC-01)', 'Product text changed');
    check($sheet->evaluate('string(//s:c[@r="A7"]/@t)') === 'inlineStr', 'Product must not be a formula');
    check(cell($sheet, 'C7') === '12.5', 'Incorrect available stock');
    check($sheet->evaluate('string(//s:c[@r="C7"]/@t)') === 'n', 'Stock must be numeric');
    check(cell($sheet, 'D7') === ($shop ? '8.25' : '2'), 'Incorrect stock value');
    if ($shop) {
        check(cell($sheet, 'E6') === 'Seuil min.' && cell($sheet, 'E7') === '2', 'Incorrect shop minimum');
    }
    $pdf = pdfTable($report);
    check(str_contains($pdf, '(Produit)') && str_contains($pdf, '(Disponible)'), 'PDF columns missing');
    check(!str_contains($pdf, '(Statut)') && !str_contains($pdf, '(Cat'), 'Unexpected PDF columns');
    check(str_contains($pdf, '(Stock g') === $shop, 'Incorrect PDF location columns');
}

$empty = new StockAvailabilityReport([], 'Stock général', false, '28/11/2026 18:00');
check(cell(sheetData($service->build($empty)), 'A6') === 'Produit', 'Empty workbook missing headers');
check(str_contains(pdfTable($empty), 'Aucun produit'), 'Empty PDF missing message');

$longProduct = $product;
$longProduct['name'] = str_repeat('Long product ', 12);
$many = new StockAvailabilityReport(array_fill(0, 100, $longProduct), 'Extension A', true, '28/11/2026 18:00');
$pdf = pdfTable($many);
check(substr_count($pdf, '(Produit)') > 1, 'PDF headers must repeat across pages');
$sheet = sheetData($service->build($many));
check(cell($sheet, 'A106') === trim($longProduct['name']) . ' (ABC-01)', 'Last workbook row missing');
echo "Stock report tests passed.\n";
