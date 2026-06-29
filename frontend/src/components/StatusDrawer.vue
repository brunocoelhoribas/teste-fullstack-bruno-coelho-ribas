<script setup>
import { ref, watch, computed } from 'vue'
import api from '../services/api'
import { 
  X, 
  Calendar, 
  User, 
  DollarSign, 
  AlertTriangle,
  History
} from 'lucide-vue-next'

const props = defineProps({
  orderId: {
    type: Number,
    default: null
  }
})

const emit = defineEmits(['close', 'status-updated'])

const order = ref(null)
const loading = ref(false)
const updating = ref(false)
const errorMessage = ref(null)

const fetchOrderDetails = async (id) => {
  if (!id) return
  loading.value = true
  errorMessage.value = null
  try {
    const response = await api.get(`/orders/${id}`)
    order.value = response.data.data
  } catch (error) {
    console.error('Error fetching order details:', error)
    errorMessage.value = 'Falha ao carregar detalhes do pedido.'
  } finally {
    loading.value = false
  }
}

watch(() => props.orderId, (newId) => {
  if (newId) {
    fetchOrderDetails(newId)
  } else {
    order.value = null
  }
})

// Calculate valid transition options
const validTransitions = computed(() => {
  if (!order.value) return []
  const status = order.value.status
  if (status === 'pending') {
    return [
      { value: 'approved', label: 'Aprovar Pedido' },
      { value: 'cancelled', label: 'Cancelar Pedido' }
    ]
  } else if (status === 'approved') {
    return [
      { value: 'refunded', label: 'Reembolsar Pedido' }
    ]
  }
  return [] // 'cancelled' or 'refunded' are final states
})

const handleStatusChange = async (event) => {
  const newStatus = event.target.value
  if (!newStatus) return

  updating.value = true
  errorMessage.value = null
  try {
    const response = await api.post(`/orders/${order.value.id}/status`, { status: newStatus })
    order.value = response.data.data
    emit('status-updated')
  } catch (error) {
    console.error('Error updating status:', error)
    // Extract validation errors or display general error message
    const errors = error.response?.data?.errors
    if (errors && typeof errors === 'object') {
      const messages = Object.values(errors).flat()
      errorMessage.value = messages.join(' ')
    } else {
      errorMessage.value = 'Falha ao atualizar o status do pedido.'
    }
  } finally {
    updating.value = false
    event.target.value = '' // Reset selector
  }
}

const formatCurrency = (val) => {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val)
}

const formatDate = (dateString) => {
  return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(dateString))
}

const getStatusColor = (status) => {
  switch (status) {
    case 'pending': return 'text-amber-400 bg-amber-950/40 border-amber-900/30'
    case 'approved': return 'text-emerald-400 bg-emerald-950/40 border-emerald-900/30'
    case 'cancelled': return 'text-rose-400 bg-rose-950/40 border-rose-900/30'
    case 'refunded': return 'text-sky-400 bg-sky-950/40 border-sky-900/30'
    default: return 'text-slate-400 bg-slate-800'
  }
}
</script>

<template>
  <div>
    <!-- Backdrop overlay -->
    <div 
      v-if="orderId" 
      @click="emit('close')" 
      class="fixed inset-0 bg-black/60 backdrop-blur-xs z-40 transition-opacity"
    ></div>

    <!-- Drawer panel -->
    <div 
      class="fixed right-0 top-0 bottom-0 w-full sm:w-md bg-slate-950 border-l border-slate-800 shadow-2xl z-50 transform transition-transform duration-300 flex flex-col"
      :class="orderId ? 'translate-x-0' : 'translate-x-full'"
    >
      <!-- Header -->
      <div class="p-5 border-b border-slate-800 flex items-center justify-between bg-slate-900/40">
        <div class="space-y-0.5">
          <h3 class="text-base font-bold text-slate-200">Detalhes do Pedido</h3>
          <span v-if="order" class="text-xs text-slate-500">ID #{{ order.id }}</span>
        </div>
        <button 
          @click="emit('close')"
          class="p-1.5 hover:bg-slate-800 rounded-lg text-slate-400 hover:text-slate-200 transition cursor-pointer"
          aria-label="Fechar painel"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="flex-1 flex flex-col justify-center items-center gap-3">
        <div class="w-8 h-8 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
        <span class="text-xs text-slate-500">Buscando informações do pedido...</span>
      </div>

      <!-- Error message banner -->
      <div v-else-if="errorMessage" class="p-4 bg-rose-950/40 border-b border-rose-900/30 text-rose-200 text-xs flex items-center gap-2">
        <AlertTriangle class="w-4 h-4 text-rose-400 shrink-0" />
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Content -->
      <div v-if="order && !loading" class="flex-1 overflow-y-auto p-5 space-y-6">
        <!-- Order Stats Info -->
        <div class="grid grid-cols-2 gap-4">
          <div class="bg-slate-900/40 border border-slate-800/80 p-3 rounded-lg flex items-center gap-3">
            <DollarSign class="w-5 h-5 text-blue-400" />
            <div class="flex flex-col">
              <span class="text-[10px] text-slate-500 font-medium">Valor Total</span>
              <span class="text-sm font-semibold text-slate-200">{{ formatCurrency(order.total_value) }}</span>
            </div>
          </div>
          <div class="bg-slate-900/40 border border-slate-800/80 p-3 rounded-lg flex items-center gap-3">
            <Calendar class="w-5 h-5 text-indigo-400" />
            <div class="flex flex-col">
              <span class="text-[10px] text-slate-500 font-medium">Data de Criação</span>
              <span class="text-xs font-semibold text-slate-300">{{ formatDate(order.created_at) }}</span>
            </div>
          </div>
        </div>

        <!-- Affiliate info -->
        <div class="bg-slate-900/20 border border-slate-800 p-4 rounded-xl space-y-3">
          <h4 class="text-xs font-semibold text-slate-400 flex items-center gap-1.5 uppercase tracking-wider">
            <User class="w-3.5 h-3.5" />
            Afiliado Responsável
          </h4>
          <div class="flex flex-col gap-1 text-sm">
            <span class="font-medium text-slate-200">{{ order.affiliate?.name }}</span>
            <span class="text-xs text-slate-500">{{ order.affiliate?.email }}</span>
            <span class="text-xs text-slate-500">ID Afiliado: #{{ order.affiliate_id }}</span>
          </div>
        </div>

        <!-- Order Items -->
        <div class="space-y-3">
          <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Produtos do Pedido</h4>
          <div class="border border-slate-850 rounded-xl divide-y divide-slate-800/80 overflow-hidden bg-slate-900/10">
            <div v-for="item in order.items" :key="item.id" class="p-3.5 flex justify-between gap-4">
              <div class="space-y-1">
                <span class="text-sm font-medium text-slate-200 block line-clamp-1 leading-snug">{{ item.product?.title || 'Produto Removido' }}</span>
                <span class="text-xs text-slate-500">{{ item.quantity }}x a {{ formatCurrency(item.price) }}</span>
              </div>
              <span class="text-sm font-semibold text-slate-300 shrink-0">{{ formatCurrency(item.quantity * item.price) }}</span>
            </div>
          </div>
        </div>

        <!-- State Machine transition controls -->
        <div class="bg-slate-900/30 border border-slate-800 p-4 rounded-xl space-y-3">
          <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Controle de Status</h4>
          
          <div class="flex items-center gap-3">
            <span class="px-3 py-1 rounded-full text-xs font-semibold border" :class="getStatusColor(order.status)">
              {{ order.status }}
            </span>

            <div v-if="validTransitions.length > 0" class="flex-1">
              <select 
                @change="handleStatusChange"
                :disabled="updating"
                class="w-full bg-slate-950 border border-slate-850 hover:border-slate-700 text-slate-300 py-1.5 px-3 rounded-lg text-xs font-semibold focus:border-blue-500 cursor-pointer disabled:opacity-50"
              >
                <option value="">Alterar status para...</option>
                <option v-for="opt in validTransitions" :key="opt.value" :value="opt.value">
                  {{ opt.label }}
                </option>
              </select>
            </div>
            <span v-else class="text-[11px] text-slate-500 font-medium">Este pedido está em um estado final e não pode ser alterado.</span>
          </div>
        </div>

        <!-- Status logs Timeline -->
        <div class="space-y-4">
          <h4 class="text-xs font-semibold text-slate-400 flex items-center gap-1.5 uppercase tracking-wider">
            <History class="w-3.5 h-3.5" />
            Histórico de Alterações
          </h4>
          
          <div v-if="order.status_logs && order.status_logs.length > 0" class="space-y-4 pl-4 border-l border-slate-850 relative">
            <div v-for="log in order.status_logs" :key="log.id" class="relative space-y-1">
              <!-- Bullet indicator -->
              <span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full border border-slate-950 bg-slate-700"></span>
              <div class="flex items-center gap-2 text-xs">
                <span class="font-medium text-slate-400">
                  {{ log.previous_status ? `${log.previous_status} ➔` : 'Criado como' }}
                </span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border uppercase" :class="getStatusColor(log.new_status)">
                  {{ log.new_status }}
                </span>
              </div>
              <div class="text-[10px] text-slate-500">
                Executado por: {{ log.user_id ? `Usuário #${log.user_id}` : 'Sistema / Sync' }} | {{ formatDate(log.created_at) }}
              </div>
            </div>
          </div>
          <div v-else class="text-xs text-slate-500 italic">Nenhum log de alteração registrado.</div>
        </div>
      </div>
    </div>
  </div>
</template>
