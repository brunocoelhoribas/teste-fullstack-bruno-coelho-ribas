<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import api from '../services/api'
import { 
  TrendingUp, 
  ShoppingBag, 
  CheckCircle, 
  XCircle, 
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

defineExpose({ fetchMetrics })
</script>

<template>
  <div class="space-y-4">
    <!-- Header with controls -->
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-slate-800">Visão Geral</h2>
      <div class="flex items-center gap-3 text-xs text-slate-500">
        <span v-if="lastLoaded" class="flex items-center gap-1.5 bg-slate-100 px-2.5 py-1 rounded-full border border-slate-200">
          <span class="w-1.5 h-1.5 rounded-full" :class="isCached ? 'bg-emerald-500' : 'bg-blue-500'"></span>
          {{ isCached ? 'Dados em Cache' : 'Banco de Dados' }} (atualizado {{ formattedAge }})
        </span>
        <button 
          @click="fetchMetrics" 
          class="flex items-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 px-3 py-1 rounded-lg border border-slate-200 cursor-pointer transition-all duration-200 shadow-xs"
          aria-label="Recarregar métricas"
        >
          <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }" />
          Atualizar
        </button>
      </div>
    </div>

    <!-- Skeletons -->
    <div v-if="loading && !metrics" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="i in 4" :key="i" class="bg-white border border-slate-200 p-5 rounded-xl h-28 animate-pulse flex flex-col justify-between shadow-xs">
        <div class="w-1/3 h-4 bg-slate-100 rounded"></div>
        <div class="w-2/3 h-8 bg-slate-100 rounded"></div>
      </div>
    </div>

    <!-- Cards Content -->
    <div v-else-if="metrics" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <!-- Card 1: Receita Líquida -->
      <div class="bg-white border border-slate-200 hover:border-blue-300 p-5 rounded-xl transition-all duration-300 shadow-sm flex flex-col justify-between gap-3.5 group hover:shadow-md">
        <div class="flex items-center justify-between w-full">
          <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Receita Líquida</span>
          <div class="bg-blue-50 border border-blue-100 p-2 rounded-lg text-blue-600 shadow-xs shrink-0">
            <TrendingUp class="w-4 h-4" />
          </div>
        </div>
        <div>
          <div class="text-2xl font-extrabold text-slate-900 group-hover:text-blue-600 transition-colors duration-200 whitespace-nowrap">
            {{ formatCurrency(metrics.net_revenue) }}
          </div>
          <div class="text-[10px] text-slate-500 mt-2 leading-normal">
            Bruto: {{ formatCurrency(metrics.approved_revenue) }} <span class="text-slate-300 mx-1">|</span> Reembolsado: {{ formatCurrency(metrics.refunded_revenue) }}
          </div>
        </div>
      </div>

      <!-- Card 2: Total de Pedidos -->
      <div class="bg-white border border-slate-200 hover:border-indigo-300 p-5 rounded-xl transition-all duration-300 shadow-sm flex flex-col justify-between gap-3.5 group hover:shadow-md">
        <div class="flex items-center justify-between w-full">
          <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total de Pedidos</span>
          <div class="bg-indigo-50 border border-indigo-100 p-2 rounded-lg text-indigo-600 shadow-xs shrink-0">
            <ShoppingBag class="w-4 h-4" />
          </div>
        </div>
        <div>
          <div class="text-2xl font-extrabold text-slate-900 group-hover:text-indigo-600 transition-colors duration-200 whitespace-nowrap">
            {{ metrics.total_orders }}
          </div>
          <div class="text-[10px] text-slate-500 mt-2 leading-normal">
            Pendentes: {{ metrics.status_counts.pending }} <span class="text-slate-300 mx-1">|</span> Reembolsados: {{ metrics.status_counts.refunded }}
          </div>
        </div>
      </div>

      <!-- Card 3: Aprovados -->
      <div class="bg-white border border-slate-200 hover:border-emerald-300 p-5 rounded-xl transition-all duration-300 shadow-sm flex flex-col justify-between gap-3.5 group hover:shadow-md">
        <div class="flex items-center justify-between w-full">
          <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Pedidos Aprovados</span>
          <div class="bg-emerald-50 border border-emerald-100 p-2 rounded-lg text-emerald-600 shadow-xs shrink-0">
            <CheckCircle class="w-4 h-4" />
          </div>
        </div>
        <div>
          <div class="text-2xl font-extrabold text-slate-900 group-hover:text-emerald-600 transition-colors duration-200 whitespace-nowrap">
            {{ metrics.status_counts.approved }}
          </div>
          <div class="text-[10px] text-emerald-600 mt-2 leading-normal">
            Aprovados com Sucesso
          </div>
        </div>
      </div>

      <!-- Card 4: Cancelados -->
      <div class="bg-white border border-slate-200 hover:border-rose-300 p-5 rounded-xl transition-all duration-300 shadow-sm flex flex-col justify-between gap-3.5 group hover:shadow-md">
        <div class="flex items-center justify-between w-full">
          <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Pedidos Cancelados</span>
          <div class="bg-rose-50 border border-rose-100 p-2 rounded-lg text-rose-600 shadow-xs shrink-0">
            <XCircle class="w-4 h-4" />
          </div>
        </div>
        <div>
          <div class="text-2xl font-extrabold text-slate-900 group-hover:text-rose-600 transition-colors duration-200 whitespace-nowrap">
            {{ metrics.status_counts.cancelled }}
          </div>
          <div class="text-[10px] text-rose-600 mt-2 leading-normal">
            Taxa de Rejeição: {{ metrics.total_orders > 0 ? ((metrics.status_counts.cancelled / metrics.total_orders) * 100).toFixed(1) : 0 }}%
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
