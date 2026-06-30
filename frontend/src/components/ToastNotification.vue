<script setup>
import { useToast } from '../services/toast'
import { CheckCircle, XCircle, Info, X } from 'lucide-vue-next'

const { toasts, remove } = useToast()

const getIcon = (type) => {
  switch (type) {
    case 'success': return CheckCircle
    case 'error': return XCircle
    default: return Info
  }
}

const getStyles = (type) => {
  switch (type) {
    case 'success':
      return {
        bg: 'bg-emerald-50 border-emerald-250',
        text: 'text-emerald-800',
        icon: 'text-emerald-600',
        close: 'hover:bg-emerald-100 text-emerald-500 hover:text-emerald-700'
      }
    case 'error':
      return {
        bg: 'bg-rose-50 border-rose-250',
        text: 'text-rose-800',
        icon: 'text-rose-600',
        close: 'hover:bg-rose-100 text-rose-500 hover:text-rose-700'
      }
    default:
      return {
        bg: 'bg-blue-50 border-blue-250',
        text: 'text-blue-800',
        icon: 'text-blue-600',
        close: 'hover:bg-blue-100 text-blue-500 hover:text-blue-700'
      }
  }
}
</script>

<template>
  <div class="fixed top-6 right-6 z-[9999] flex flex-col gap-3 max-w-sm w-full pointer-events-none">
    <transition-group 
      name="toast" 
      tag="div" 
      class="flex flex-col gap-3"
    >
      <div 
        v-for="toast in toasts" 
        :key="toast.id" 
        class="pointer-events-auto flex items-start gap-3 p-4 rounded-xl border shadow-lg transition-all duration-300"
        :class="getStyles(toast.type).bg"
        role="alert"
      >
        <!-- Icon -->
        <component 
          :is="getIcon(toast.type)" 
          class="w-5 h-5 shrink-0 mt-0.5" 
          :class="getStyles(toast.type).icon"
        />

        <!-- Content -->
        <div class="flex-1 text-sm font-medium leading-snug" :class="getStyles(toast.type).text">
          {{ toast.message }}
        </div>

        <!-- Close Button -->
        <button 
          @click="remove(toast.id)"
          class="p-1 rounded-lg transition shrink-0 cursor-pointer"
          :class="getStyles(toast.type).close"
          aria-label="Fechar notificação"
        >
          <X class="w-4 h-4" />
        </button>
      </div>
    </transition-group>
  </div>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.toast-enter-from {
  opacity: 0;
  transform: translateY(-20px) scale(0.95);
}

.toast-leave-to {
  opacity: 0;
  transform: translateX(40px) scale(0.95);
}

.toast-move {
  transition: transform 0.3s ease;
}
</style>
