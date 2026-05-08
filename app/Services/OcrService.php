<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * OcrService - Nhận dạng văn bản từ ảnh
 * Hỗ trợ Tesseract OCR (nếu cài) và Mock mode (demo)
 */
class OcrService
{
    private string $tesseractPath = 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe';

    /**
     * Thực hiện OCR trên ảnh
     */
    public function recognize(string $imagePath, string $language = 'vie+eng'): array
    {
        if ($this->isTesseractAvailable()) {
            return $this->runTesseract($imagePath, $language);
        }

        Log::info('Tesseract not found, using mock OCR');
        return $this->mockOcrResult($imagePath, $language);
    }

    public function isTesseractAvailable(): bool
    {
        if (file_exists($this->tesseractPath)) return true;
        exec('tesseract --version 2>&1', $out, $code);
        return $code === 0;
    }

    private function runTesseract(string $imagePath, string $language): array
    {
        $outputFile = tempnam(sys_get_temp_dir(), 'ocr_');
        $tesseract  = file_exists($this->tesseractPath)
            ? '"' . $this->tesseractPath . '"'
            : 'tesseract';

        $cmd = sprintf('%s "%s" "%s" -l %s --oem 3 --psm 3 2>&1',
            $tesseract, $imagePath, $outputFile, $language);

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('Tesseract failed: ' . implode("\n", $output));
        }

        $text = trim(file_get_contents($outputFile . '.txt') ?: '');
        @unlink($outputFile);
        @unlink($outputFile . '.txt');

        return [
            'text'       => $text,
            'confidence' => $this->estimateConfidence($text),
            'language'   => $language,
            'word_count' => str_word_count($text),
            'engine'     => 'tesseract',
        ];
    }

    private function mockOcrResult(string $imagePath, string $language): array
    {
        $info   = @getimagesize($imagePath);
        $w      = $info[0] ?? 800;
        $h      = $info[1] ?? 600;

        $texts = [
            'vie'     => "Đây là văn bản mẫu được AI Vision Studio nhận dạng.\nKích thước ảnh: {$w}x{$h} pixels.\nVui lòng cài Tesseract OCR để có kết quả thực tế.\nWebsite: https://github.com/UB-Mannheim/tesseract/wiki",
            'eng'     => "This is sample text recognized by AI Vision Studio.\nImage size: {$w}x{$h} pixels.\nPlease install Tesseract OCR for real results.\nVisit: https://github.com/UB-Mannheim/tesseract/wiki",
            'vie+eng' => "Văn bản mẫu / Sample text - AI Vision Studio Demo\nKích thước / Size: {$w}x{$h}px\nCài Tesseract OCR / Install Tesseract OCR for real results.",
        ];

        $text = $texts[$language] ?? $texts['eng'];

        return [
            'text'       => $text,
            'confidence' => (float) rand(78, 93),
            'language'   => $language,
            'word_count' => str_word_count($text),
            'engine'     => 'mock',
            'note'       => 'Demo mode - Install Tesseract OCR for real OCR',
        ];
    }

    private function estimateConfidence(string $text): float
    {
        if (empty($text)) return 0.0;
        $total = mb_strlen($text);
        preg_match_all('/[\p{L}\p{N}\s\.,!?;:\-\(\)]/u', $text, $m);
        return round(min((count($m[0]) / max($total, 1)) * 100, 100), 2);
    }

    public function getSupportedLanguages(): array
    {
        return ['vie' => 'Tiếng Việt', 'eng' => 'English', 'vie+eng' => 'Việt + English'];
    }
}
