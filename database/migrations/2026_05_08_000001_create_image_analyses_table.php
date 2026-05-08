<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tạo bảng lưu trữ kết quả phân tích ảnh AI
 * Bao gồm: OCR text, nhận diện cảnh quan, metadata ảnh
 */
return new class extends Migration
{
    /**
     * Chạy migration - tạo bảng image_analyses
     */
    public function up(): void
    {
        Schema::create('image_analyses', function (Blueprint $table) {
            $table->id();

            // Thông tin file ảnh gốc
            $table->string('original_filename');          // Tên file gốc khi upload
            $table->string('stored_filename');            // Tên file sau khi lưu (unique)
            $table->string('file_path');                  // Đường dẫn lưu file
            $table->unsignedInteger('file_size');         // Kích thước file (bytes)
            $table->string('mime_type', 50);              // image/jpeg, image/png

            // Kết quả OCR
            $table->longText('ocr_text')->nullable();     // Văn bản trích xuất được
            $table->string('ocr_language', 20)->nullable(); // Ngôn ngữ (eng, vie, eng+vie)
            $table->float('ocr_confidence')->nullable();  // Độ tin cậy OCR (0-100%)

            // Kết quả nhận diện cảnh quan
            $table->string('landscape_label')->nullable();       // Nhãn cảnh quan (biển, núi, rừng...)
            $table->float('landscape_confidence')->nullable();    // Độ tin cậy (0-100%)
            $table->json('landscape_descriptions')->nullable();   // Danh sách mô tả chi tiết

            // Trạng thái xử lý
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])
                ->default('pending');
            $table->text('error_message')->nullable();    // Thông báo lỗi nếu có

            // Thông tin thêm
            $table->string('ip_address', 45)->nullable(); // IP người dùng
            $table->json('metadata')->nullable();          // Metadata bổ sung

            $table->timestamps();

            // Indexes để tăng tốc truy vấn
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Rollback migration - xoá bảng
     */
    public function down(): void
    {
        Schema::dropIfExists('image_analyses');
    }
};
