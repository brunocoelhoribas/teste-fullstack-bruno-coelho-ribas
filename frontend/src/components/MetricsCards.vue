<script setup>
useTemplateRef: null
import { ref, onMounted, onUnmounted, computed } from 'vue'
import api from '../services/api'
import { 
  TrendingUp, 
  ShoppingBag, 
  Clock, 
  CheckCircle, 
  XCircle, 
  RotateCcw,
  RefreshCw
} from 'lucide-vue-next'

const metrics = ref(null)
const loading = ref(true)
const lastLoaded = ref(null)
const cacheAge = ref(0)
const isCached = ref(false)

let refreshInterval = null
let ageInterval = null

const fetchMetrics = async () => {
  loading.value = true
  try {
    const response = await api.get('/orders/metrics')
    metrics.value = response.data.data
    isCached.value = response.data.meta?.source === 'cache'
    lastLoaded.value = new Date()
    cacheAge.value = 0
  } catch (error) {
    console.error('Error fetching metrics:', error)
  } finally {
    loading.value = false
  }
}

const updateAge = () => {
  if (lastLoaded.value) {
    cacheAge.value = Math.round((new Date() - lastLoaded.value) / 1000)
  }
}

const formattedAge = computed(() => {
  if (cacheAge.value < 10) return 'agora'
  if (cacheAge.value < 60) return `há ${cacheAge.value}s`
  const mins = Math.floor(cacheAge.value / 60)
  return `há ${mins} min`
})

onMounted(() => {
  fetchMetrics()
  // Auto refresh every 60s
  refreshInterval = setInterval(fetchMetrics, 60000)
  // Update last-loaded age indicator every 5s
  ageInterval = setInterval(updateAge, 5000)
})

onUnmounted(() => {
  clearInterval(refreshInterval)
  clearInterval(ageInterval)
})

const formatCurrency = (val) => {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val)
}
</script>

<template>
  <div class="space-y-4">
    <!-- Header with controls -->
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-slate-200">Visão Geral</h2>
      <div class="flex items-center gap-3 text-xs text-slate-400">
        <span v-if="lastLoaded" class="flex items-center gap-1.5 bg-slate-900 px-2.5 py-1 rounded-full border border-slate-800">
          <span class="w-1.5 h-1.5 rounded-full" :class="isCached ? 'bg-emerald-500' : 'bg-blue-500'"></span>
          {{ isCached ? 'Dados em Cache' : 'Banco de Dados' }} (atualizado {{ formattedAge }})
        </span>
        <button 
          @click="fetchMetrics" 
          class="flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1 rounded-lg border border-slate-700 cursor-pointer transition-all duration-200"
          aria-label="Recarregar métricas"
        >
          <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }" />
          Atualizar
        </button>
      </div>
    </div>

    <!-- Skeletons -->
    <div v-if="loading && !metrics" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="i in 4" :key="i" class="bg-slate-900/50 border border-slate-800 p-5 rounded-xl h-28 animate-pulse flex flex-col justify-between">
        <div class="w-1/3 h-4 bg-slate-800 rounded"></div>
        <div class="w-2/3 h-8 bg-slate-800 rounded"></div>
      </div>
    </div>

    <!-- Cards Content -->
    <div v-else-if="metrics" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <!-- Card 1: Receita Líquida -->
      <div class="bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 hover:border-blue-500/30 p-5 rounded-xl transition-all duration-300 shadow-lg shadow-black/10 flex items-center justify-between group">
        <div class="space-y-1.5">
          <span class="text-xs font-medium text-slate-400">Receita Líquida</span>
          <div class="text-2xl font-bold text-slate-100 group-hover:text-blue-400 transition-colors duration-200">
            {{ formatCurrency(metrics.net_revenue) }}
          </div>
          <div class="text-[10px] text-slate-500">
            Bruta: {{ formatCurrency(metrics.approved_revenue) }} | Reembolsado: {{ formatCurrency(metrics.refunded_revenue) }}
          </div>
        </div>
        <div class="bg-blue-950/50 border border-blue-900/30 p-3 rounded-lg text-blue-400">
          <TrendingUp class="w-6 h-6" />
        </div>
      </div>

      <!-- Card 2: Total de Pedidos -->
      <div class="bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 hover:border-indigo-500/30 p-5 rounded-xl transition-all duration-300 shadow-lg shadow-black/10 flex items-center justify-between group">
        <div class="space-y-1.5">
          <span class="text-xs font-medium text-slate-400">Total de Pedidos</span>
          <div class="text-2xl font-bold text-slate-100 group-hover:text-indigo-400 transition-colors duration-200">
            {{ metrics.total_orders }}
          </div>
          <div class="text-[10px] text-slate-500">
            Pendentes: {{ metrics.status_counts.pending }} | Reembolsados: {{ metrics.status_counts.refunded }}
          </div>
        </div>
        <div class="bg-indigo-950/50 border border-indigo-900/30 p-3 rounded-lg text-indigo-400">
          <ShoppingBag class="w-6 h-6" />
        </div>
      </div>

      <!-- Card 3: Aprovados -->
      <div class="bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 hover:border-emerald-500/30 p-5 rounded-xl transition-all duration-300 shadow-lg shadow-black/10 flex items-center justify-between group">
        <div class="space-y-1.5">
          <span class="text-xs font-medium text-slate-400">Pedidos Aprovados</span>
          <div class="text-2xl font-bold text-slate-100 group-hover:text-emerald-400 transition-colors duration-200">
            {{ metrics.status_counts.approved }}
          </div>
          <div class="text-[10px] text-emerald-500/80">
            Aprovados com Sucesso
          </div>
        </div>
        <div class="bg-emerald-950/50 border border-emerald-900/30 p-3 rounded-lg text-emerald-400">
          <CheckCircle class="w-6 h-6" />
        </div>
      </div>

      <!-- Card 4: Cancelados -->
      <div class="bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 hover:border-rose-500/30 p-5 rounded-xl transition-all duration-300 shadow-lg shadow-black/10 flex items-center justify-between group">
        <div class="space-y-1.5">
          <span class="text-xs font-medium text-slate-400">Pedidos Cancelados</span>
          <div class="text-2xl font-bold text-slate-100 group-hover:text-rose-400 transition-colors duration-200">
            {{ metrics.status_counts.cancelled }}
          </div>
          <div class="text-[10px] text-rose-500/80">
            Taxa de Rejeição: {{ metrics.total_orders > 0 ? ((metrics.status_counts.cancelled / metrics.total_orders) * 100).toFixed(1) : 0 }}%
          </div>
        </div>
        <div class="bg-rose-950/50 border border-rose-900/30 p-3 rounded-lg text-rose-400">
          <XCircle class="w-6 h-6" />
        </div>
      </div>
    </div>
  </div>
</template>
