<?php

namespace App\Http\Controllers;

use App\Models\ImageAnalysis;
use App\Services\OcrService;
use App\Services\LandscapeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * ImageController - Controller chính quản lý upload và phân tích ảnh
 *
 * Handles:
 * - Upload ảnh (validate, lưu file)
 * - Kết hợp OCR + Landscape recognition
 * - Export kết quả (TXT, PDF)
 */
class ImageController extends Controller
{
    public function __construct(
        private OcrService $ocrService,
        private LandscapeService $landscapeService
    ) {}

    /**
     * Trang chủ - Dashboard
     */
    public function index()
    {
        $recentAnalyses = ImageAnalysis::latestFirst()->take(5)->get();
        $totalAnalyses  = ImageAnalysis::count();
        $completedCount = ImageAnalysis::completed()->count();
        $todayCount     = ImageAnalysis::whereDate('created_at', today())->count();

        return view('dashboard', compact(
            'recentAnalyses',
            'totalAnalyses',
            'completedCount',
            'todayCount'
        ));
    }

    /**
     * POST /api/upload-image
     * Upload ảnh lên server và tạo bản ghi phân tích
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function upload(Request $request): JsonResponse
    {
        // === VALIDATION ===
        $request->validate([
            'image' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,gif',           // Chỉ cho phép ảnh
                'max:10240',                               // Tối đa 10MB
                'dimensions:min_width=50,min_height=50',  // Ảnh tối thiểu 50x50px
            ],
        ], [
            'image.required'   => 'Vui lòng chọn ảnh để upload.',
            'image.mimes'      => 'Chỉ hỗ trợ định dạng JPG, PNG, WebP, GIF.',
            'image.max'        => 'Kích thước ảnh không được vượt quá 10MB.',
            'image.dimensions' => 'Ảnh quá nhỏ (tối thiểu 50x50 pixels).',
        ]);

        $file = $request->file('image');

        // === SECURITY: Kiểm tra MIME type thực tế của file ===
        $realMimeType = $file->getMimeType();
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (!in_array($realMimeType, $allowedMimes)) {
            return response()->json([
                'success' => false,
                'message' => 'File không phải là ảnh hợp lệ.',
            ], 422);
        }

        // === LƯU FILE ===
        $originalName  = $file->getClientOriginalName();
        $extension     = $file->getClientOriginalExtension();
        $storedName    = Str::uuid() . '.' . $extension; // UUID để tránh trùng tên
        $storagePath   = 'uploads/' . date('Y/m');       // Thư mục theo năm/tháng

        $filePath = $file->storeAs($storagePath, $storedName, 'public');

        // === TẠO BẢN GHI DATABASE ===
        $analysis = ImageAnalysis::create([
            'original_filename' => $originalName,
            'stored_filename'   => $storedName,
            'file_path'         => $filePath,
            'file_size'         => $file->getSize(),
            'mime_type'         => $realMimeType,
            'status'            => 'pending',
            'ip_address'        => $request->ip(),
        ]);

        Log::info('Image uploaded', ['id' => $analysis->id, 'file' => $originalName]);

        return response()->json([
            'success'   => true,
            'message'   => 'Ảnh đã được upload thành công!',
            'analysis'  => [
                'id'              => $analysis->id,
                'original_name'   => $originalName,
                'file_size'       => $analysis->file_size_formatted,
                'image_url'       => asset('storage/' . $filePath),
                'status'          => $analysis->status,
            ],
        ]);
    }

    /**
     * POST /api/analyze
     * Phân tích ảnh: OCR + Landscape recognition cùng lúc
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function analyze(Request $request): JsonResponse
    {
        $request->validate([
            'analysis_id' => 'required|exists:image_analyses,id',
            'run_ocr'     => 'boolean',
            'run_landscape' => 'boolean',
            'ocr_language' => 'nullable|in:vie,eng,vie+eng',
        ]);

        $analysis = ImageAnalysis::findOrFail($request->analysis_id);

        // Đường dẫn file thực tế
        $fullPath = Storage::disk('public')->path($analysis->file_path);

        if (!file_exists($fullPath)) {
            return response()->json([
                'success' => false,
                'message' => 'File ảnh không tìm thấy trên server.',
            ], 404);
        }

        // Cập nhật trạng thái đang xử lý
        $analysis->update(['status' => 'processing']);

        $errors = [];
        $ocrResult        = null;
        $landscapeResult  = null;

        // === OCR ===
        if ($request->get('run_ocr', true)) {
            try {
                $language  = $request->get('ocr_language', 'vie+eng');
                $ocrResult = $this->ocrService->recognize($fullPath, $language);

                $analysis->update([
                    'ocr_text'       => $ocrResult['text'],
                    'ocr_language'   => $ocrResult['language'],
                    'ocr_confidence' => $ocrResult['confidence'],
                ]);
            } catch (\Exception $e) {
                Log::error('OCR failed', ['id' => $analysis->id, 'error' => $e->getMessage()]);
                $errors[] = 'OCR: ' . $e->getMessage();
            }
        }

        // === LANDSCAPE RECOGNITION ===
        if ($request->get('run_landscape', true)) {
            try {
                $landscapeResult = $this->landscapeService->analyze($fullPath);

                $analysis->update([
                    'landscape_label'       => $landscapeResult['label'],
                    'landscape_confidence'  => $landscapeResult['confidence'],
                    'landscape_descriptions' => $landscapeResult['descriptions'],
                ]);
            } catch (\Exception $e) {
                Log::error('Landscape recognition failed', ['id' => $analysis->id, 'error' => $e->getMessage()]);
                $errors[] = 'Landscape: ' . $e->getMessage();
            }
        }

        // Cập nhật trạng thái hoàn thành
        $analysis->update([
            'status' => empty($errors) ? 'completed' : 'failed',
            'error_message' => !empty($errors) ? implode('; ', $errors) : null,
        ]);

        $analysis->refresh();

        return response()->json([
            'success'   => empty($errors),
            'message'   => empty($errors) ? 'Phân tích hoàn thành!' : 'Phân tích hoàn thành với một số lỗi.',
            'analysis'  => [
                'id'                     => $analysis->id,
                'status'                 => $analysis->status,
                'ocr_text'               => $analysis->ocr_text,
                'ocr_confidence'         => $analysis->ocr_confidence,
                'ocr_language'           => $analysis->ocr_language,
                'landscape_label'        => $analysis->landscape_label,
                'landscape_confidence'   => $analysis->landscape_confidence,
                'landscape_descriptions' => $analysis->landscape_descriptions,
                'landscape_icon'         => $landscapeResult['icon'] ?? null,
                'landscape_color'        => $landscapeResult['color'] ?? null,
                'engine_ocr'             => $ocrResult['engine'] ?? null,
                'engine_landscape'       => $landscapeResult['engine'] ?? null,
            ],
            'errors'    => $errors,
        ]);
    }

    /**
     * GET /api/history
     * Lấy lịch sử phân tích có phân trang
     */
    public function history(Request $request): JsonResponse
    {
        $perPage = min($request->get('per_page', 12), 50); // Tối đa 50/trang
        $status  = $request->get('status');
        $search  = $request->get('search');

        $query = ImageAnalysis::latestFirst();

        if ($status) {
            $query->byStatus($status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('original_filename', 'like', "%{$search}%")
                  ->orWhere('ocr_text', 'like', "%{$search}%")
                  ->orWhere('landscape_label', 'like', "%{$search}%");
            });
        }

        $analyses = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $analyses->items(),
            'meta'    => [
                'current_page' => $analyses->currentPage(),
                'last_page'    => $analyses->lastPage(),
                'total'        => $analyses->total(),
                'per_page'     => $analyses->perPage(),
            ],
        ]);
    }

    /**
     * GET /api/analysis/{id}
     * Lấy chi tiết một bản ghi phân tích
     */
    public function show(int $id): JsonResponse
    {
        $analysis = ImageAnalysis::findOrFail($id);

        return response()->json([
            'success'  => true,
            'analysis' => array_merge($analysis->toArray(), [
                'image_url'         => asset('storage/' . $analysis->file_path),
                'file_size_formatted' => $analysis->file_size_formatted,
            ]),
        ]);
    }

    /**
     * DELETE /api/analysis/{id}
     * Xoá bản ghi và file ảnh
     */
    public function destroy(int $id): JsonResponse
    {
        $analysis = ImageAnalysis::findOrFail($id);

        // Xoá file khỏi storage
        if (Storage::disk('public')->exists($analysis->file_path)) {
            Storage::disk('public')->delete($analysis->file_path);
        }

        $analysis->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xoá bản ghi thành công.',
        ]);
    }

    /**
     * GET /export/{id}
     * Export kết quả ra file TXT
     */
    public function exportTxt(int $id)
    {
        $analysis = ImageAnalysis::findOrFail($id);

        $content  = "=== AI VISION STUDIO - KẾT QUẢ PHÂN TÍCH ===\n\n";
        $content .= "File: {$analysis->original_filename}\n";
        $content .= "Ngày phân tích: {$analysis->created_at->format('d/m/Y H:i:s')}\n";
        $content .= "Trạng thái: {$analysis->status}\n\n";

        if ($analysis->ocr_text) {
            $content .= "--- OCR TEXT ---\n";
            $content .= "Ngôn ngữ: {$analysis->ocr_language}\n";
            $content .= "Độ tin cậy: {$analysis->ocr_confidence}%\n";
            $content .= "Nội dung:\n{$analysis->ocr_text}\n\n";
        }

        if ($analysis->landscape_label) {
            $content .= "--- NHẬN DIỆN CẢNH QUAN ---\n";
            $content .= "Cảnh quan: {$analysis->landscape_label}\n";
            $content .= "Độ tin cậy: {$analysis->landscape_confidence}%\n";

            if (!empty($analysis->landscape_descriptions)) {
                $content .= "Chi tiết:\n";
                foreach ($analysis->landscape_descriptions as $desc) {
                    $content .= "  - {$desc['label']}: {$desc['confidence']}%\n";
                }
            }
        }

        $filename = 'analysis_' . $analysis->id . '_' . date('Ymd') . '.txt';

        return response($content, 200, [
            'Content-Type'        => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
