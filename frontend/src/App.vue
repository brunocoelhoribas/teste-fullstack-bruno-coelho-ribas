<script setup>
import { LayoutGrid } from 'lucide-vue-next'
import ToastNotification from './components/ToastNotification.vue'
</script>

<template>
  <div class="min-h-screen bg-[#f8fafc] flex flex-col">
    <!-- Toast Notification Container -->
    <ToastNotification />

    <!-- Navbar -->
    <header class="border-b border-slate-200 bg-white/80 backdrop-blur-md sticky top-0 z-30 shadow-xs">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="bg-blue-600 p-2 rounded-lg text-white shadow-md shadow-blue-500/20">
            <LayoutGrid class="w-5 h-5" />
          </div>
          <div class="flex flex-col">
            <span class="text-sm font-bold text-slate-800 uppercase tracking-wider leading-none">Affiliates</span>
            <span class="text-[10px] text-slate-500 font-medium">Order Management Portal</span>
          </div>
        </div>
        <div class="flex items-center gap-4">
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <router-view />
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 py-6 bg-white text-center text-xs text-slate-500">
      <div>© 2026 Order Management System. Developed by Bruno Coelho Ribas. All rights reserved.</div>
    </footer>
  </div>
</template>
