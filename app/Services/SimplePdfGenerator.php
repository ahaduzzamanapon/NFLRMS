<?php

namespace App\Services;

/**
 * Lightweight pure-PHP PDF 1.4 generator for statutory tabular reports.
 * Produces standards-compliant downloadable application/pdf files with
 * multi-page pagination, header/footer banners, and clean table grids.
 */
class SimplePdfGenerator
{
    private float $pageWidth = 841.89; // A4 Landscape (pt)

    private float $pageHeight = 595.28;

    private float $marginX = 36.0;

    private float $marginTop = 40.0;

    private float $marginBottom = 42.0;

    /** @var array<int, string> */
    private array $pages = [];

    private string $currentStream = '';

    private float $cursorY = 0.0;

    /**
     * Generate a PDF binary string for a single report.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function generateSingleReport(array $reportData): string
    {
        return $this->generateCatalog([$reportData], $reportData['meta']['name'] ?? 'Statutory Report');
    }

    /**
     * Generate a PDF binary string for one or more reports.
     *
     * @param  array<int, array<string, mixed>>  $reports
     */
    public function generateCatalog(array $reports, string $documentTitle = 'NFLRMS Statutory Report Catalog'): string
    {
        $this->pages = [];
        $this->startNewPage();

        // Government Header Banner
        $this->drawBanner($documentTitle);

        foreach ($reports as $index => $reportData) {
            if ($index > 0 && $this->cursorY < 160) {
                $this->startNewPage();
            }

            $meta = $reportData['meta'] ?? [];
            $reportId = (string) ($meta['id'] ?? 'RPT');
            $reportName = (string) ($meta['name'] ?? 'Report');
            $category = (string) ($meta['category'] ?? 'General');
            $totalCount = (string) ($reportData['totalCount'] ?? count($reportData['rows'] ?? []));

            // Section Title Bar
            $this->ensureSpace(54);
            $usableW = $this->pageWidth - ($this->marginX * 2);
            $this->drawRect($this->marginX, $this->cursorY - 22, $usableW, 22, [0.93, 0.96, 0.94], [0.80, 0.88, 0.83]);
            $this->drawText($this->marginX + 8, $this->cursorY - 15, "{$reportId} - {$reportName}", 10, true, [0.05, 0.30, 0.20]);
            $rightMeta = "Category: {$category} | Records: {$totalCount}";
            $this->drawText($this->pageWidth - $this->marginX - $this->approxWidth($rightMeta, 8) - 8, $this->cursorY - 14, $rightMeta, 8, false, [0.35, 0.40, 0.45]);
            $this->cursorY -= 28;

            // Summary strip if present
            if (! empty($reportData['summary']) && is_array($reportData['summary'])) {
                $summaryParts = [];
                foreach ($reportData['summary'] as $k => $v) {
                    $summaryParts[] = $this->sanitizeText((string) $k).': '.$this->sanitizeText((string) $v);
                }
                $summaryLine = implode('   |   ', $summaryParts);
                $this->drawText($this->marginX + 4, $this->cursorY - 8, $summaryLine, 8.5, true, [0.15, 0.25, 0.30]);
                $this->cursorY -= 16;
            }

            // Table
            $headers = array_values($reportData['headers'] ?? []);
            $rows = $reportData['rows'] ?? [];
            $this->drawTable($headers, $rows);

            $this->cursorY -= 18;
        }

        // Verification footer on last page
        $this->ensureSpace(34);
        $hash = strtoupper(md5($documentTitle.date('Y-m-d')));
        $this->drawLine($this->marginX, $this->cursorY, $this->pageWidth - $this->marginX, $this->cursorY, [0.80, 0.84, 0.87]);
        $this->cursorY -= 14;
        $this->drawText($this->marginX, $this->cursorY, 'Digitally Generated Official Record - Ministry of Home Affairs, Government of Bangladesh (NFLRMS)', 8, false, [0.40, 0.45, 0.50]);
        $hashLabel = "VERIFICATION HASH: {$hash}";
        $this->drawText($this->pageWidth - $this->marginX - $this->approxWidth($hashLabel, 7.5), $this->cursorY, $hashLabel, 7.5, false, [0.40, 0.45, 0.50]);

        $this->finishCurrentPage();

        return $this->compilePdf($documentTitle);
    }

    private function drawBanner(string $title): void
    {
        $usableW = $this->pageWidth - ($this->marginX * 2);
        $this->drawRect($this->marginX, $this->cursorY - 58, $usableW, 58, [0.05, 0.28, 0.19]);

        $this->drawCenteredText($this->cursorY - 17, "GOVERNMENT OF THE PEOPLE'S REPUBLIC OF BANGLADESH", 11, true, [1, 1, 1]);
        $this->drawCenteredText($this->cursorY - 31, 'Ministry of Home Affairs - National Firearms License & Record Management System (NFLRMS)', 9, false, [0.88, 0.94, 0.90]);
        $this->drawCenteredText($this->cursorY - 46, $title.'   |   Generated: '.date('d M Y, H:i'), 8.5, true, [0.92, 0.82, 0.50]);

        $this->cursorY -= 72;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function drawTable(array $headers, array $rows): void
    {
        $colCount = max(1, count($headers));
        $usableW = $this->pageWidth - ($this->marginX * 2);
        $colW = $usableW / $colCount;
        $rowH = 18.0;

        $drawHeader = function () use ($headers, $colW, $usableW, $rowH): void {
            $this->ensureSpace($rowH + 16);
            $this->drawRect($this->marginX, $this->cursorY - $rowH, $usableW, $rowH, [0.10, 0.45, 0.31]);
            foreach ($headers as $i => $h) {
                $x = $this->marginX + ($i * $colW) + 5;
                $maxChars = max(6, (int) floor(($colW - 10) / 4.6));
                $text = $this->truncate($this->sanitizeText((string) $h), $maxChars);
                $this->drawText($x, $this->cursorY - 12.5, $text, 8, true, [1, 1, 1]);
            }
            $this->cursorY -= $rowH;
        };

        $drawHeader();

        if (empty($rows)) {
            $this->ensureSpace($rowH);
            $this->drawRect($this->marginX, $this->cursorY - $rowH, $usableW, $rowH, [0.99, 0.99, 0.99], [0.88, 0.90, 0.92]);
            $this->drawText($this->marginX + 8, $this->cursorY - 12.5, 'No records found.', 8, false, [0.45, 0.50, 0.55]);
            $this->cursorY -= $rowH;

            return;
        }

        foreach ($rows as $rowIdx => $row) {
            if ($this->cursorY - $rowH < $this->marginBottom) {
                $this->startNewPage();
                $drawHeader();
            }

            $fill = ($rowIdx % 2 === 1) ? [0.97, 0.98, 0.98] : [1.0, 1.0, 1.0];
            $this->drawRect($this->marginX, $this->cursorY - $rowH, $usableW, $rowH, $fill, [0.90, 0.92, 0.94]);

            $values = array_values($row);
            for ($i = 0; $i < $colCount; $i++) {
                $val = isset($values[$i]) ? (string) $values[$i] : '';
                $x = $this->marginX + ($i * $colW) + 5;
                $maxChars = max(6, (int) floor(($colW - 10) / 4.4));
                $text = $this->truncate($this->sanitizeText($val), $maxChars);
                $this->drawText($x, $this->cursorY - 12.5, $text, 7.8, false, [0.15, 0.18, 0.22]);
            }

            $this->cursorY -= $rowH;
        }
    }

    private function startNewPage(): void
    {
        if ($this->currentStream !== '') {
            $this->finishCurrentPage();
        }
        $this->currentStream = '';
        $this->cursorY = $this->pageHeight - $this->marginTop;
    }

    private function finishCurrentPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
            $this->currentStream = '';
        }
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->cursorY - $needed < $this->marginBottom) {
            $this->startNewPage();
        }
    }

    /**
     * @param  array<int, float>  $fillRgb
     * @param  array<int, float>|null  $strokeRgb
     */
    private function drawRect(float $x, float $y, float $w, float $h, array $fillRgb, ?array $strokeRgb = null): void
    {
        $op = $strokeRgb ? 'B' : 'f';
        $cmd = sprintf('q %.3F %.3F %.3F rg ', $fillRgb[0], $fillRgb[1], $fillRgb[2]);
        if ($strokeRgb) {
            $cmd .= sprintf('0.5 w %.3F %.3F %.3F RG ', $strokeRgb[0], $strokeRgb[1], $strokeRgb[2]);
        }
        $cmd .= sprintf("%.2F %.2F %.2F %.2F re %s Q\n", $x, $y, $w, $h, $op);
        $this->currentStream .= $cmd;
    }

    /**
     * @param  array<int, float>  $rgb
     */
    private function drawLine(float $x1, float $y1, float $x2, float $y2, array $rgb): void
    {
        $this->currentStream .= sprintf(
            "q 0.7 w %.3F %.3F %.3F RG %.2F %.2F m %.2F %.2F l S Q\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    /**
     * @param  array<int, float>  $rgb
     */
    private function drawText(float $x, float $y, string $text, float $size, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $font = $bold ? '/F2' : '/F1';
        $escaped = $this->escapePdfString($this->sanitizeText($text));
        $this->currentStream .= sprintf(
            "BT %s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        );
    }

    /**
     * @param  array<int, float>  $rgb
     */
    private function drawCenteredText(float $y, string $text, float $size, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $sanitized = $this->sanitizeText($text);
        $w = $this->approxWidth($sanitized, $size);
        $x = max($this->marginX, ($this->pageWidth - $w) / 2);
        $this->drawText($x, $y, $sanitized, $size, $bold, $rgb);
    }

    private function approxWidth(string $text, float $fontSize): float
    {
        return strlen($text) * $fontSize * 0.48;
    }

    private function sanitizeText(string $text): string
    {
        // Replace BDT symbol and common unicode punctuation with clean ASCII equivalents for Type1 Helvetica
        $replacements = [
            '৳' => 'BDT ',
            '→' => '->',
            '—' => '-',
            '–' => '-',
            '•' => '-',
            '·' => '-',
            '‘' => "'",
            '’' => "'",
            '“' => '"',
            '”' => '"',
            "\r" => ' ',
            "\n" => ' ',
        ];
        $text = strtr($text, $replacements);
        $ascii = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';

        return trim(preg_replace('/\s+/', ' ', $ascii) ?? '');
    }

    private function truncate(string $text, int $maxLen): string
    {
        if (strlen($text) <= $maxLen) {
            return $text;
        }

        return substr($text, 0, max(1, $maxLen - 3)).'...';
    }

    private function escapePdfString(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function compilePdf(string $title): string
    {
        $totalPages = count($this->pages);

        // Add page numbers to every page stream
        foreach ($this->pages as $idx => $stream) {
            $pageLabel = 'Page '.($idx + 1).' of '.$totalPages;
            $x = $this->pageWidth - $this->marginX - $this->approxWidth($pageLabel, 8);
            $footerCmd = sprintf(
                "BT /F1 8.00 Tf 0.450 0.500 0.550 rg 1 0 0 1 %.2F 20.00 Tm (%s) Tj ET\n",
                $x,
                $this->escapePdfString($pageLabel)
            );
            $this->pages[$idx] = $stream.$footerCmd;
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageObjIds = [];
        $nextId = 5;

        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjIds[] = "{$pageId} 0 R";

            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageObjIds).'] /Count '.count($pageObjIds).' >>';

        $infoId = $nextId++;
        $objects[$infoId] = '<< /Title ('.$this->escapePdfString($this->sanitizeText($title)).') /Producer (NFLRMS PDF Engine) >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info {$infoId} 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
