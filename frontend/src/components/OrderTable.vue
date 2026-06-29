<script setup>
import { ref, watch, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api'
import { 
  ArrowUpDown, 
  ChevronLeft, 
  ChevronRight, 
  Search, 
  SlidersHorizontal,
  XCircle,
  Eye,
  Trash2
} from 'lucide-vue-next'

const emit = defineEmits(['view-details', 'refresh-metrics'])

const route = useRoute()
const router = useRouter()

const orders = ref([])
const loading = ref(true)
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0
})

// Initialize local filters from URL query parameters
const searchFilters = ref({
  affiliate_id: route.query.affiliate_id || '',
  status: route.query.status || '',
  date_from: route.query.date_from || '',
  date_to: route.query.date_to || '',
  min_value: route.query.min_value || '',
  max_value: route.query.max_value || '',
  sort_by: route.query.sort_by || 'created_at',
  sort_dir: route.query.sort_dir || 'desc',
  page: Number(route.query.page) || 1
})

const selectedOrders = ref([])
const showFilters = ref(false)

// Fetch orders using filters from query params
const fetchOrders = async () => {
  loading.value = true
  selectedOrders.value = []
  try {
    const params = {}
    // Only map non-empty filters
    Object.keys(searchFilters.value).forEach(key => {
      if (searchFilters.value[key] !== '') {
        params[key] = searchFilters.value[key]
      }
    })

    const response = await api.get('/orders', { params })
    orders.value = response.data.data
    pagination.value = response.data.meta
  } catch (error) {
    console.error('Error fetching orders:', error)
  } finally {
    loading.value = false
  }
}

// Debounce helper
let debounceTimeout = null
const updateUrlAndFetch = () => {
  if (debounceTimeout) clearTimeout(debounceTimeout)
  
  debounceTimeout = setTimeout(() => {
    const query = {}
    Object.keys(searchFilters.value).forEach(key => {
      if (searchFilters.value[key] !== '') {
        query[key] = searchFilters.value[key]
      }
    })
    
    // Push query parameters to router, which triggers the watcher
    router.push({ path: route.path, query })
  }, 400) // 400ms debounce
}

// Watch filters. Trigger URL update when any user filter modifies the values
watch(
  () => [
    searchFilters.value.affiliate_id,
    searchFilters.value.status,
    searchFilters.value.date_from,
    searchFilters.value.date_to,
    searchFilters.value.min_value,
    searchFilters.value.max_value
  ],
  () => {
    searchFilters.value.page = 1 // Reset to page 1 on filter change
    updateUrlAndFetch()
  }
)

// Watch URL query parameters and sync with local states. This is the source of truth!
watch(
  () => route.query,
  (newQuery) => {
    searchFilters.value.affiliate_id = newQuery.affiliate_id || ''
    searchFilters.value.status = newQuery.status || ''
    searchFilters.value.date_from = newQuery.date_from || ''
    searchFilters.value.date_to = newQuery.date_to || ''
    searchFilters.value.min_value = newQuery.min_value || ''
    searchFilters.value.max_value = newQuery.max_value || ''
    searchFilters.value.sort_by = newQuery.sort_by || 'created_at'
    searchFilters.value.sort_dir = newQuery.sort_dir || 'desc'
    searchFilters.value.page = Number(newQuery.page) || 1

    fetchOrders()
  },
  { deep: true }
)

onMounted(() => {
  fetchOrders()
})

// Sort columns toggle
const handleSort = (column) => {
  if (searchFilters.value.sort_by === column) {
    searchFilters.value.sort_dir = searchFilters.value.sort_dir === 'asc' ? 'desc' : 'asc'
  } else {
    searchFilters.value.sort_by = column
    searchFilters.value.sort_dir = 'desc'
  }
  updateUrlAndFetch()
}

// Pagination controls
const changePage = (p) => {
  if (p < 1 || p > pagination.value.last_page) return
  searchFilters.value.page = p
  updateUrlAndFetch()
}

// Selection handling
const isAllSelected = computed(() => {
  return orders.value.length > 0 && selectedOrders.value.length === orders.value.length
})

const toggleSelectAll = () => {
  if (isAllSelected.value) {
    selectedOrders.value = []
  } else {
    selectedOrders.value = orders.value.map(o => o.id)
  }
}

const toggleSelectOrder = (id) => {
  const index = selectedOrders.value.indexOf(id)
  if (index > -1) {
    selectedOrders.value.splice(index, 1)
  } else {
    selectedOrders.value.push(id)
  }
}

// Bulk Actions
const cancelBulkSelected = async () => {
  if (!confirm(`Deseja cancelar os ${selectedOrders.value.length} pedidos selecionados?`)) return
  loading.value = true
  try {
    const promises = selectedOrders.value.map(id => 
      api.post(`/orders/${id}/status`, { status: 'cancelled' })
        .catch(err => console.error(`Error cancelling order ${id}:`, err))
    )
    await Promise.all(promises)
    alert('Operação em lote concluída com sucesso.')
    selectedOrders.value = []
    emit('refresh-metrics')
    fetchOrders()
  } catch (error) {
    console.error('Error in bulk cancel:', error)
  } finally {
    loading.value = false
  }
}

const formatCurrency = (val) => {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val)
}

const formatDate = (dateString) => {
  return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(dateString))
}

const getStatusBadgeClass = (status) => {
  switch (status) {
    case 'pending': return 'bg-amber-950/60 text-amber-400 border-amber-900/30'
    case 'approved': return 'bg-emerald-950/60 text-emerald-400 border-emerald-900/30'
    case 'cancelled': return 'bg-rose-950/60 text-rose-400 border-rose-900/30'
    case 'refunded': return 'bg-sky-950/60 text-sky-400 border-sky-900/30'
    default: return 'bg-slate-800 text-slate-400 border-slate-700'
  }
}
</script>

<template>
  <div class="space-y-4">
    <!-- Filters Header -->
    <div class="bg-slate-900/40 border border-slate-800 p-4 rounded-xl shadow-lg">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="relative w-full sm:w-72">
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" />
          <input 
            type="number" 
            v-model="searchFilters.affiliate_id"
            placeholder="Buscar por ID do afiliado..." 
            class="w-full pl-9 pr-4 py-2 bg-slate-950 border border-slate-800 rounded-lg text-sm text-slate-200 placeholder-slate-500 focus:border-blue-500/50 focus:ring-1 focus:ring-blue-500/20"
            aria-label="Filtrar por afiliado"
          />
        </div>
        
        <div class="flex items-center gap-3 w-full sm:w-auto">
          <button 
            @click="showFilters = !showFilters"
            class="flex items-center gap-2 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 px-4 py-2 rounded-lg text-sm transition cursor-pointer"
          >
            <SlidersHorizontal class="w-4 h-4" />
            Filtros Avançados
          </button>

          <button 
            v-if="selectedOrders.length > 0"
            @click="cancelBulkSelected"
            class="flex items-center gap-2 bg-rose-950/80 hover:bg-rose-900 border border-rose-900 text-rose-200 px-4 py-2 rounded-lg text-sm transition cursor-pointer"
          >
            <Trash2 class="w-4 h-4" />
            Cancelar Selecionados ({{ selectedOrders.length }})
          </button>
        </div>
      </div>

      <!-- Advanced Filters Section -->
      <div v-show="showFilters" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 mt-4 pt-4 border-t border-slate-800 animate-fadeIn">
        <!-- Status -->
        <div class="space-y-1.5">
          <label class="text-xs font-medium text-slate-400">Status</label>
          <select 
            v-model="searchFilters.status"
            class="w-full bg-slate-950 border border-slate-800 rounded-lg py-2 px-3 text-sm text-slate-300 focus:border-blue-500"
          >
            <option value="">Todos</option>
            <option value="pending">Pendente</option>
            <option value="approved">Aprovado</option>
            <option value="cancelled">Cancelado</option>
            <option value="refunded">Reembolsado</option>
          </select>
        </div>

        <!-- Date range -->
        <div class="space-y-1.5">
          <label class="text-xs font-medium text-slate-400">De (Data)</label>
          <input 
            type="date" 
            v-model="searchFilters.date_from"
            class="w-full bg-slate-950 border border-slate-800 rounded-lg py-2 px-3 text-sm text-slate-300"
          />
        </div>
        <div class="space-y-1.5">
          <label class="text-xs font-medium text-slate-400">Até (Data)</label>
          <input 
            type="date" 
            v-model="searchFilters.date_to"
            class="w-full bg-slate-950 border border-slate-800 rounded-lg py-2 px-3 text-sm text-slate-300"
          />
        </div>

        <!-- Value range -->
        <div class="space-y-1.5">
          <label class="text-xs font-medium text-slate-400">Valor Mínimo</label>
          <input 
            type="number" 
            v-model="searchFilters.min_value"
            placeholder="R$ Min"
            class="w-full bg-slate-950 border border-slate-800 rounded-lg py-2 px-3 text-sm text-slate-300"
          />
        </div>
        <div class="space-y-1.5">
          <label class="text-xs font-medium text-slate-400">Valor Máximo</label>
          <input 
            type="number" 
            v-model="searchFilters.max_value"
            placeholder="R$ Max"
            class="w-full bg-slate-950 border border-slate-800 rounded-lg py-2 px-3 text-sm text-slate-300"
          />
        </div>
      </div>
    </div>

    <!-- Table desktop -->
    <div class="hidden md:block bg-slate-900/30 border border-slate-800 rounded-xl overflow-hidden shadow-lg">
      <table class="w-full border-collapse text-left text-sm text-slate-300">
        <thead class="bg-slate-950/70 border-b border-slate-800 text-slate-400 font-medium">
          <tr>
            <th class="p-4 w-12 text-center">
              <input 
                type="checkbox" 
                :checked="isAllSelected" 
                @change="toggleSelectAll"
                class="w-4 h-4 accent-blue-500 rounded border-slate-700 bg-slate-900"
                aria-label="Selecionar todos os pedidos"
              />
            </th>
            <th @click="handleSort('id')" class="p-4 cursor-pointer hover:text-slate-200 select-none">
              <div class="flex items-center gap-1.5">
                ID <ArrowUpDown class="w-3.5 h-3.5 text-slate-500" />
              </div>
            </th>
            <th class="p-4">Afiliado</th>
            <th @click="handleSort('total_value')" class="p-4 cursor-pointer hover:text-slate-200 select-none">
              <div class="flex items-center gap-1.5">
                Valor <ArrowUpDown class="w-3.5 h-3.5 text-slate-500" />
              </div>
            </th>
            <th @click="handleSort('status')" class="p-4 cursor-pointer hover:text-slate-200 select-none">
              <div class="flex items-center gap-1.5">
                Status <ArrowUpDown class="w-3.5 h-3.5 text-slate-500" />
              </div>
            </th>
            <th @click="handleSort('created_at')" class="p-4 cursor-pointer hover:text-slate-200 select-none">
              <div class="flex items-center gap-1.5">
                Data <ArrowUpDown class="w-3.5 h-3.5 text-slate-500" />
              </div>
            </th>
            <th class="p-4 text-right">Ações</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <tr v-if="loading" v-for="i in 5" :key="i" class="animate-pulse bg-slate-900/10">
            <td colspan="7" class="p-4 h-12"></td>
          </tr>
          <tr v-else-if="orders.length === 0">
            <td colspan="7" class="p-12 text-center text-slate-500 font-medium">
              Nenhum pedido encontrado com os filtros aplicados.
            </td>
          </tr>
          <tr 
            v-else 
            v-for="order in orders" 
            :key="order.id" 
            class="hover:bg-slate-900/20 transition-all duration-150"
            :class="{ 'bg-blue-950/5 hover:bg-blue-950/10': selectedOrders.includes(order.id) }"
          >
            <td class="p-4 text-center">
              <input 
                type="checkbox" 
                :checked="selectedOrders.includes(order.id)" 
                @change="toggleSelectOrder(order.id)"
                class="w-4 h-4 accent-blue-500 rounded border-slate-700"
                :aria-label="`Selecionar pedido ${order.id}`"
              />
            </td>
            <td class="p-4 font-semibold text-slate-200">#{{ order.id }}</td>
            <td class="p-4">
              <div class="flex flex-col">
                <span class="text-slate-200 font-medium">{{ order.affiliate?.name || 'Afiliado Desconhecido' }}</span>
                <span class="text-xs text-slate-500">ID #{{ order.affiliate_id }}</span>
              </div>
            </td>
            <td class="p-4 font-medium text-slate-200">{{ formatCurrency(order.total_value) }}</td>
            <td class="p-4">
              <span class="px-2.5 py-1 rounded-full text-xs font-semibold border" :class="getStatusBadgeClass(order.status)">
                {{ order.status }}
              </span>
            </td>
            <td class="p-4 text-slate-400">{{ formatDate(order.created_at) }}</td>
            <td class="p-4 text-right">
              <button 
                @click="emit('view-details', order.id)"
                class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-lg cursor-pointer transition"
                aria-label="Visualizar detalhes"
              >
                <Eye class="w-4 h-4" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Mobile layout (Cards) -->
    <div class="md:hidden space-y-4">
      <div v-if="loading" v-for="i in 3" :key="i" class="bg-slate-900/40 border border-slate-800 p-5 rounded-xl animate-pulse h-40"></div>
      <div v-else-if="orders.length === 0" class="bg-slate-900/40 border border-slate-800 p-8 rounded-xl text-center text-slate-500 font-medium">
        Nenhum pedido encontrado.
      </div>
      <div 
        v-else 
        v-for="order in orders" 
        :key="order.id"
        class="bg-slate-900/40 border p-4 rounded-xl flex flex-col gap-3 transition"
        :class="selectedOrders.includes(order.id) ? 'border-blue-500/50 bg-blue-950/10' : 'border-slate-800'"
      >
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <input 
              type="checkbox" 
              :checked="selectedOrders.includes(order.id)" 
              @change="toggleSelectOrder(order.id)"
              class="w-4 h-4 accent-blue-500 rounded border-slate-700"
            />
            <span class="font-bold text-slate-200">#{{ order.id }}</span>
          </div>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border" :class="getStatusBadgeClass(order.status)">
            {{ order.status }}
          </span>
        </div>

        <div class="grid grid-cols-2 gap-2 text-xs">
          <div class="flex flex-col">
            <span class="text-slate-500 font-medium">Afiliado</span>
            <span class="text-slate-300">{{ order.affiliate?.name || 'Desconhecido' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-slate-500 font-medium">Valor</span>
            <span class="text-slate-300 font-semibold">{{ formatCurrency(order.total_value) }}</span>
          </div>
          <div class="flex flex-col col-span-2">
            <span class="text-slate-500 font-medium">Data de Criação</span>
            <span class="text-slate-400">{{ formatDate(order.created_at) }}</span>
          </div>
        </div>

        <div class="flex justify-end pt-2 border-t border-slate-800/60">
          <button 
            @click="emit('view-details', order.id)"
            class="flex items-center gap-1.5 text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 py-1.5 px-3 rounded-lg cursor-pointer transition"
          >
            <Eye class="w-3.5 h-3.5" />
            Detalhes
          </button>
        </div>
      </div>
    </div>

    <!-- Pagination Footer -->
    <div v-if="orders.length > 0" class="flex items-center justify-between border-t border-slate-800/40 pt-4 text-slate-400 text-xs">
      <span>Exibindo <b>{{ orders.length }}</b> de <b>{{ pagination.total }}</b> registros</span>
      <div class="flex items-center gap-1">
        <button 
          @click="changePage(pagination.current_page - 1)" 
          :disabled="pagination.current_page === 1"
          class="p-1.5 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 disabled:hover:bg-slate-800 border border-slate-700 rounded-lg cursor-pointer transition"
          aria-label="Página anterior"
        >
          <ChevronLeft class="w-4 h-4" />
        </button>
        <span class="px-3">Página <b>{{ pagination.current_page }}</b> de {{ pagination.last_page }}</span>
        <button 
          @click="changePage(pagination.current_page + 1)" 
          :disabled="pagination.current_page === pagination.last_page"
          class="p-1.5 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 disabled:hover:bg-slate-800 border border-slate-700 rounded-lg cursor-pointer transition"
          aria-label="Próxima página"
        >
          <ChevronRight class="w-4 h-4" />
        </button>
      </div>
    </div>
  </div>
</template>
