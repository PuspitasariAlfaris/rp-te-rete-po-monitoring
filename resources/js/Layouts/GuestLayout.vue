<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const page = usePage();

// Toast / Flash Logic
const showToast = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            toastMessage.value = flash.success;
            toastType.value = 'success';
            showToast.value = true;
            setTimeout(() => {
                showToast.value = false;
            }, 5000);
        } else if (flash?.error) {
            toastMessage.value = flash.error;
            toastType.value = 'error';
            showToast.value = true;
            setTimeout(() => {
                showToast.value = false;
            }, 5000);
        }
    },
    { deep: true, immediate: true }
);
</script>

<template>
    <div 
        class="min-h-screen text-slate-800 font-sans antialiased flex flex-col relative layout-container"
        style="background-image: url('/images/image_d04ce0.jpg');"
    >
        <!-- Header / Navbar -->
        <header class="w-full bg-slate-900/90 backdrop-blur-md border-b border-slate-700/50 py-4 px-6 md:px-12 flex justify-between items-center shadow-lg z-30">
            <div class="flex items-center gap-3">
                <img 
                    src="/images/kmi-logo.png" 
                    alt="KMI Logo" 
                    class="h-10 w-auto object-contain"
                />
                <div class="hidden sm:block text-left">
                    <div class="text-[10px] font-mono text-slate-400 tracking-wider uppercase leading-none">{{ $page.props.company.full_name }}</div>
                    <div class="text-sm font-bold text-white tracking-wide mt-0.5">Procurement Monitor</div>
                </div>
            </div>
            
            <a 
                href="/login" 
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-2 decoration-none shadow-md"
            >
                <i class="bi bi-box-arrow-in-right"></i>
                Login Admin
            </a>
        </header>

        <!-- Main Content Area -->
        <main class="flex-grow flex items-center justify-center p-4 md:p-8 z-20 relative">
            <div class="w-full max-w-[1200px] my-auto">
                <slot />
            </div>
        </main>

        <!-- Footer -->
        <footer class="w-full bg-slate-900/80 backdrop-blur-sm border-t border-slate-800/80 py-4 text-center z-20">
            <p class="text-[11px] font-mono text-slate-400 mb-0">
                &copy; 2026 {{ $page.props.company.full_name }} - Departemen Pengadaan. Seluruh hak cipta dilindungi.
            </p>
        </footer>

        <!-- GLOBAL TOAST NOTIFICATION -->
        <Transition name="toast-slide">
            <div
                v-if="showToast"
                class="fixed bottom-6 right-6 z-50 w-[340px] bg-white border border-slate-200 p-4 rounded-xl shadow-2xl flex items-start gap-3"
            >
                <div
                    class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                    :class="toastType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                >
                    <i v-if="toastType === 'success'" class="bi bi-check-lg text-lg font-bold"></i>
                    <i v-else class="bi bi-x-lg text-base font-bold"></i>
                </div>

                <div class="flex-grow">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                        {{ toastType === 'success' ? 'Berhasil' : 'Gagal' }}
                    </h4>
                    <p class="text-xs font-mono text-slate-500 mt-1 leading-relaxed">
                        {{ toastMessage }}
                    </p>
                </div>

                <button
                    @click="showToast = false"
                    class="text-slate-400 hover:text-slate-600 transition duration-150 flex-shrink-0"
                >
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.layout-container {
    background-size: cover;
    background-position: center center;
    background-repeat: no-repeat;
    background-attachment: fixed;
}

/* TOAST TRANSITION */
.toast-slide-enter-active,
.toast-slide-leave-active {
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.toast-slide-enter-from {
    transform: translateY(15px);
    opacity: 0;
}
.toast-slide-leave-to {
    opacity: 0;
}
</style>
