<script setup lang="ts">
import { useForm, useField } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import { z } from 'zod'
import type { Invoice } from '~/types/invoice'

const props = defineProps<{ invoice: Invoice }>()
const emit = defineEmits<{ (e: 'updated', invoice: Invoice): void }>()

const { updateInvoice } = useInvoices()

const isLocked = computed(() => props.invoice.status !== 'pending')

function toDateInputValue(value: string) {
  return value.slice(0, 10)
}

const schema = toTypedSchema(
    z.object({
      net_amount: z
          .number({ invalid_type_error: 'Enter a number' })
          .positive('Amount must be greater than 0'),
      vat_amount: z
          .number({ invalid_type_error: 'Enter a number' })
          .min(0, 'VAT cannot be negative'),
      due_date: z.string().min(1, 'Enter a date'),
    }).refine(
        (d) => new Date(d.due_date) >= new Date(props.invoice.issue_date),
        { message: `Due date cannot be before the issue date (${props.invoice.issue_date})`, path: ['due_date'] }
    )
)

const { handleSubmit, isSubmitting, errors, setErrors, resetForm } = useForm({
  validationSchema: schema,
  initialValues: {
    net_amount: parseFloat(props.invoice.net_amount),
    vat_amount: parseFloat(props.invoice.vat_amount),
    due_date:   toDateInputValue(props.invoice.due_date),
  },
})

const { value: netAmount }  = useField<number>('net_amount')
const { value: vatAmount }  = useField<number>('vat_amount')
const { value: dueDate }    = useField<string>('due_date')

const grossAmount = computed(() => {
  const n = Number(netAmount.value) || 0
  const v = Number(vatAmount.value) || 0
  return (n + v).toFixed(2)
})

const successMessage = ref('')
const apiError = ref('')

watch(
    () => props.invoice,
    (invoice) => {
      resetForm({
        values: {
          net_amount: parseFloat(invoice.net_amount),
          vat_amount: parseFloat(invoice.vat_amount),
          due_date: toDateInputValue(invoice.due_date),
        },
      })
    }
)

const onSubmit = handleSubmit(async (values) => {
  successMessage.value = ''
  apiError.value = ''
  try {
    const updated = await updateInvoice(props.invoice.id, {
      ...values,
      gross_amount: parseFloat(grossAmount.value),
    })
    successMessage.value = 'Invoice updated successfully.'
    emit('updated', updated)
  } catch (err: any) {
    const data = err?.data

    if (data?.errors) {
      const mapped: Record<string, string> = {}
      for (const [key, msgs] of Object.entries(data.errors)) {
        mapped[key] = Array.isArray(msgs) ? (msgs as string[])[0] : (msgs as string)
      }
      setErrors(mapped)
    } else {
      apiError.value = data?.message || 'Server error. Please try again.'
    }
  }
})
</script>

<template>
  <div>
    <!-- Locked banner -->
    <div v-if="isLocked" class="mb-4 flex items-center gap-2 p-3 bg-gray-100 border border-gray-200 rounded-lg text-sm text-gray-600">
      <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
      </svg>
      Editing is locked - invoice status: <StatusBadge :status="invoice.status" class="ml-1" />
    </div>

    <form @submit.prevent="onSubmit" class="space-y-5">
      <!-- net_amount -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Net Amount</label>
        <input
            v-model.number="netAmount"
            type="number"
            step="0.01"
            :disabled="isLocked || isSubmitting"
            class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
            :class="errors.net_amount ? 'border-red-400' : 'border-gray-300'"
        />
        <p v-if="errors.net_amount" class="mt-1 text-xs text-red-600">{{ errors.net_amount }}</p>
      </div>

      <!-- vat_amount -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">VAT</label>
        <input
            v-model.number="vatAmount"
            type="number"
            step="0.01"
            :disabled="isLocked || isSubmitting"
            class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
            :class="errors.vat_amount ? 'border-red-400' : 'border-gray-300'"
        />
        <p v-if="errors.vat_amount" class="mt-1 text-xs text-red-600">{{ errors.vat_amount }}</p>
      </div>

      <!-- gross_amount (readonly, auto-computed) -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
          Gross Amount
          <span class="ml-1 text-xs text-gray-400 font-normal">(auto)</span>
        </label>
        <input
            :value="grossAmount"
            type="text"
            readonly
            class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-gray-50 text-gray-500 cursor-not-allowed"
        />
      </div>

      <!-- due_date -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
        <input
            v-model="dueDate"
            type="date"
            :disabled="isLocked || isSubmitting"
            :min="toDateInputValue(invoice.issue_date)"
            class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
            :class="errors.due_date ? 'border-red-400' : 'border-gray-300'"
        />
        <p v-if="errors.due_date" class="mt-1 text-xs text-red-600">{{ errors.due_date }}</p>
      </div>

      <!-- API error -->
      <div v-if="apiError" class="p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
        {{ apiError }}
      </div>

      <!-- Success -->
      <div v-if="successMessage" class="p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
        {{ successMessage }}
      </div>

      <button
          type="submit"
          :disabled="isLocked || isSubmitting"
          class="w-full py-2.5 px-4 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
      >
        <svg v-if="isSubmitting" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
        </svg>
        {{ isSubmitting ? 'Saving...' : 'Save Changes' }}
      </button>
    </form>
  </div>
</template>
