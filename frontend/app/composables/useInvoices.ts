import type {Invoice, PaginatedInvoices} from '~/types/invoice'

export const useInvoices = () => {
  const config = useRuntimeConfig()
  const base = config.public.apiBase

  const fetchInvoices = async (page = 1): Promise<PaginatedInvoices> => {
    return await $fetch<PaginatedInvoices>(`${base}/api/invoices?page=${page}`)
  }

  const fetchInvoice = async (id: number | string): Promise<Invoice> => {
    return await $fetch<Invoice>(`${base}/api/invoices/${id}`)
  }

  const updateInvoice = async (id: number | string, payload: Partial<Invoice>): Promise<Invoice> => {
    return await $fetch<Invoice>(`${base}/api/invoices/${id}`, {
      method: 'PUT',
      body: payload,
    })
  }

  return { fetchInvoices, fetchInvoice, updateInvoice }
}
