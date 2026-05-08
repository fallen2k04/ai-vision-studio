<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * LandscapeService - Dịch vụ nhận diện cảnh quan từ ảnh
 *
 * Hỗ trợ:
 * 1. Google Cloud Vision API (nếu có API key)
 * 2. Mock Service (demo mode)
 */
class LandscapeService
{
    /**
     * Danh sách nhãn cảnh quan với icon và màu
     */
    private array $landscapeLabels = [
        'beach'        => ['label' => 'Bãi biển', 'icon' => '🏖️', 'color' => '#06b6d4'],
        'mountain'     => ['label' => 'Núi', 'icon' => '⛰️', 'color' => '#64748b'],
        'forest'       => ['label' => 'Rừng', 'icon' => '🌲', 'color' => '#16a34a'],
        'city'         => ['label' => 'Thành phố', 'icon' => '🏙️', 'color' => '#8b5cf6'],
        'desert'       => ['label' => 'Sa mạc', 'icon' => '🏜️', 'color' => '#f59e0b'],
        'lake'         => ['label' => 'Hồ', 'icon' => '🏞️', 'color' => '#3b82f6'],
        'waterfall'    => ['label' => 'Thác nước', 'icon' => '💧', 'color' => '#06b6d4'],
        'countryside'  => ['label' => 'Nông thôn', 'icon' => '🌾', 'color' => '#84cc16'],
        'sky'          => ['label' => 'Bầu trời', 'icon' => '☁️', 'color' => '#7dd3fc'],
        'building'     => ['label' => 'Công trình', 'icon' => '🏛️', 'color' => '#94a3b8'],
        'flower'       => ['label' => 'Hoa', 'icon' => '🌸', 'color' => '#ec4899'],
        'animal'       => ['label' => 'Động vật', 'icon' => '🦁', 'color' => '#f97316'],
        'food'         => ['label' => 'Thức ăn', 'icon' => '🍜', 'color' => '#ef4444'],
        'person'       => ['label' => 'Con người', 'icon' => '👤', 'color' => '#a78bfa'],
        'vehicle'      => ['label' => 'Phương tiện', 'icon' => '🚗', 'color' => '#6b7280'],
        'text'         => ['label' => 'Văn bản', 'icon' => '📝', 'color' => '#1d4ed8'],
        'art'          => ['label' => 'Nghệ thuật', 'icon' => '🎨', 'color' => '#d946ef'],
        'unknown'      => ['label' => 'Không xác định', 'icon' => '❓', 'color' => '#9ca3af'],
    ];

    /**
     * Phân tích ảnh và nhận diện cảnh quan
     *
     * @param string $imagePath  Đường dẫn đầy đủ đến file ảnh
     * @return array{label: string, confidence: float, descriptions: array, icon: string, color: string}
     */
    public function analyze(string $imagePath): array
    {
        $apiKey = config('app.google_vision_api_key', env('GOOGLE_VISION_API_KEY'));

        if (!empty($apiKey)) {
            try {
                return $this->analyzeWithGoogleVision($imagePath, $apiKey);
            } catch (\Exception $e) {
                Log::error('Google Vision API failed', ['error' => $e->getMessage()]);
            }
        }

        // Fallback sang mock service
        Log::info('Using mock landscape recognition service');
        return $this->mockAnalysis($imagePath);
    }

    /**
     * Phân tích bằng Google Cloud Vision API
     *
     * @param string $imagePath  Đường dẫn ảnh
     * @param string $apiKey     Google API key
     * @return array             Kết quả phân tích
     */
    private function analyzeWithGoogleVision(string $imagePath, string $apiKey): array
    {
        // Encode ảnh sang base64
        $imageContent = base64_encode(file_get_contents($imagePath));

        // Gọi Google Vision API
        $response = Http::post(
            "https://vision.googleapis.com/v1/images:annotate?key={$apiKey}",
            [
                'requests' => [
                    [
                        'image' => ['content' => $imageContent],
                        'features' => [
                            ['type' => 'LABEL_DETECTION', 'maxResults' => 10],
                            ['type' => 'LANDMARK_DETECTION', 'maxResults' => 5],
                            ['type' => 'SAFE_SEARCH_DETECTION'],
                        ],
                    ],
                ],
            ]
        );

        if ($response->failed()) {
            throw new \RuntimeException('Google Vision API request failed: ' . $response->status());
        }

        $data = $response->json();
        $annotations = $data['responses'][0]['labelAnnotations'] ?? [];

        if (empty($annotations)) {
            return $this->mockAnalysis($imagePath);
        }

        // Lấy nhãn đầu tiên có confidence cao nhất
        $topLabel = $annotations[0];
        $description = strtolower($topLabel['description']);

        // Map sang nhãn cảnh quan của chúng ta
        $mappedLabel = $this->mapToLandscapeLabel($description);
        $labelInfo   = $this->landscapeLabels[$mappedLabel] ?? $this->landscapeLabels['unknown'];

        // Tạo danh sách mô tả chi tiết
        $descriptions = array_map(function ($item) {
            return [
                'label'      => $item['description'],
                'confidence' => round($item['score'] * 100, 1),
            ];
        }, array_slice($annotations, 0, 8));

        return [
            'label'        => $labelInfo['label'],
            'label_key'    => $mappedLabel,
            'confidence'   => round($topLabel['score'] * 100, 1),
            'descriptions' => $descriptions,
            'icon'         => $labelInfo['icon'],
            'color'        => $labelInfo['color'],
            'engine'       => 'google_vision',
        ];
    }

    /**
     * Map từ Google Vision label sang landscape label của hệ thống
     */
    private function mapToLandscapeLabel(string $description): string
    {
        $mappings = [
            'beach'      => 'beach', 'sea' => 'beach', 'ocean' => 'beach', 'coast' => 'beach',
            'mountain'   => 'mountain', 'hill' => 'mountain', 'peak' => 'mountain',
            'forest'     => 'forest', 'tree' => 'forest', 'jungle' => 'forest', 'wood' => 'forest',
            'city'       => 'city', 'urban' => 'city', 'downtown' => 'city', 'skyline' => 'city',
            'desert'     => 'desert', 'sand' => 'desert',
            'lake'       => 'lake', 'river' => 'lake', 'water' => 'lake',
            'waterfall'  => 'waterfall', 'cascade' => 'waterfall',
            'sky'        => 'sky', 'cloud' => 'sky', 'sunset' => 'sky', 'sunrise' => 'sky',
            'building'   => 'building', 'architecture' => 'building', 'temple' => 'building',
            'flower'     => 'flower', 'plant' => 'flower', 'garden' => 'flower',
            'animal'     => 'animal', 'dog' => 'animal', 'cat' => 'animal', 'bird' => 'animal',
            'food'       => 'food', 'meal' => 'food', 'dish' => 'food',
            'person'     => 'person', 'people' => 'person', 'face' => 'person',
            'vehicle'    => 'vehicle', 'car' => 'vehicle', 'truck' => 'vehicle',
            'text'       => 'text', 'sign' => 'text', 'document' => 'text',
        ];

        foreach ($mappings as $keyword => $mapped) {
            if (str_contains($description, $keyword)) {
                return $mapped;
            }
        }
        return 'unknown';
    }

    /**
     * Mock phân tích - dùng khi không có API key
     * Sử dụng metadata ảnh để tạo kết quả ngẫu nhiên thực tế
     */
    private function mockAnalysis(string $imagePath): array
    {
        // Danh sách cảnh quan demo
        $scenarios = [
            ['key' => 'beach',       'confidence' => rand(82, 96)],
            ['key' => 'mountain',    'confidence' => rand(78, 94)],
            ['key' => 'forest',      'confidence' => rand(80, 95)],
            ['key' => 'city',        'confidence' => rand(85, 98)],
            ['key' => 'countryside', 'confidence' => rand(75, 90)],
            ['key' => 'sky',         'confidence' => rand(70, 92)],
            ['key' => 'building',    'confidence' => rand(76, 93)],
        ];

        // Chọn ngẫu nhiên dựa trên hash của tên file
        $hash     = crc32(basename($imagePath));
        $selected = $scenarios[abs($hash) % count($scenarios)];
        $labelKey = $selected['key'];
        $labelInfo = $this->landscapeLabels[$labelKey];

        // Tạo danh sách mô tả phụ
        $subLabels = $this->getRelatedLabels($labelKey);

        return [
            'label'        => $labelInfo['label'],
            'label_key'    => $labelKey,
            'confidence'   => (float) $selected['confidence'],
            'descriptions' => $subLabels,
            'icon'         => $labelInfo['icon'],
            'color'        => $labelInfo['color'],
            'engine'       => 'mock',
            'note'         => 'Demo mode: Provide GOOGLE_VISION_API_KEY for real analysis',
        ];
    }

    /**
     * Lấy các nhãn liên quan cho một cảnh quan
     */
    private function getRelatedLabels(string $labelKey): array
    {
        $relatedMap = [
            'beach'       => [['label' => 'Ocean', 'confidence' => rand(75, 95)], ['label' => 'Sand', 'confidence' => rand(65, 85)], ['label' => 'Wave', 'confidence' => rand(60, 80)]],
            'mountain'    => [['label' => 'Rock', 'confidence' => rand(75, 95)], ['label' => 'Snow', 'confidence' => rand(55, 75)], ['label' => 'Peak', 'confidence' => rand(60, 80)]],
            'forest'      => [['label' => 'Tree', 'confidence' => rand(80, 98)], ['label' => 'Green', 'confidence' => rand(70, 90)], ['label' => 'Nature', 'confidence' => rand(65, 85)]],
            'city'        => [['label' => 'Building', 'confidence' => rand(80, 96)], ['label' => 'Street', 'confidence' => rand(65, 85)], ['label' => 'Urban', 'confidence' => rand(70, 90)]],
            'countryside' => [['label' => 'Field', 'confidence' => rand(75, 92)], ['label' => 'Farm', 'confidence' => rand(60, 80)], ['label' => 'Rural', 'confidence' => rand(55, 75)]],
            'sky'         => [['label' => 'Cloud', 'confidence' => rand(80, 98)], ['label' => 'Blue', 'confidence' => rand(70, 90)], ['label' => 'Atmosphere', 'confidence' => rand(60, 80)]],
            'building'    => [['label' => 'Architecture', 'confidence' => rand(78, 94)], ['label' => 'Structure', 'confidence' => rand(65, 85)], ['label' => 'Construction', 'confidence' => rand(60, 80)]],
        ];

        return $relatedMap[$labelKey] ?? [['label' => 'Unknown', 'confidence' => rand(50, 70)]];
    }

    /**
     * Lấy thông tin nhãn theo key
     */
    public function getLabelInfo(string $labelKey): array
    {
        return $this->landscapeLabels[$labelKey] ?? $this->landscapeLabels['unknown'];
    }

    /**
     * Lấy tất cả nhãn cảnh quan hỗ trợ
     */
    public function getAllLabels(): array
    {
        return $this->landscapeLabels;
    }
}
