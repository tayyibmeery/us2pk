import { defineStore } from 'pinia'
import api from '@/services/api'

export interface Owner {
  id: number
  name: string
  email: string | null
  phone: string | null
  share_percentage: number
  is_active: boolean
  total_capital?: number
  total_drawings?: number
  balance?: number
}

export interface OwnerTransaction {
  id: number
  owner_id: number
  type: 'capital_in' | 'drawing' | 'profit_distribution'
  amount: number
  date: string
  reference_no: string | null
  notes: string | null
}

export const useOwnerStore = defineStore('owner', {
  state: () => ({
    items: [] as Owner[],
    totalSharePercentage: 0,
    loading: false,
    error: null as string | null,
  }),
  actions: {
    async fetchItems() {
      this.loading = true
      try {
        const res = await api.get('/admin/owners')
        this.items = res.data.data
        this.totalSharePercentage = res.data.total_share_percentage
      } catch (err: any) {
        this.error = err.response?.data?.message || 'Failed to fetch owners'
        throw err
      } finally {
        this.loading = false
      }
    },
    async create(data: Partial<Owner>) {
      const res = await api.post('/admin/owners', data)
      await this.fetchItems()
      return res.data
    },
    async update(id: number, data: Partial<Owner>) {
      const res = await api.put(`/admin/owners/${id}`, data)
      await this.fetchItems()
      return res.data
    },
    async delete(id: number) {
      await api.delete(`/admin/owners/${id}`)
      await this.fetchItems()
    },
    // Transactions
    async fetchTransactions(ownerId: number) {
      const res = await api.get(`/admin/owners/${ownerId}/transactions`)
      return res.data as OwnerTransaction[]
    },
    async addTransaction(ownerId: number, data: Partial<OwnerTransaction>) {
      const res = await api.post(`/admin/owners/${ownerId}/transactions`, data)
      await this.fetchItems() // refresh balances
      return res.data
    }
  }
})