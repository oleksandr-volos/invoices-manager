<script setup lang="ts">
import StatusBadge from '~/components/StatusBadge.vue'
import InvoiceEditForm from '~/components/InvoiceEditForm.vue'
import type { Invoice } from '~/types/invoice'

const route = useRoute()
const { fetchInvoice } = useInvoices()

const invoice = ref<Invoice | null>(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    invoice.value = await fetchInvoice(route.params.id as string)
  } catch (err: any) {
    error.value = err?.data?.message || 'Invoice not found.'
  } finally {
    loading.value = false
  }
}

await load()

useHead(() => ({
  title: invoice.value ? `Invoice ${invoice.value.number}` : 'Invoice',
}))

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('en-US', { day: 'numeric', month: 'long', year: 'numeric' })
}

function formatAmount(amount: string, currency: string) {
  return new Intl.NumberFormat('uk-UA', { style: 'currency', currency }).format(parseFloat(amount))
}

function formatDateTime(d: string) {
  return new Date(d).toLocaleString('en-US', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  })
}

function onUpdated(updated: Invoice) {
  invoice.value = updated
}

const isOverdue = computed(() => {
  if (!invoice.value) return false
  return invoice.value.status === 'pending' && new Date(invoice.value.due_date) < new Date()
})
</script>

<template>
  <div>
    <!-- Back link -->
    <NuxtLink to="/invoices" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-blue-600 mb-6 transition-colors">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
      </svg>
      Back to list
    </NuxtLink>

    <!-- Loading -->
    <div v-if="loading" class="space-y-4 animate-pulse">
      <div class="h-8 bg-gray-200 rounded w-64" />
      <div class="h-4 bg-gray-200 rounded w-48" />
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
          <div v-for="i in 6" :key="i" class="h-4 bg-gray-200 rounded" />
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
          <div v-for="i in 4" :key="i" class="h-4 bg-gray-200 rounded" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="flex flex-col items-center justify-center py-20 text-center">
      <svg class="w-12 h-12 text-red-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
          d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <p class="text-gray-700 font-medium mb-1">{{ error }}</p>
      <button @click="load" class="text-sm text-blue-600 hover:underline mt-2">Try again</button>
    </div>

    <!-- Content -->
    <div v-else-if="invoice">
      <!-- Header -->
      <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
          <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-gray-900 font-mono">{{ invoice.number }}</h1>
            <StatusBadge :status="invoice.status" />
          </div>
          <p class="text-sm text-gray-500 mt-1">
            Updated: {{ formatDateTime(invoice.updated_at) }}
          </p>
        </div>
      </div>

      <!-- Overdue banner -->
      <div v-if="isOverdue" class="mb-6 flex items-center gap-2 p-3 bg-orange-50 border border-orange-200 rounded-lg text-sm text-orange-700">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        Payment due date has passed - this invoice is pending approval
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Invoice details -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Supplier info -->
          <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Supplier</h2>
            <dl class="space-y-3">
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">Name</dt>
                <dd class="text-sm font-medium text-gray-900">{{ invoice.supplier_name }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">Tax ID</dt>
                <dd class="text-sm font-mono text-gray-900">{{ invoice.supplier_tax_id }}</dd>
              </div>
            </dl>
          </div>

          <!-- Financial info -->
          <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Financial Details</h2>
            <dl class="space-y-3">
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">Net Amount</dt>
                <dd class="text-sm font-medium text-gray-900 tabular-nums">
                  {{ formatAmount(invoice.net_amount, invoice.currency) }}
                </dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">VAT</dt>
                <dd class="text-sm font-medium text-gray-900 tabular-nums">
                  {{ formatAmount(invoice.vat_amount, invoice.currency) }}
                </dd>
              </div>
              <div class="flex justify-between pt-3 border-t border-gray-100">
                <dt class="text-sm font-semibold text-gray-700">Gross Amount</dt>
                <dd class="text-base font-bold text-gray-900 tabular-nums">
                  {{ formatAmount(invoice.gross_amount, invoice.currency) }}
                </dd>
              </div>
            </dl>
          </div>

          <!-- Dates -->
          <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Dates</h2>
            <dl class="space-y-3">
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">Issue Date</dt>
                <dd class="text-sm font-medium text-gray-900">{{ formatDate(invoice.issue_date) }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">Due Date</dt>
                <dd class="text-sm font-medium" :class="isOverdue ? 'text-orange-600' : 'text-gray-900'">
                  {{ formatDate(invoice.due_date) }}
                  <span v-if="isOverdue" class="ml-1 text-xs">(overdue)</span>
                </dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-sm text-gray-500">Created</dt>
                <dd class="text-sm text-gray-500">{{ formatDateTime(invoice.created_at) }}</dd>
              </div>
            </dl>
          </div>
        </div>

        <!-- Edit form sidebar -->
        <div class="lg:col-span-1">
          <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sticky top-6">
            <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Edit</h2>
            <InvoiceEditForm :invoice="invoice" @updated="onUpdated" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
