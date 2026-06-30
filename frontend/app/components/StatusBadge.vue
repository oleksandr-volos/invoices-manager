<script setup lang="ts">
import type { InvoiceStatus } from '~/types/invoice'

const props = defineProps<{ status: InvoiceStatus }>()

const config: Record<InvoiceStatus, { label: string; classes: string }> = {
  pending:  { label: 'Pending', classes: 'bg-yellow-100 text-yellow-800 border-yellow-200' },
  approved: { label: 'Approved', classes: 'bg-green-100 text-green-800 border-green-200' },
  rejected: { label: 'Rejected', classes: 'bg-red-100 text-red-800 border-red-200' },
}
</script>

<template>
  <span
      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
      :class="config[props.status].classes"
  >
    {{ config[props.status].label }}
  </span>
</template>
