<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CompanySetting;

final class DocumentPdfService
{
    private const BRAND_BLUE = [13, 110, 253];
    private const BRAND_SOFT = [237, 244, 255];
    private const BRAND_DARK = [15, 23, 42];

    public function streamQuote(array $quote, array $items): never
    {
        $company = (new CompanySetting())->first();
        $pdf = $this->makePdf($this->buildCompanyFooterLines($company));
        $this->renderHeader($pdf, $company, 'DEVIS', $quote['quote_number']);
        $this->renderParty($pdf, $quote['client_name'], $quote['client_address'] ?? '', $quote['client_phone'] ?? '', $quote['client_email'] ?? '');
        $this->renderMeta($pdf, [
            'Date devis' => $quote['quote_date'],
        ]);
        $quoteCurrency = normalize_currency_code($quote['currency_code'] ?? ($company['currency_code'] ?? 'USD'));
        $this->renderItems($pdf, $items, $quoteCurrency);
        $this->renderTotals($pdf, (float) $quote['subtotal'], (float) $quote['discount_amount'], tax_rate_label($quote['tax_rate'] ?? 0), (float) $quote['tax_amount'], (float) $quote['grand_total'], $quoteCurrency);
        $this->renderBankDetails($pdf, $company);
        $pdf->Output('I', $quote['quote_number'] . '.pdf');
        exit;
    }

    public function streamInvoice(array $invoice, array $items): never
    {
        $company = (new CompanySetting())->first();
        $invoiceCurrency = normalize_currency_code($invoice['currency_code'] ?? 'USD');
        $pdf = $this->makePdf($this->buildCompanyFooterLines($company));
        $this->renderHeader($pdf, $company, 'FACTURE', $invoice['invoice_number']);
        $this->renderParty($pdf, $invoice['client_name'], $invoice['client_address'] ?? '', $invoice['client_phone'] ?? '', $invoice['client_email'] ?? '');
        $this->renderMeta($pdf, [
            'Date facture' => $invoice['invoice_date'],
            'Échéance' => $invoice['due_date'] ?: '—',
            'Devise' => currency_symbol($invoiceCurrency),
            'Solde' => format_money($invoice['balance_due'], $invoiceCurrency),
        ]);
        $this->renderItems($pdf, $items, $invoiceCurrency);
        $this->renderTotals($pdf, (float) $invoice['subtotal'], (float) $invoice['discount_amount'], tax_rate_label($invoice['tax_rate'] ?? 0), (float) $invoice['tax_amount'], (float) $invoice['grand_total'], $invoiceCurrency);
        $pdf->Ln(4);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 8, $this->pdfText('Montant payé : ' . format_money($invoice['amount_paid'], $invoiceCurrency)), 0, 1, 'R');
        $this->renderBankDetails($pdf, $company);
        $pdf->Output('I', $invoice['invoice_number'] . '.pdf');
        exit;
    }

    public function streamStockAvailabilityReport(StockAvailabilityReport $report): never
    {
        $company = (new CompanySetting())->first();
        $pdf = $this->makePdf($this->buildCompanyFooterLines($company));
        $pdf->SetTitle($this->pdfText('Rapport stock disponible'));
        $this->renderHeader($pdf, $company, 'RAPPORT STOCK', date('YmdHis'));
        $this->renderMeta($pdf, [
            'Emplacement' => $report->locationName,
            'Généré le' => $report->generatedAt,
            'Produits listés' => (string) count($report->products),
        ]);
        $this->renderStockAvailabilityItems($pdf, $report);
        $pdf->Output('I', 'rapport_stock_disponible_' . date('Ymd_His') . '.pdf');
        exit;
    }

    public function streamPayroll(array $payroll, array $items): never
    {
        $company = (new CompanySetting())->first();
        $pdf = $this->makePdf($this->buildCompanyFooterLines($company));
        $pdf->SetTitle($this->pdfText('Bulletin de paie'));
        $this->renderHeader($pdf, $company, 'BULLETIN DE PAIE', (string) $payroll['id']);
        $statuses = ['draft' => 'Brouillon', 'validated' => 'Validé', 'paid' => 'Payé'];
        $meta = [
            'Période' => substr($payroll['period'], 0, 7),
            'Matricule' => $payroll['employee_number'],
            'Agent' => $payroll['employee_name'],
            'Fonction' => $payroll['job_title'],
            'Statut' => $statuses[$payroll['status']] ?? $payroll['status'],
            'Salaire de base' => $payroll['base_salary'] . ' USD',
        ];
        if ($payroll['paid_at']) {
            $meta['Payé le'] = $payroll['paid_at'];
            $meta['Mode'] = payment_method_label($payroll['payment_method']);
        }
        $this->renderMeta($pdf, $meta);
        $pdf->SetTextColor(...self::BRAND_DARK);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 8, $this->pdfText('Primes et retenues'), 0, 1);
        $pdf->SetFont('Arial', '', 10);
        if (!$items) {
            $pdf->Cell(0, 7, $this->pdfText('Aucune prime ni retenue.'), 0, 1);
        }
        foreach ($items as $item) {
            $pdf->MultiCell(0, 6, $this->pdfText(($item['kind'] === 'bonus' ? 'Prime : ' : 'Retenue : ') . $item['label'] . ' — ' . $item['amount'] . ' USD'), 1);
        }
        $pdf->Ln(4);
        $this->renderMeta($pdf, [
            'Total primes' => $payroll['bonus_total'] . ' USD',
            'Total retenues' => $payroll['deduction_total'] . ' USD',
            'Net à payer' => $payroll['net_salary'] . ' USD',
        ]);
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->MultiCell(0, 5, $this->pdfText('Primes et retenues saisies manuellement ; aucun calcul fiscal ou social automatique.'));
        $pdf->Output('I', 'bulletin_paie_' . (int) $payroll['id'] . '.pdf');
        exit;
    }

    private function makePdf(array $footerLines): \FPDF
    {
        require_once base_path('pages/pdf/fpdf.php');
        $pdf = new class() extends \FPDF {
            private array $footerLines = [];

            public function setFooterLines(array $footerLines): void
            {
                $this->footerLines = $footerLines;
            }

            public function Footer(): void
            {
                if ($this->footerLines === []) {
                    return;
                }

                $this->SetY(-22);
                $this->SetDrawColor(220, 230, 244);
                $this->SetLineWidth(0.35);
                $this->Line(12, $this->GetY(), 198, $this->GetY());
                $this->Ln(2.5);
                $this->SetTextColor(100, 116, 139);
                $this->SetFont('Arial', '', 8.5);

                foreach ($this->footerLines as $line) {
                    $this->Cell(0, 4, $line, 0, 1, 'C');
                }
            }
        };
        $pdf->setFooterLines($footerLines);
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 30);
        $pdf->SetMargins(12, 12, 12);
        return $pdf;
    }

    private function renderHeader(\FPDF $pdf, ?array $company, string $title, string $number): void
    {
        $logoPath = $this->resolveLogoPath();

        if ($logoPath !== null) {
            $pdf->Image($logoPath, 12, 10, 46);
            $topY = 12;
        } else {
            $topY = 12;
        }

        $rightX = 150;
        $rightWidth = 48;

        $pdf->SetXY($rightX, $topY);
        $pdf->SetFillColor(...self::BRAND_BLUE);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell($rightWidth, 10, $this->pdfText($title), 0, 1, 'C', true);

        $pdf->SetXY($rightX, $topY + 13);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetTextColor(...self::BRAND_BLUE);
        $pdf->Cell($rightWidth, 6, $this->pdfText('N° ' . $number), 0, 1, 'R');
        $pdf->Ln(16);
    }

    private function renderParty(\FPDF $pdf, string $name, string $address, string $phone, string $email): void
    {
        $startY = $pdf->GetY();
        $pdf->SetFillColor(...self::BRAND_SOFT);
        $pdf->SetDrawColor(220, 230, 244);
        $pdf->Rect(12, $startY, 186, 30, 'FD');
        $pdf->SetXY(16, $startY + 3);
        $pdf->SetTextColor(...self::BRAND_BLUE);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, $this->pdfText('Client'), 0, 1);
        $pdf->SetX(16);
        $pdf->SetTextColor(...self::BRAND_DARK);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, $this->pdfText($name), 0, 1);
        $pdf->SetX(16);
        $pdf->SetFont('Arial', '', 9.5);
        if ($address !== '') {
            $pdf->Cell(0, 5, $this->pdfText($address), 0, 1);
            $pdf->SetX(16);
        }
        $contact = trim($phone . '   ' . $email);
        if ($contact !== '') {
            $pdf->Cell(0, 5, $this->pdfText($contact), 0, 1);
        }
        $pdf->SetY($startY + 38);
        $pdf->Ln(5);
    }

    private function renderMeta(\FPDF $pdf, array $meta): void
    {
        $pdf->SetFillColor(248, 250, 252);
        $pdf->SetDrawColor(226, 232, 240);
        $pdf->SetFont('Arial', '', 10);
        foreach ($meta as $label => $value) {
            $pdf->SetTextColor(...self::BRAND_BLUE);
            $pdf->Cell(45, 8, $this->pdfText($label . ' :'), 1, 0, 'L', true);
            $pdf->SetTextColor(...self::BRAND_DARK);
            $pdf->Cell(0, 8, $this->pdfText((string) $value), 1, 1, 'L', false);
        }
        $pdf->Ln(3);
    }

    private function renderItems(\FPDF $pdf, array $items, string $currencyCode): void
    {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(...self::BRAND_BLUE);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(80, 8, $this->pdfText('Description'), 1, 0, 'L', true);
        $pdf->Cell(20, 8, $this->pdfText('Type'), 1, 0, 'C', true);
        $pdf->Cell(20, 8, $this->pdfText('Qté'), 1, 0, 'R', true);
        $pdf->Cell(35, 8, $this->pdfText('Prix unitaire'), 1, 0, 'R', true);
        $pdf->Cell(35, 8, $this->pdfText('Total'), 1, 1, 'R', true);

        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('Arial', '', 10);
        $fill = false;
        foreach ($items as $item) {
            $description = (string) $item['description'];
            $type = $item['item_type'] === 'product' ? 'Produit' : 'Service';
            $pdf->SetFillColor($fill ? 248 : 255, $fill ? 250 : 255, $fill ? 252 : 255);
            $pdf->Cell(80, 8, $this->pdfText(mb_strimwidth($description, 0, 40, '...')), 1, 0, 'L', true);
            $pdf->Cell(20, 8, $this->pdfText($type), 1, 0, 'C', true);
            $pdf->Cell(20, 8, number_format((float) $item['quantity'], 2, ',', ' '), 1, 0, 'R', true);
            $pdf->Cell(35, 8, $this->pdfText(format_money($item['unit_price'], $currencyCode)), 1, 0, 'R', true);
            $pdf->Cell(35, 8, $this->pdfText(format_money($item['line_total'], $currencyCode)), 1, 1, 'R', true);
            $fill = !$fill;
        }
    }

    private function renderTotals(\FPDF $pdf, float $subtotal, float $discount, string $taxLabel, float $tax, float $grandTotal, string $currencyCode): void
    {
        $pdf->Ln(4);
        $startX = 132;
        $startY = $pdf->GetY();
        $pdf->SetFillColor(...self::BRAND_SOFT);
        $pdf->SetDrawColor(220, 230, 244);
        $pdf->Rect($startX, $startY, 66, 34, 'FD');
        $pdf->SetXY($startX + 4, $startY + 4);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(30, 6, $this->pdfText('Sous-total'), 0, 0, 'L');
        $pdf->Cell(28, 6, $this->pdfText(format_money($subtotal, $currencyCode)), 0, 1, 'R');
        $pdf->SetX($startX + 4);
        $pdf->Cell(30, 6, $this->pdfText('Remise'), 0, 0, 'L');
        $pdf->Cell(28, 6, $this->pdfText(format_money($discount, $currencyCode)), 0, 1, 'R');
        $pdf->SetX($startX + 4);
        $pdf->Cell(30, 6, $this->pdfText($taxLabel), 0, 0, 'L');
        $pdf->Cell(28, 6, $this->pdfText(format_money($tax, $currencyCode)), 0, 1, 'R');
        $pdf->SetX($startX + 4);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetTextColor(...self::BRAND_BLUE);
        $pdf->Cell(30, 8, $this->pdfText('Total TTC'), 0, 0, 'L');
        $pdf->Cell(28, 8, $this->pdfText(format_money($grandTotal, $currencyCode)), 0, 1, 'R');
        $pdf->SetTextColor(...self::BRAND_DARK);
        $pdf->Ln(6);
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->MultiCell(0, 5, $this->pdfText('Merci pour votre confiance. Document généré par Focus Group ERP.'));
    }

    private function renderBankDetails(\FPDF $pdf, ?array $company): void
    {
        $details = array_filter([
            'Banque' => trim((string) ($company['bank_name'] ?? '')),
            'Compte USD' => trim((string) ($company['bank_account_usd'] ?? '')),
            'Compte CDF' => trim((string) ($company['bank_account_cdf'] ?? '')),
            'SWIFT' => trim((string) ($company['swift_code'] ?? '')),
            'IBAN' => trim((string) ($company['iban'] ?? '')),
        ], static fn (string $value): bool => $value !== '');

        if ($details === []) {
            return;
        }

        $pdf->Ln(3);
        $pdf->SetFillColor(248, 250, 252);
        $pdf->SetDrawColor(226, 232, 240);
        $pdf->SetTextColor(...self::BRAND_BLUE);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 8, $this->pdfText('Coordonnées bancaires'), 1, 1, 'L', true);
        $pdf->SetFont('Arial', '', 9.5);

        foreach ($details as $label => $value) {
            $pdf->SetTextColor(...self::BRAND_BLUE);
            $pdf->Cell(38, 7, $this->pdfText($label . ' :'), 1, 0, 'L', true);
            $pdf->SetTextColor(...self::BRAND_DARK);
            $pdf->Cell(0, 7, $this->pdfText($value), 1, 1, 'L');
        }

        $pdf->Ln(2);
    }

    private function renderStockAvailabilityItems(\FPDF $pdf, StockAvailabilityReport $report): void
    {
        $widths = $report->isShopStock ? [74, 22, 30, 30, 30] : [100, 26, 30, 30];
        $this->renderStockTableHeader($pdf, $report->columns(), $widths);
        $fill = false;

        foreach ($report->rows() as $row) {
            $pdf->SetFont('Arial', '', 9);
            $values = array_values($row);
            $lines = [];
            foreach ($values as $index => $value) {
                $text = is_float($value) ? number_format($value, 2, ',', ' ') : $value;
                $lines[] = $this->wrapStockCell($pdf, $this->pdfText($text), $widths[$index] - 2);
            }
            $height = max(array_map('count', $lines)) * 5 + 2;
            if ($pdf->GetY() + $height > $pdf->GetPageHeight() - 30) {
                $pdf->AddPage();
                $this->renderStockTableHeader($pdf, $report->columns(), $widths);
                $pdf->SetFont('Arial', '', 9);
            }

            $pdf->SetTextColor(...self::BRAND_DARK);
            $pdf->SetFillColor($fill ? 248 : 255, $fill ? 250 : 255, $fill ? 252 : 255);
            $x = 12;
            $y = $pdf->GetY();
            foreach ($lines as $index => $cellLines) {
                $pdf->Rect($x, $y, $widths[$index], $height, 'DF');
                $pdf->SetXY($x, $y + 1);
                $pdf->MultiCell($widths[$index], 5, implode("\n", $cellLines), 0, $index >= 2 ? 'R' : 'L');
                $x += $widths[$index];
            }
            $pdf->SetXY(12, $y + $height);

            $fill = !$fill;
        }

        if ($report->products === []) {
            $pdf->SetTextColor(...self::BRAND_DARK);
            $pdf->SetFont('Arial', 'I', 10);
            $pdf->Cell(0, 10, $this->pdfText('Aucun produit à afficher.'), 1, 1, 'C');
        }
    }

    private function renderStockTableHeader(\FPDF $pdf, array $columns, array $widths): void
    {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(...self::BRAND_BLUE);
        $pdf->SetTextColor(255, 255, 255);
        $labels = array_values($columns);
        foreach ($labels as $index => $label) {
            $pdf->Cell($widths[$index], 8, $this->pdfText($label), 1, $index === count($labels) - 1 ? 1 : 0, $index >= 2 ? 'R' : 'L', true);
        }
    }

    private function wrapStockCell(\FPDF $pdf, string $text, float $width): array
    {
        $lines = [];
        $line = '';
        foreach (str_split(str_replace(["\r", "\n"], ' ', $text)) as $character) {
            if ($line !== '' && $pdf->GetStringWidth($line . $character) > $width) {
                $lines[] = $line;
                $line = '';
            }
            $line .= $character;
        }
        $lines[] = $line;
        return $lines;
    }

    private function pdfText(?string $text): string
    {
        $value = (string) ($text ?? '');
        $converted = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);

        if ($converted !== false) {
            return $converted;
        }

        return utf8_decode($value);
    }

    private function buildCompanyFooterLines(?array $company): array
    {
        if ($company === null) {
            return [];
        }

        $lines = [];
        $companyName = trim((string) ($company['company_name'] ?? ''));
        if ($companyName !== '') {
            $lines[] = $this->pdfText($companyName);
        }

        $contactParts = [];
        $address = trim((string) ($company['address'] ?? ''));
        if ($address !== '') {
            $contactParts[] = $address;
        }

        $phone = trim((string) ($company['phone'] ?? ''));
        if ($phone !== '') {
            $contactParts[] = 'Tél: ' . $phone;
        }

        $email = trim((string) ($company['email'] ?? ''));
        if ($email !== '') {
            $contactParts[] = $email;
        }

        if ($contactParts !== []) {
            $lines[] = $this->pdfText(implode('  |  ', $contactParts));
        }

        $identifiers = [];
        if (!empty($company['tax_id'])) {
            $identifiers[] = 'NIF: ' . (string) $company['tax_id'];
        }
        if (!empty($company['idnat'])) {
            $identifiers[] = 'IDNAT: ' . (string) $company['idnat'];
        }
        if (!empty($company['commerce_register'])) {
            $identifiers[] = 'RCCM: ' . (string) $company['commerce_register'];
        }

        if ($identifiers !== []) {
            $lines[] = $this->pdfText(implode('  |  ', $identifiers));
        }

        return $lines;
    }

    private function resolveLogoPath(): ?string
    {
        $paths = [
            base_path('images/logo_focusprojet_bleu_pdf.jpg'),
            base_path('images/logo_focusprojet_bleu.png'),
            base_path('images/logo_focusprojet_1.png'),
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
