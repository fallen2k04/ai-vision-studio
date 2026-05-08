<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Model: ImageAnalysis
 * Đại diện cho một bản ghi phân tích ảnh AI trong hệ thống
 *
 * @property int $id
 * @property string $original_filename
 * @property string $stored_filename
 * @property string $file_path
 * @property int $file_size
 * @property string $mime_type
 * @property string|null $ocr_text
 * @property string|null $ocr_language
 * @property float|null $ocr_confidence
 * @property string|null $landscape_label
 * @property float|null $landscape_confidence
 * @property array|null $landscape_descriptions
 * @property string $status
 * @property string|null $error_message
 * @property string|null $ip_address
 * @property array|null $metadata
 */
class ImageAnalysis extends Model
{
    use HasFactory;

    protected $table = 'image_analyses';

    /**
     * Các trường được phép mass assignment
     */
    protected $fillable = [
        'original_filename',
        'stored_filename',
        'file_path',
        'file_size',
        'mime_type',
        'ocr_text',
        'ocr_language',
        'ocr_confidence',
        'landscape_label',
        'landscape_confidence',
        'landscape_descriptions',
        'status',
        'error_message',
        'ip_address',
        'metadata',
    ];

    /**
     * Cast kiểu dữ liệu tự động
     */
    protected $casts = [
        'landscape_descriptions' => 'array',
        'metadata'               => 'array',
        'file_size'              => 'integer',
        'ocr_confidence'         => 'float',
        'landscape_confidence'   => 'float',
        'created_at'             => 'datetime',
        'updated_at'             => 'datetime',
    ];

    // ========== ACCESSORS ==========

    /**
     * Lấy URL đầy đủ của ảnh
     */
    public function getImageUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }

    /**
     * Lấy kích thước file đã format (KB, MB)
     */
    public function getFileSizeFormattedAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        return round($bytes / 1024, 2) . ' KB';
    }

    /**
     * Lấy màu badge theo trạng thái
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending'    => 'yellow',
            'processing' => 'blue',
            'completed'  => 'green',
            'failed'     => 'red',
            default      => 'gray',
        };
    }

    /**
     * Kiểm tra xem ảnh đã được xử lý thành công chưa
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Lấy preview của OCR text (100 ký tự đầu)
     */
    public function getOcrPreviewAttribute(): string
    {
        if (empty($this->ocr_text)) {
            return 'Không có văn bản';
        }
        return strlen($this->ocr_text) > 100
            ? substr($this->ocr_text, 0, 100) . '...'
            : $this->ocr_text;
    }

    // ========== SCOPES ==========

    /**
     * Lọc theo trạng thái
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Chỉ lấy bản ghi đã hoàn thành
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Sắp xếp mới nhất lên đầu
     */
    public function scopeLatestFirst($query)
    {
        return $query->orderBy('created_at', 'desc');
    }
}
