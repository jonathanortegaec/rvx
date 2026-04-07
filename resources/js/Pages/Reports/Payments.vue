<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  reportRows: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  routeOptions: {
    type: Array,
    default: () => [],
  },
  deliveryUsers: {
    type: Array,
    default: () => [],
  },
  totals: {
    type: Object,
    default: () => ({
      groups: 0,
      assigns: 0,
      price: 0,
      price_rule: 0,
    }),
  },
});

const form = reactive({
  route: props.filters.route ?? '',
  delivery_date_from: props.filters.delivery_date_from ?? '',
  delivery_date_to: props.filters.delivery_date_to ?? '',
  delivery_id: props.filters.delivery_id ?? '',
});

const currentFilters = () => Object.fromEntries(
  Object.entries(form).filter(([, value]) => value !== '' && value !== null),
);

const applyFilters = () => {
  router.get(route('reports.payments'), currentFilters(), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const clearFilters = () => {
  form.route = '';
  form.delivery_date_from = '';
  form.delivery_date_to = '';
  form.delivery_id = '';
  applyFilters();
};

const downloadExcel = () => {
  window.location.href = route('reports.payments.export', currentFilters());
};

const formatCurrency = (value) => `$${Number(value ?? 0).toFixed(2)}`;
</script>

<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Payments Report</h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 border-b border-gray-200 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Route</label>
                <input
                  v-model="form.route"
                  type="text"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Date From</label>
                <input
                  v-model="form.delivery_date_from"
                  type="date"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Date To</label>
                <input
                  v-model="form.delivery_date_to"
                  type="date"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery</label>
                <select
                  v-model="form.delivery_id"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                >
                  <option value="">All deliveries</option>
                  <option v-for="delivery in deliveryUsers" :key="delivery.id" :value="String(delivery.id)">
                    {{ delivery.name }}
                  </option>
                </select>
              </div>

              <div class="flex items-end gap-2">
                <button
                  type="button"
                  @click="applyFilters"
                  class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-md"
                >
                  Apply Filters
                </button>
              </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
              <button
                type="button"
                @click="clearFilters"
                class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded-md"
              >
                Reset
              </button>

              <button
                type="button"
                @click="downloadExcel"
                class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-md"
              >
                Download Excel
              </button>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div class="bg-white shadow-sm sm:rounded-lg p-4">
            <p class="text-sm text-gray-500">Grouped Rows</p>
            <p class="text-2xl font-semibold text-gray-900">{{ totals.groups ?? 0 }}</p>
          </div>
          <div class="bg-white shadow-sm sm:rounded-lg p-4">
            <p class="text-sm text-gray-500">Assigns Count</p>
            <p class="text-2xl font-semibold text-gray-900">{{ totals.assigns ?? 0 }}</p>
          </div>
          <div class="bg-white shadow-sm sm:rounded-lg p-4">
            <p class="text-sm text-gray-500">Total Price</p>
            <p class="text-2xl font-semibold text-gray-900">{{ formatCurrency(totals.price) }}</p>
          </div>
          <div class="bg-white shadow-sm sm:rounded-lg p-4">
            <p class="text-sm text-gray-500">Total Price Rule</p>
            <p class="text-2xl font-semibold text-gray-900">{{ formatCurrency(totals.price_rule) }}</p>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6">
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Route</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Internal Driver</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigns Count</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Calculated Price</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Price</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Calculated Price Rule</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Price Rule</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                  </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-if="!reportRows.length">
                    <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">
                      No payment records found for the selected filters.
                    </td>
                  </tr>
                  <tr v-for="(row, index) in reportRows" :key="`${row.date}-${row.route}-${row.status}-${index}`" class="hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ row.date || '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ row.route || '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ row.delivery.name || '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ row.assigns_count }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ formatCurrency(row.calculated_price) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ formatCurrency(row.price) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ formatCurrency(row.calculated_price_rule) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ formatCurrency(row.price_rule) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ row.status || '-' }}</td>
                  </tr>
                </tbody>
                <tfoot v-if="reportRows.length" class="bg-gray-50">
                  <tr>
                    <td colspan="5" class="px-4 py-3 text-sm font-semibold text-gray-900">Grand Total</td>
                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ formatCurrency(totals.price) }}</td>
                    <td></td>
                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ formatCurrency(totals.price_rule) }}</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
