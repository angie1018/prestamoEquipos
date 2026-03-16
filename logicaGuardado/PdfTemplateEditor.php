<?php

declare(strict_types=1);

namespace PrestamoEquipos;

use setasign\Fpdi\Fpdi;

class PdfTemplateEditor
{
    private Fpdi $pdf;

    public function __construct()
    {
        $this->pdf = new Fpdi();
        $this->pdf->SetAutoPageBreak(false, 0);
    }

    public function importTemplate(string $templatePath, int $page = 1): void
    {
        $this->pdf->setSourceFile($templatePath);
        $tpl = $this->pdf->importPage($page);
        $size = $this->pdf->getTemplateSize($tpl);

        $this->pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $this->pdf->useTemplate($tpl);
    }

    public function writeText(float $x, float $y, string $text): void
    {
        $text = $this->toPdfEncoding($text);
        $this->pdf->SetFont('Arial', 'B', 8.5);
        $this->pdf->SetXY($x, $y);
        $this->pdf->Cell(0, 0, $text, 0, 0);
    }

    public function getTextWidth(string $text): float
    {
        $text = $this->toPdfEncoding($text);
        $this->pdf->SetFont('Arial', 'B', 8.5);
        return (float)$this->pdf->GetStringWidth($text);
    }

    public function writeWrappedTextUntilX(float $x, float $y, string $text, float $maxX, float $lineHeight = 3.8): void
    {
        $text = $this->toPdfEncoding($text);
        $width = max(1.0, $maxX - $x);
        $this->pdf->SetFont('Arial', 'B', 8.5);
        $this->pdf->SetXY($x, $y);
        $this->pdf->MultiCell($width, $lineHeight, $text, 0, 'L');
    }

    public function writeWrappedTextFirstLineAtX(
        float $firstLineX,
        float $nextLinesX,
        float $y,
        string $text,
        float $maxX,
        int $maxLines = 6,
        float $lineHeight = 3.8
    ): array {
        $text = $this->toPdfEncoding($text);
        $this->pdf->SetFont('Arial', 'B', 8.5);

        $firstWidth = max(1.0, $maxX - $firstLineX);
        $nextWidth = max(1.0, $maxX - $nextLinesX);
        $lines = $this->wrapTextByTwoWidths($text, $firstWidth, $nextWidth, $maxLines);
        $lastX = $firstLineX;
        $lastY = $y;
        $lastWidth = 0.0;
        $lastLine = '';

        foreach ($lines as $index => $line) {
            $lineX = $index === 0 ? $firstLineX : $nextLinesX;
            $lineY = $y + ($index * $lineHeight);
            $this->pdf->SetXY($lineX, $lineY);
            $this->pdf->Cell(0, 0, $line, 0, 0);

            $lastX = $lineX;
            $lastY = $lineY;
            $lastWidth = $this->pdf->GetStringWidth($line);
            $lastLine = $line;
        }

        return [
            'count' => count($lines),
            'last_x' => $lastX,
            'last_y' => $lastY,
            'last_width' => $lastWidth,
            'last_line' => $lastLine,
        ];
    }

    public function measureWrappedTextFirstLineAtX(
        float $firstLineX,
        float $nextLinesX,
        string $text,
        float $maxX,
        int $maxLines = 6
    ): array {
        $text = $this->toPdfEncoding($text);
        $this->pdf->SetFont('Arial', 'B', 8.5);

        $firstWidth = max(1.0, $maxX - $firstLineX);
        $nextWidth = max(1.0, $maxX - $nextLinesX);
        $lines = $this->wrapTextByTwoWidths($text, $firstWidth, $nextWidth, $maxLines);

        $lastWidth = 0.0;
        $lastLine = '';
        if (!empty($lines)) {
            $lastLine = (string)$lines[count($lines) - 1];
            $lastWidth = $this->pdf->GetStringWidth($lastLine);
        }

        return [
            'count' => count($lines),
            'last_width' => $lastWidth,
            'last_line' => $lastLine,
        ];
    }

    private function wrapTextByTwoWidths(string $text, float $firstWidth, float $nextWidth, int $maxLines): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '' || $maxLines <= 0) {
            return [];
        }

        $lines = [];
        $lineIndex = 0;

        foreach (explode("\n", $text) as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                $lines[] = '';
                if (count($lines) >= $maxLines) {
                    return $lines;
                }
                $lineIndex++;
                continue;
            }

            $words = preg_split('/\s+/', $paragraph) ?: [];
            $line = '';
            $widthForLine = $lineIndex === 0 ? $firstWidth : $nextWidth;

            foreach ($words as $word) {
                if ($word === '') {
                    continue;
                }

                $candidate = $line === '' ? $word : ($line . ' ' . $word);
                if ($this->pdf->GetStringWidth($candidate) <= $widthForLine) {
                    $line = $candidate;
                    continue;
                }

                if ($line !== '') {
                    $lines[] = $line;
                    if (count($lines) >= $maxLines) {
                        return $lines;
                    }
                    $lineIndex++;
                    $widthForLine = $lineIndex === 0 ? $firstWidth : $nextWidth;
                }

                if ($this->pdf->GetStringWidth($word) <= $widthForLine) {
                    $line = $word;
                    continue;
                }

                $chunks = $this->splitLongWord($word, $widthForLine);
                foreach ($chunks as $chunkIndex => $chunk) {
                    if ($chunkIndex < count($chunks) - 1) {
                        $lines[] = $chunk;
                        if (count($lines) >= $maxLines) {
                            return $lines;
                        }
                        $lineIndex++;
                        $widthForLine = $lineIndex === 0 ? $firstWidth : $nextWidth;
                    } else {
                        $line = $chunk;
                    }
                }
            }

            if ($line !== '' && count($lines) < $maxLines) {
                $lines[] = $line;
                if (count($lines) >= $maxLines) {
                    return $lines;
                }
                $lineIndex++;
            }
        }

        return $lines;
    }

    private function splitLongWord(string $word, float $maxWidth): array
    {
        $parts = [];
        $current = '';
        $length = strlen($word);

        for ($i = 0; $i < $length; $i++) {
            $char = substr($word, $i, 1);
            $candidate = $current . $char;
            if ($current !== '' && $this->pdf->GetStringWidth($candidate) > $maxWidth) {
                $parts[] = $current;
                $current = $char;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }

    private function toPdfEncoding(string $text): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            return $converted;
        }

        $fallback = utf8_decode($text);
        return $fallback === false ? $text : $fallback;
    }

    public function writeCheck(float $x, float $y): void
    {
        // ZapfDingbats "4" renders a check mark in core PDF fonts.
        $this->pdf->SetFont('ZapfDingbats', '', 11);
        $this->pdf->SetXY($x, $y);
        $this->pdf->Cell(0, 0, '4', 0, 0);
    }

    public function setTextColor(int $r, int $g, int $b): void
    {
        $this->pdf->SetTextColor($r, $g, $b);
    }

    public function setDrawColor(int $r, int $g, int $b): void
    {
        $this->pdf->SetDrawColor($r, $g, $b);
    }

    public function setFillColor(int $r, int $g, int $b): void
    {
        $this->pdf->SetFillColor($r, $g, $b);
    }

    public function setLineWidth(float $width): void
    {
        $this->pdf->SetLineWidth($width);
    }

    public function drawLine(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->pdf->Line($x1, $y1, $x2, $y2);
    }

    public function fillRect(float $x, float $y, float $w, float $h): void
    {
        $this->pdf->Rect($x, $y, $w, $h, 'F');
    }

    public function placeImageFromDataUrl(string $dataUrl, float $x, float $y, float $w, float $h): void
    {
        $prefix = 'data:image/png;base64,';
        if (!str_starts_with($dataUrl, $prefix)) {
            return;
        }

        $raw = base64_decode(substr($dataUrl, strlen($prefix)), true);
        if ($raw === false) {
            return;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'sig_');
        if ($tmp === false) {
            return;
        }

        $tmpPng = $tmp . '.png';
        file_put_contents($tmpPng, $raw);
        @unlink($tmp);

        $this->pdf->Image($tmpPng, $x, $y, $w, $h, 'PNG');
        @unlink($tmpPng);
    }

    public function output(string $outputPath): void
    {
        $this->pdf->Output('F', $outputPath);
    }
}
