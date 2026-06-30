<script setup>
import { ref } from 'vue'
import MetricsCards from '../components/MetricsCards.vue'
import OrderTable from '../components/OrderTable.vue'
import StatusDrawer from '../components/StatusDrawer.vue'

const metricsRef = ref(null)
const orderTableRef = ref(null)
const selectedOrderId = ref(null)

const handleViewDetails = (id) => {
  selectedOrderId.value = id
}

const handleCloseDetails = () => {
  selectedOrderId.value = null
}

const triggerMetricsRefresh = () => {
  if (metricsRef.value) {
    metricsRef.value.fetchMetrics()
  }
}

const handleStatusUpdated = () => {
  triggerMetricsRefresh()
  if (orderTableRef.value) {
    orderTableRef.value.fetchOrders()
  }
}
</script>

<template>
  <div class="space-y-8 animate-fadeIn">
    <!-- Top Metrics Row -->
    <MetricsCards ref="metricsRef" />

    <!-- Orders Management Section -->
    <div class="space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-lg font-semibold text-slate-800">Gestão de Pedidos</h2>
      </div>

      <OrderTable 
        ref="orderTableRef"
        @view-details="handleViewDetails" 
        @refresh-metrics="triggerMetricsRefresh"
      />
    </div>

    <!-- Slide-out Drawer Panel -->
    <StatusDrawer 
      :order-id="selectedOrderId" 
      @close="handleCloseDetails"
      @status-updated="handleStatusUpdated"
    />
  </div>
</template>
