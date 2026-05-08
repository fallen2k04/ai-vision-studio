@extends('layouts.app')
@section('title', 'Lịch Sử')
@section('page-title', 'Lịch Sử Phân Tích')
@section('page-subtitle', 'Xem lại các ảnh đã phân tích')

@section('content')
<div x-data="historyPage()" x-init="loadData()">

    <!-- Filters -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-4 mb-6 flex flex-wrap gap-3">
        <input x-model="search" @input.debounce.400ms="loadData(1)"
               placeholder="Tìm kiếm theo tên file, văn bản..."
               class="flex-1 min-w-48 text-sm rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 px-3 py-2 text-slate-700 dark:text-slate-200">
        <select x-model="statusFilter" @change="loadData(1)"
                class="text-sm rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 px-3 py-2 text-slate-700 dark:text-slate-200">
            <option value="">Tất cả trạng thái</option>
            <option value="completed">Hoàn thành</option>
            <option value="failed">Lỗi</option>
            <option value="pending">Chờ</option>
        </select>
        <button @click="loadData(1)" class="px-4 py-2 text-sm font-medium bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            🔍 Lọc
        </button>
    </div>

    <!-- Loading -->
    <template x-if="loading">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <template x-for="i in 8" :key="i">
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                    <div class="shimmer h-40 w-full"></div>
                    <div class="p-3 space-y-2">
                        <div class="shimmer h-3 w-3/4 rounded"></div>
                        <div class="shimmer h-3 w-1/2 rounded"></div>
                    </div>
                </div>
            </template>
        </div>
    </template>

    <!-- Empty -->
    <template x-if="!loading && items.length === 0">
        <div class="flex flex-col items-center justify-center py-24 text-center">
            <div class="w-20 h-20 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-4">
                <svg class="w-10 h-10 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <p class="text-slate-500 dark:text-slate-400 font-medium">Chưa có ảnh nào được phân tích</p>
            <a href="/" class="mt-3 text-sm text-primary-500 hover:text-primary-600 font-medium">← Về trang chủ để upload</a>
        </div>
    </template>

    <!-- Grid -->
    <template x-if="!loading && items.length > 0">
        <div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <template x-for="item in items" :key="item.id">
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden card-hover group cursor-pointer"
                         @click="openDetail(item)">
                        <!-- Image -->
                        <div class="relative aspect-video bg-slate-100 dark:bg-slate-700 overflow-hidden">
                            <img :src="'/storage/' + item.file_path" :alt="item.original_filename"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                 onerror="this.parentElement.innerHTML='<div class=\'flex items-center justify-center h-full\'><svg class=\'w-8 h-8 text-slate-400\' fill=\'none\' viewBox=\'0 0 24 24\' stroke=\'currentColor\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'1.5\' d=\'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z\'/></svg></div>'">
                            <!-- Status badge -->
                            <div class="absolute top-2 right-2">
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium"
                                      :class="{
                                          'bg-green-500/90 text-white': item.status === 'completed',
                                          'bg-red-500/90 text-white': item.status === 'failed',
                                          'bg-yellow-500/90 text-white': item.status === 'pending',
                                          'bg-blue-500/90 text-white': item.status === 'processing',
                                      }"
                                      x-text="{'completed':'✓ Xong','failed':'✗ Lỗi','pending':'⏳ Chờ','processing':'⟳ Đang xử lý'}[item.status] || item.status">
                                </span>
                            </div>
                        </div>
                        <!-- Info -->
                        <div class="p-3">
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-200 truncate" x-text="item.original_filename"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-text="item.landscape_label || 'Không có cảnh quan'"></p>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-xs text-slate-400" x-text="formatDate(item.created_at)"></span>
                                <button @click.stop="deleteItem(item.id)"
                                        class="p-1 rounded text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between mt-6" x-show="meta.last_page > 1">
                <p class="text-sm text-slate-500 dark:text-slate-400"
                   x-text="'Tổng: ' + meta.total + ' ảnh · Trang ' + meta.current_page + '/' + meta.last_page"></p>
                <div class="flex gap-2">
                    <button @click="loadData(meta.current_page - 1)" :disabled="meta.current_page <= 1"
                            class="px-3 py-1.5 text-sm rounded-lg border border-slate-200 dark:border-slate-600 disabled:opacity-40 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        ← Trước
                    </button>
                    <template x-for="page in Array.from({length: meta.last_page}, (_, i) => i + 1).slice(Math.max(0, meta.current_page - 3), meta.current_page + 2)" :key="page">
                        <button @click="loadData(page)"
                                :class="page === meta.current_page ? 'bg-primary-500 text-white' : 'border border-slate-200 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700'"
                                class="px-3 py-1.5 text-sm rounded-lg transition-colors" x-text="page">
                        </button>
                    </template>
                    <button @click="loadData(meta.current_page + 1)" :disabled="meta.current_page >= meta.last_page"
                            class="px-3 py-1.5 text-sm rounded-lg border border-slate-200 dark:border-slate-600 disabled:opacity-40 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Sau →
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Detail Modal -->
    <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         @click.self="showModal = false">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
             x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <template x-if="selectedItem">
                <div>
                    <div class="relative">
                        <img :src="'/storage/' + selectedItem.file_path" :alt="selectedItem.original_filename"
                             class="w-full max-h-64 object-contain bg-slate-900 rounded-t-2xl">
                        <button @click="showModal = false" class="absolute top-3 right-3 w-8 h-8 flex items-center justify-center rounded-full bg-black/50 text-white hover:bg-black/70 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white" x-text="selectedItem.original_filename"></h3>
                                <p class="text-sm text-slate-500 mt-0.5" x-text="formatDate(selectedItem.created_at)"></p>
                            </div>
                            <div class="flex gap-2">
                                <a :href="'/export/txt/' + selectedItem.id" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">
                                    📄 TXT
                                </a>
                            </div>
                        </div>

                        <template x-if="selectedItem.landscape_label">
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-700/50">
                                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Cảnh Quan</p>
                                <div class="flex items-center justify-between">
                                    <p class="font-semibold text-slate-800 dark:text-white" x-text="selectedItem.landscape_label"></p>
                                    <span class="text-primary-500 font-bold" x-text="selectedItem.landscape_confidence + '%'"></span>
                                </div>
                                <div class="mt-2 w-full bg-slate-200 dark:bg-slate-600 rounded-full h-1.5">
                                    <div class="h-1.5 rounded-full bg-gradient-to-r from-primary-500 to-violet-500 confidence-bar" :style="'width:' + selectedItem.landscape_confidence + '%'"></div>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedItem.ocr_text">
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-700/50">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Văn Bản OCR</p>
                                    <span class="text-xs text-slate-400" x-text="selectedItem.ocr_confidence + '% · ' + selectedItem.ocr_language"></span>
                                </div>
                                <pre class="ocr-text-area text-sm text-slate-700 dark:text-slate-300 max-h-40 overflow-y-auto whitespace-pre-wrap" x-text="selectedItem.ocr_text"></pre>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function historyPage() {
    return {
        items: [],
        meta: { current_page: 1, last_page: 1, total: 0, per_page: 12 },
        loading: true,
        search: '',
        statusFilter: '',
        showModal: false,
        selectedItem: null,

        async loadData(page = 1) {
            this.loading = true;
            try {
                const params = new URLSearchParams({ page, per_page: 12 });
                if (this.search) params.append('search', this.search);
                if (this.statusFilter) params.append('status', this.statusFilter);
                const res = await apiFetch('/api/history?' + params);
                this.items = res.data;
                this.meta = res.meta;
            } catch (e) {
                showToast('Lỗi tải dữ liệu: ' + e.message, 'error');
            } finally {
                this.loading = false;
            }
        },

        openDetail(item) {
            this.selectedItem = item;
            this.showModal = true;
        },

        async deleteItem(id) {
            if (!confirm('Xoá bản ghi này?')) return;
            try {
                await apiFetch('/api/analysis/' + id, { method: 'DELETE' });
                this.items = this.items.filter(i => i.id !== id);
                this.meta.total--;
                showToast('Đã xoá!', 'success');
            } catch (e) {
                showToast('Xoá thất bại: ' + e.message, 'error');
            }
        },

        formatDate(dateStr) {
            return new Date(dateStr).toLocaleDateString('vi-VN', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
        }
    }
}
</script>
@endpush
