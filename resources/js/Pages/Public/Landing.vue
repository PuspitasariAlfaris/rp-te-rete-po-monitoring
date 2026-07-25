<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const props = defineProps({
    trackedProcurement: {
        type: Object,
        default: null
    },
    trackingCode: {
        type: String,
        default: ''
    }
});

// Tab management ('create' or 'track')
const activeTab = ref(props.trackedProcurement ? 'track' : 'create');

// Form for creating a request
const requestForm = useForm({
    requester_name: '',
    department: '',
    description: ''
});

// Form for tracking a request
const trackForm = useForm({
    code: props.trackingCode || ''
});

const submitRequest = () => {
    requestForm.post('/request', {
        onSuccess: () => {
            requestForm.reset();
        }
    });
};

const submitTrack = () => {
    trackForm.get('/track', {
        preserveState: true
    });
};

// Formatting date strings nicely
const formatDate = (dateStr) => {
    if (!dateStr) return '—';
    try {
        const date = new Date(dateStr);
        return date.toLocaleDateString('id-ID', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    } catch (e) {
        return dateStr;
    }
};
</script>

<template>
    <GuestLayout>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start my-6">
            
            <!-- LEFT COLUMN: Info Panel (Glassmorphism) -->
            <div class="lg:col-span-5 bg-slate-900/60 border border-slate-700/50 backdrop-blur-md rounded-3xl p-6 md:p-8 text-white shadow-2xl flex flex-col justify-between min-h-[480px]">
                <div>
                    <span class="inline-block bg-blue-500/20 text-blue-400 border border-blue-500/30 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider mb-6">
                        Internal Ticket Portal
                    </span>
                    <h2 class="text-3xl font-extrabold text-white tracking-tight leading-tight mb-4">
                        Sistem Pengadaan Barang {{ $page.props.company.short_name }}
                    </h2>
                    <p class="text-slate-300 text-sm leading-relaxed mb-6 font-medium">
                        Selamat datang di portal layanan mandiri pengadaan barang {{ $page.props.company.full_name }}. Karyawan dapat mengajukan tiket pengadaan baru dan memantau status persetujuan secara real-time.
                    </p>
                    
                    <!-- Feature List -->
                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-600/30 flex items-center justify-center border border-blue-500/20 flex-shrink-0 text-blue-400">
                                <i class="bi bi-file-earmark-plus text-base"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-white mb-0.5">Pengajuan Instan</h4>
                                <p class="text-slate-400 text-xs">Buat tiket pengadaan baru cukup dengan 3 field input.</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-600/30 flex items-center justify-center border border-emerald-500/20 flex-shrink-0 text-emerald-400">
                                <i class="bi bi-search text-sm"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-white mb-0.5">Lacak Transparan</h4>
                                <p class="text-slate-400 text-xs">Cari menggunakan kode tiket REQ untuk melihat detail lengkap vendor & PO.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-purple-600/30 flex items-center justify-center border border-purple-500/20 flex-shrink-0 text-purple-400">
                                <i class="bi bi-shield-check text-sm"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-white mb-0.5">Aman & Terintegrasi</h4>
                                <p class="text-slate-400 text-xs">Sistem terhubung langsung ke dashboard verifikator dan buyer procurement.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer branding inside left panel -->
                <div class="pt-8 border-t border-slate-800/80 flex items-center gap-2 mt-8">
                    <div class="w-2.5 h-2.5 bg-green-500 rounded-full animate-pulse"></div>
                    <span class="text-slate-400 text-xs font-mono">Status Sistem: Aktif (Connected)</span>
                </div>
            </div>

            <!-- RIGHT COLUMN: Interactive Tabs & Forms (White Glassmorphism) -->
            <div class="lg:col-span-7 bg-white/90 border border-slate-200/80 backdrop-blur-md rounded-3xl p-6 md:p-8 shadow-2xl">
                <!-- Navigation Tabs -->
                <div class="flex border-b border-slate-200 mb-6">
                    <button
                        @click="activeTab = 'create'"
                        class="flex-1 pb-4 text-center text-sm font-bold border-b-2 transition-all duration-150 cursor-pointer flex justify-center items-center gap-2"
                        :class="activeTab === 'create'
                            ? 'border-blue-600 text-blue-600'
                            : 'border-transparent text-slate-500 hover:text-slate-800'"
                    >
                        <i class="bi bi-pencil-square text-base"></i>
                        Buat Request Baru
                    </button>
                    <button
                        @click="activeTab = 'track'"
                        class="flex-1 pb-4 text-center text-sm font-bold border-b-2 transition-all duration-150 cursor-pointer flex justify-center items-center gap-2"
                        :class="activeTab === 'track'
                            ? 'border-blue-600 text-blue-600'
                            : 'border-transparent text-slate-500 hover:text-slate-800'"
                    >
                        <i class="bi bi-clock-history text-base"></i>
                        Lacak Status Tiket
                    </button>
                </div>

                <!-- TAB 1: FORM PENGATURAN REQUEST BARU -->
                <div v-show="activeTab === 'create'">
                    <!-- Form Header -->
                    <div class="mb-6">
                        <h3 class="text-lg font-bold text-slate-900">Form Pengajuan Tiket Pengadaan</h3>
                        <p class="text-slate-500 text-xs">Silakan lengkapi formulir di bawah ini untuk memulai pengadaan barang.</p>
                    </div>

                    <!-- Global Validation Errors -->
                    <div v-if="Object.keys(requestForm.errors).length > 0" class="mb-4 bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl text-xs space-y-1 font-semibold">
                        <div v-for="(err, key) in requestForm.errors" :key="key">
                            • {{ err }}
                        </div>
                    </div>

                    <!-- Request Form -->
                    <form @submit.prevent="submitRequest" class="space-y-4 text-left">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Pengaju (Requester)</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <input
                                    type="text"
                                    v-model="requestForm.requester_name"
                                    required
                                    placeholder="Nama Lengkap Anda"
                                    class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm bg-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Departemen / Bagian</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                                    <i class="bi bi-building"></i>
                                </span>
                                <input
                                    type="text"
                                    v-model="requestForm.department"
                                    required
                                    placeholder="Contoh: IT, Umum, Teknik"
                                    class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm bg-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Deskripsi Kebutuhan Barang</label>
                            <textarea
                                v-model="requestForm.description"
                                required
                                rows="4"
                                placeholder="Jelaskan kebutuhan pengadaan barang secara lengkap (misal: Spesifikasi, Jumlah, Kegunaan)..."
                                class="w-full p-4 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm bg-white"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            :disabled="requestForm.processing"
                            class="w-full h-12 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition duration-150 flex items-center justify-center gap-2 cursor-pointer shadow-md text-sm mt-6"
                        >
                            <i class="bi bi-send-fill"></i>
                            {{ requestForm.processing ? 'Mengirim Pengajuan...' : 'Kirim Pengajuan' }}
                        </button>
                    </form>
                </div>

                <!-- TAB 2: PELACAKAN STATUS TIKET -->
                <div v-show="activeTab === 'track'">
                    <!-- Tracking Lookup Input -->
                    <div class="mb-6 border-b border-slate-100 pb-6">
                        <div class="mb-4">
                            <h3 class="text-lg font-bold text-slate-900">Pelacakan Status Pengadaan</h3>
                            <p class="text-slate-500 text-xs">Masukkan nomor tracking pengadaan Anda untuk melihat perkembangannya.</p>
                        </div>

                        <form @submit.prevent="submitTrack" class="flex gap-2 text-left">
                            <div class="relative flex-grow">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                                    <i class="bi bi-ticket-perforated-fill"></i>
                                </span>
                                <input
                                    type="text"
                                    v-model="trackForm.code"
                                    required
                                    placeholder="Contoh: REQ-20260709-0001"
                                    class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm font-mono uppercase bg-white"
                                />
                            </div>
                            <button
                                type="submit"
                                :disabled="trackForm.processing"
                                class="h-11 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold text-sm transition flex items-center gap-2 cursor-pointer shadow-md"
                            >
                                <i class="bi bi-search"></i>
                                Cari
                            </button>
                        </form>
                    </div>

                    <!-- Tracking Result View -->
                    <div v-if="trackedProcurement" class="space-y-6 text-left">
                        <!-- Result Header Card -->
                        <div class="bg-slate-50 rounded-2xl border border-slate-100 p-5">
                            <div class="flex flex-wrap justify-between items-center gap-3">
                                <div>
                                    <div class="text-[10px] font-mono text-slate-400 uppercase tracking-widest leading-none">Nomor Resi / Tiket</div>
                                    <h4 class="text-lg font-extrabold text-slate-900 font-mono mt-1 mb-0">{{ trackedProcurement.rp_number }}</h4>
                                </div>
                                
                                <div class="flex items-center gap-2">
                                    <span 
                                        class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wide border"
                                        :class="{
                                            'bg-amber-50 text-amber-700 border-amber-200': trackedProcurement.status === 'Pending',
                                            'bg-green-50 text-green-700 border-green-200': trackedProcurement.status === 'Disetujui',
                                            'bg-rose-50 text-rose-700 border-rose-200': trackedProcurement.status === 'Tidak Disetujui',
                                            'bg-blue-50 text-blue-700 border-blue-200': !['Pending', 'Disetujui', 'Tidak Disetujui'].includes(trackedProcurement.status)
                                        }"
                                    >
                                        {{ trackedProcurement.status }}
                                    </span>
                                </div>
                            </div>

                            <hr class="my-4 border-slate-200" />

                            <!-- Basic details -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs font-medium">
                                <div>
                                    <span class="text-slate-400 block mb-0.5">Nama Pengaju:</span>
                                    <span class="text-slate-800 font-bold">{{ trackedProcurement.requester_name || '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block mb-0.5">Departemen:</span>
                                    <span class="text-slate-800 font-bold">{{ trackedProcurement.department || '—' }}</span>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-slate-400 block mb-0.5">Deskripsi Kebutuhan:</span>
                                    <span class="text-slate-800 block whitespace-pre-wrap leading-relaxed font-semibold">{{ trackedProcurement.description }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Step Tracker (Visual Timeline) -->
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-4">Progres Tahapan Pengadaan</h4>
                            
                            <div class="relative pl-6 border-l-2 border-slate-100 space-y-6">
                                <!-- Step 1: Request Purchasing (RP) -->
                                <div class="relative">
                                    <!-- Indicator Dot -->
                                    <div 
                                        class="absolute -left-[31px] top-0 w-4 h-4 rounded-full border-2 flex items-center justify-center bg-white"
                                        :class="trackedProcurement.phase === 'RP' 
                                            ? 'border-blue-600 ring-4 ring-blue-100 scale-110' 
                                            : ['TE', 'RE-TE', 'PO'].includes(trackedProcurement.phase) ? 'border-emerald-500 bg-emerald-500' : 'border-slate-200'"
                                    >
                                        <i v-if="['TE', 'RE-TE', 'PO'].includes(trackedProcurement.phase)" class="bi bi-check-lg text-[9px] text-white font-extrabold"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-bold" :class="trackedProcurement.phase === 'RP' ? 'text-blue-600' : 'text-slate-800'">
                                            Fase 1: Request Purchasing (RP)
                                        </h5>
                                        <p class="text-[11px] text-slate-500 mt-1 leading-normal font-medium">
                                            Tanggal Pengajuan: {{ formatDate(trackedProcurement.date_created) }}<br/>
                                            General Director Approval: {{ formatDate(trackedProcurement.send_for_approval_general_director) }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Step 2: Technical Evaluation (TE) -->
                                <div class="relative">
                                    <!-- Indicator Dot -->
                                    <div 
                                        class="absolute -left-[31px] top-0 w-4 h-4 rounded-full border-2 flex items-center justify-center bg-white"
                                        :class="trackedProcurement.phase === 'TE' 
                                            ? 'border-blue-600 ring-4 ring-blue-100 scale-110' 
                                            : ['RE-TE', 'PO'].includes(trackedProcurement.phase) ? 'border-emerald-500 bg-emerald-500' : 'border-slate-200'"
                                    >
                                        <i v-if="['RE-TE', 'PO'].includes(trackedProcurement.phase)" class="bi bi-check-lg text-[9px] text-white font-extrabold"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-bold" :class="trackedProcurement.phase === 'TE' ? 'text-blue-600' : 'text-slate-800'">
                                            Fase 2: Technical Evaluation (TE)
                                        </h5>
                                        <p class="text-[11px] text-slate-500 mt-1 leading-normal font-medium">
                                            Evaluasi Teknis In: {{ formatDate(trackedProcurement.te_in) }}<br/>
                                            Evaluasi Teknis Out: {{ formatDate(trackedProcurement.te_out) }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Step 3: Re-Technical Evaluation (RE-TE) -->
                                <div class="relative">
                                    <!-- Indicator Dot -->
                                    <div 
                                        class="absolute -left-[31px] top-0 w-4 h-4 rounded-full border-2 flex items-center justify-center bg-white"
                                        :class="trackedProcurement.phase === 'RE-TE' 
                                            ? 'border-blue-600 ring-4 ring-blue-100 scale-110' 
                                            : ['PO'].includes(trackedProcurement.phase) ? 'border-emerald-500 bg-emerald-500' : 'border-slate-200'"
                                    >
                                        <i v-if="['PO'].includes(trackedProcurement.phase)" class="bi bi-check-lg text-[9px] text-white font-extrabold"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-bold" :class="trackedProcurement.phase === 'RE-TE' ? 'text-blue-600' : 'text-slate-800'">
                                            Fase 3: Re-Technical Evaluation (RE-TE)
                                        </h5>
                                        <p class="text-[11px] text-slate-500 mt-1 leading-normal font-medium">
                                            Re-Evaluasi Teknis: {{ formatDate(trackedProcurement.re_te) }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Step 4: Purchase Order (PO) -->
                                <div class="relative">
                                    <!-- Indicator Dot -->
                                    <div 
                                        class="absolute -left-[31px] top-0 w-4 h-4 rounded-full border-2 flex items-center justify-center bg-white"
                                        :class="trackedProcurement.phase === 'PO' 
                                            ? 'border-blue-600 ring-4 ring-blue-100 scale-110' 
                                            : 'border-slate-200'"
                                    >
                                        <i v-if="trackedProcurement.phase === 'PO'" class="bi bi-check-all text-sm text-blue-600"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-bold" :class="trackedProcurement.phase === 'PO' ? 'text-blue-600' : 'text-slate-800'">
                                            Fase 4: Purchase Order (PO)
                                        </h5>
                                        <p class="text-[11px] text-slate-500 mt-1 leading-normal font-medium">
                                            Tanggal/Nomor PO: <span class="font-bold text-slate-700">{{ trackedProcurement.po || '—' }}</span><br/>
                                            Nomor SO: <span class="font-bold text-slate-700">{{ trackedProcurement.so || '—' }}</span><br/>
                                            QC Status: <span class="font-bold text-slate-700">{{ trackedProcurement.qc || '—' }}</span><br/>
                                            Delivery Date: {{ formatDate(trackedProcurement.delivery) }}<br/>
                                            RR Date: {{ formatDate(trackedProcurement.rr) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Vendor & Procurement Handler Details Card -->
                        <div class="bg-blue-50/50 border border-blue-100 rounded-2xl p-5 text-slate-700">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                                <i class="bi bi-info-circle-fill text-blue-500"></i>
                                Informasi Tambahan Internal
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs font-medium">
                                <div>
                                    <span class="text-slate-400 block mb-0.5">Buyer Incharge:</span>
                                    <span class="text-slate-800 font-bold">{{ trackedProcurement.buyer || 'Belum Ditugaskan' }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block mb-0.5">Vendor Pemenang:</span>
                                    <span class="text-slate-800 font-bold">{{ trackedProcurement.vendor || '—' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Results View -->
                    <div v-else-if="trackingCode" class="py-12 text-center text-slate-400 font-medium">
                        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-4 text-slate-300 border">
                            <i class="bi bi-question-circle text-2xl"></i>
                        </div>
                        <h4 class="text-slate-700 font-bold text-sm">Tiket Tidak Ditemukan</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                            Kode tracking "<span class="font-mono text-slate-600 font-bold">{{ trackingCode }}</span>" tidak terdaftar. Periksa kembali penulisan kode Anda.
                        </p>
                    </div>

                    <!-- Empty / Prompt View -->
                    <div v-else class="py-12 text-center text-slate-400 font-medium">
                        <div class="w-16 h-16 rounded-full bg-slate-50 flex items-center justify-center mx-auto mb-4 text-slate-300 border border-slate-100">
                            <i class="bi bi-search text-2xl"></i>
                        </div>
                        <h4 class="text-slate-700 font-bold text-sm">Siap Lacak Tiket</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto">
                            Masukkan kode tiket pengadaan Anda di atas untuk melihat status progres secara instan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
/* Transisi Tab */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
