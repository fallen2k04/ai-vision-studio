@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'AI Vision Studio')
@section('page-subtitle', 'Upload ảnh để OCR và nhận diện cảnh quan')

@section('content')
<div x-data="dashboard()" class="space-y-6">

    <!-- Stats Row -->
    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wide">Tổng ảnh</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white mt-1">{{ $totalAnalyses }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wide">Hoàn thành</p>
            <p class="text-3xl font-bold text-green-500 mt-1">{{ $completedCount }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wide">Hôm nay</p>
            <p class="text-3xl font-bold text-primary-500 mt-1">{{ $todayCount }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- Upload Panel -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Upload Ảnh
            </h3>

            <!-- Drop Zone -->
            <div id="dropZone"
                 @dragover.prevent="isDragging = true"
                 @dragleave.prevent="isDragging = false"
                 @drop.prevent="handleDrop($event)"
                 :class="isDragging ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-slate-300 dark:border-slate-600'"
                 class="relative border-2 border-dashed rounded-xl p-8 text-center cursor-pointer transition-all">
                <input type="file" id="fileInput" @change="handleFileSelect($event)" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                <template x-if="!previewUrl">
                    <div>
                        <svg class="w-12 h-12 text-slate-300 dark:text-slate-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <p class="text-sm font-medium text-slate-600 dark:text-slate-300">Kéo thả ảnh vào đây</p>
                        <p class="text-xs text-slate-400 mt-1">JPG, PNG, WebP · Tối đa 10MB</p>
                    </div>
                </template>
                <template x-if="previewUrl">
                    <img :src="previewUrl" class="max-h-48 mx-auto rounded-lg object-contain">
                </template>
            </div>

            <!-- File info -->
            <template x-if="selectedFile">
                <div class="mt-3 flex items-center justify-between text-sm text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-700/50 rounded-lg px-3 py-2">
                    <span x-text="selectedFile.name" class="truncate max-w-xs"></span>
                    <span x-text="formatBytes(selectedFile.size)"></span>
                </div>
            </template>

            <!-- Options -->
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1 block">Ngôn ngữ OCR</label>
                    <select x-model="ocrLanguage" class="w-full text-sm rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2 text-slate-700 dark:text-slate-200">
                        <option value="vie+eng">Việt + English</option>
                        <option value="vie">Tiếng Việt</option>
                        <option value="eng">English</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400 cursor-pointer">
                        <input type="checkbox" x-model="runOcr" class="rounded text-primary-500"> OCR văn bản
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400 cursor-pointer">
                        <input type="checkbox" x-model="runLandscape" class="rounded text-primary-500"> Nhận diện cảnh quan
                    </label>
                </div>
            </div>

            <!-- Analyze Button -->
            <button @click="analyzeImage()"
                    :disabled="!selectedFile || isLoading"
                    class="mt-4 w-full py-3 px-6 rounded-xl text-sm font-semibold text-white
                           bg-gradient-to-r from-primary-500 to-violet-600
                           hover:from-primary-600 hover:to-violet-700
                           disabled:opacity-50 disabled:cursor-not-allowed
                           shadow-lg shadow-primary-500/30 transition-all active:scale-95">
                <span x-show="!isLoading" class="flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Phân Tích Ảnh
                </span>
                <span x-show="isLoading" class="flex items-center justify-center gap-3">
                    <span class="ai-dot w-2 h-2 bg-white rounded-full inline-block"></span>
                    <span class="ai-dot w-2 h-2 bg-white rounded-full inline-block"></span>
                    <span class="ai-dot w-2 h-2 bg-white rounded-full inline-block"></span>
                    <span x-text="loadingStep"></span>
                </span>
            </button>

            <!-- Error message -->
            <template x-if="errorMsg">
                <div class="mt-3 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 rounded-lg text-sm text-red-600 dark:text-red-400" x-text="errorMsg"></div>
            </template>
        </div>

        <!-- Results Panel -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                Kết Quả Phân Tích
            </h3>

            <!-- No result yet -->
            <template x-if="!result">
                <div class="flex flex-col items-center justify-center h-64 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-700 flex items-center justify-center mb-3">
                        <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .946.464 1.83 1.5 2.121"/></svg>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400 text-sm">Upload và phân tích ảnh để xem kết quả</p>
                </div>
            </template>

            <!-- Results -->
            <template x-if="result">
                <div class="space-y-4 animate-fade-in">

                    <!-- Landscape Result -->
                    <template x-if="result.landscape_label">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                            <div class="px-4 py-3 bg-slate-50 dark:bg-slate-700/50 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-2xl" x-text="result.landscape_icon || '🏞️'"></span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white" x-text="result.landscape_label"></p>
                                        <p class="text-xs text-slate-500">Nhận diện cảnh quan</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-bold text-primary-500" x-text="result.landscape_confidence + '%'"></p>
                                    <p class="text-xs text-slate-400">confidence</p>
                                </div>
                            </div>
                            <!-- Confidence bar -->
                            <div class="px-4 py-2">
                                <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2">
                                    <div class="confidence-bar h-2 rounded-full bg-gradient-to-r from-primary-500 to-violet-500"
                                         :style="'width:' + result.landscape_confidence + '%'"></div>
                                </div>
                            </div>
                            <!-- Sub labels -->
                            <div class="px-4 pb-3 flex flex-wrap gap-1.5" x-show="result.landscape_descriptions">
                                <template x-for="desc in (result.landscape_descriptions || []).slice(0,4)" :key="desc.label">
                                    <span class="text-xs px-2 py-1 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300"
                                          x-text="desc.label + ' ' + desc.confidence + '%'"></span>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- OCR Result -->
                    <template x-if="result.ocr_text">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700">
                            <div class="px-4 py-3 bg-slate-50 dark:bg-slate-700/50 flex items-center justify-between border-b border-slate-200 dark:border-slate-700">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Văn bản OCR</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-400" x-text="result.ocr_confidence + '% · ' + result.ocr_language"></span>
                                    <button @click="copyText(result.ocr_text)" class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors" title="Sao chép">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    </button>
                                </div>
                            </div>
                            <pre class="ocr-text-area p-4 text-sm text-slate-700 dark:text-slate-300 max-h-48 overflow-y-auto" x-text="result.ocr_text"></pre>
                        </div>
                    </template>

                    <!-- Export Buttons -->
                    <div class="flex gap-2 pt-2" x-show="currentAnalysisId">
                        <a :href="'/export/txt/' + currentAnalysisId"
                           class="flex-1 py-2 px-3 text-xs font-medium text-center rounded-lg border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                            📄 Export TXT
                        </a>
                        <button @click="exportPdf()"
                                class="flex-1 py-2 px-3 text-xs font-medium rounded-lg border border-primary-200 dark:border-primary-700/50 text-primary-600 dark:text-primary-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            📑 Export PDF
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Recent History -->
    @if($recentAnalyses->count() > 0)
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white">Phân tích gần đây</h3>
            <a href="{{ route('history') }}" class="text-xs text-primary-500 hover:text-primary-600 font-medium">Xem tất cả →</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            @foreach($recentAnalyses as $item)
            <div class="group rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-primary-300 dark:hover:border-primary-600 transition-all cursor-pointer card-hover"
                 onclick="loadHistory({{ $item->id }})">
                <div class="aspect-video bg-slate-100 dark:bg-slate-700 relative overflow-hidden">
                    <img src="{{ asset('storage/'.$item->file_path) }}" alt="" class="w-full h-full object-cover" onerror="this.style.display='none'">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-2">
                        <span class="text-white text-xs">Xem chi tiết</span>
                    </div>
                </div>
                <div class="p-2">
                    <p class="text-xs font-medium text-slate-700 dark:text-slate-300 truncate">{{ $item->original_filename }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $item->landscape_label ?? 'Chưa phân tích' }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function dashboard() {
    return {
        selectedFile: null,
        previewUrl: null,
        isDragging: false,
        isLoading: false,
        loadingStep: 'Đang xử lý...',
        ocrLanguage: 'vie+eng',
        runOcr: true,
        runLandscape: true,
        result: null,
        errorMsg: null,
        currentAnalysisId: null,

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) this.setFile(file);
        },

        handleDrop(event) {
            this.isDragging = false;
            const file = event.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) this.setFile(file);
            else showToast('Chỉ hỗ trợ file ảnh!', 'error');
        },

        setFile(file) {
            if (file.size > 10 * 1024 * 1024) {
                showToast('File quá lớn! Tối đa 10MB', 'error');
                return;
            }
            this.selectedFile = file;
            this.previewUrl = URL.createObjectURL(file);
            this.result = null;
            this.errorMsg = null;
            this.currentAnalysisId = null;
        },

        async analyzeImage() {
            if (!this.selectedFile) return;
            this.isLoading = true;
            this.errorMsg = null;
            this.result = null;

            try {
                // Step 1: Upload
                this.loadingStep = 'Đang upload ảnh...';
                const formData = new FormData();
                formData.append('image', this.selectedFile);

                const uploadRes = await apiFetch('/api/upload-image', { method: 'POST', body: formData });
                if (!uploadRes.success) throw new Error(uploadRes.message);

                this.currentAnalysisId = uploadRes.analysis.id;
                showToast('Upload thành công!', 'success');

                // Step 2: Analyze
                this.loadingStep = 'AI đang phân tích...';
                const analyzeRes = await apiFetch('/api/analyze', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        analysis_id: this.currentAnalysisId,
                        run_ocr: this.runOcr,
                        run_landscape: this.runLandscape,
                        ocr_language: this.ocrLanguage,
                    })
                });

                this.result = analyzeRes.analysis;
                showToast('Phân tích hoàn thành!', 'success');

            } catch (err) {
                this.errorMsg = err.message;
                showToast(err.message, 'error');
            } finally {
                this.isLoading = false;
            }
        },

        copyText(text) {
            navigator.clipboard.writeText(text).then(() => showToast('Đã sao chép!', 'success'));
        },

        exportPdf() {
            if (!this.result || !this.currentAnalysisId) return;
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            doc.setFont('helvetica');
            doc.setFontSize(16);
            doc.text('AI Vision Studio - Ket qua phan tich', 20, 20);
            doc.setFontSize(11);
            doc.text('ID: ' + this.currentAnalysisId, 20, 35);
            if (this.result.landscape_label) {
                doc.text('Canh quan: ' + this.result.landscape_label + ' (' + this.result.landscape_confidence + '%)', 20, 50);
            }
            if (this.result.ocr_text) {
                doc.text('Van ban OCR:', 20, 65);
                const lines = doc.splitTextToSize(this.result.ocr_text, 170);
                doc.text(lines.slice(0, 30), 20, 75);
            }
            doc.save('analysis_' + this.currentAnalysisId + '.pdf');
        },

        formatBytes(bytes) {
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
            return (bytes / 1024).toFixed(0) + ' KB';
        }
    }
}

function loadHistory(id) {
    window.location.href = '/history?id=' + id;
}
</script>
@endpush
