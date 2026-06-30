<script setup lang="ts">
import StatusBadge from '~/components/StatusBadge.vue'
import type { PaginatedInvoices } from '~/types/invoice'

useHead({ title: 'Invoices' })

const { fetchInvoices } = useInvoices()

const page = ref(1)
const result = ref<PaginatedInvoices | null>(null)
const loading = ref(false)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    result.value = await fetchInvoices(page.value)
  } catch (err: any) {
    error.value = err?.data?.message || 'Failed to load invoices.'
  } finally {
    loading.value = false
  }
}

watch(page, load, { immediate: true })

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('en-US', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

function formatAmount(amount: string, currency: string) {
  return new Intl.NumberFormat('uk-UA', { style: 'currency', currency }).format(parseFloat(amount))
}

function openInvoice(id: number) {
  navigateTo(`/invoices/${id}`)
}
</script>

<template>
  <div>
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Invoices</h1>
        <p v-if="result" class="text-sm text-gray-500 mt-0.5">Total: {{ result.total }}</p>
      </div>
    </div>

    <!-- Loading skeleton -->
    <div v-if="loading" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
      <div class="animate-pulse">
        <div v-for="i in 8" :key="i" class="flex items-center gap-4 p-4 border-b border-gray-100 last:border-0">
          <div class="h-4 bg-gray-200 rounded w-28" />
          <div class="h-4 bg-gray-200 rounded flex-1" />
          <div class="h-4 bg-gray-200 rounded w-28" />
          <div class="h-6 bg-gray-200 rounded-full w-20" />
          <div class="h-4 bg-gray-200 rounded w-24" />
        </div>
      </div>
    </div>

    <!-- Error state -->
    <div v-else-if="error" class="flex flex-col items-center justify-center py-20 text-center">
      <svg class="w-12 h-12 text-red-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
          d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <p class="text-gray-700 font-medium mb-1"></p>
      <p class="text-gray-400 text-sm mb-4">{{ error }}</p>
      <button @click="load" class="text-sm text-blue-600 hover:underline">Try again later!</button>
    </div>

    <!-- Empty state -->
    <div v-else-if="result && result.data.length === 0" class="flex flex-col items-center justify-center py-20 text-center">
      <svg class="w-12 h-12 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
      </svg>
      <p class="text-gray-500">No Invoices.</p>
    </div>

    <!-- Table -->
    <div v-else-if="result" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No.</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Supplier</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Due Date</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="invoice in result.data"
              :key="invoice.id"
              tabindex="0"
              class="group hover:bg-blue-50 cursor-pointer transition-colors focus:outline-none focus:bg-blue-50"
              @click="openInvoice(invoice.id)"
              @keydown.enter.prevent="openInvoice(invoice.id)"
            >
              <td class="px-4 py-3 text-sm font-mono font-medium text-blue-700 group-hover:underline">
                {{ invoice.number }}
              </td>
              <td class="px-4 py-3 text-sm text-gray-800 max-w-xs truncate">{{ invoice.supplier_name }}</td>
              <td class="px-4 py-3 text-sm text-gray-900 text-right font-medium tabular-nums">
                {{ formatAmount(invoice.gross_amount, invoice.currency) }}
              </td>
              <td class="px-4 py-3 text-center">
                <StatusBadge :status="invoice.status" />
              </td>
              <td class="px-4 py-3 text-sm text-gray-500 text-right tabular-nums">
                {{ formatDate(invoice.due_date) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="result.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-100">
        <p class="text-sm text-gray-500">
          Page {{ result.current_page }} of {{ result.last_page }}
        </p>
        <div class="flex gap-2">
          <button
            :disabled="page === 1"
            @click="page--"
            class="px-3 py-1.5 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >
            Previous
          </button>
          <button
            :disabled="page === result.last_page"
            @click="page++"
            class="px-3 py-1.5 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
