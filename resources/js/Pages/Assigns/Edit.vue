<template>
  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Assign</h2>
        <Link href="/assigns" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
          Back to Assigns
        </Link>
      </div>
    </template>

    <div class="py-12">
      <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <form @submit.prevent="submit" class="p-6 bg-white border-b border-gray-200">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Route -->
              <div>
                <label for="route" class="block text-sm font-medium text-gray-700">Route</label>
                <input
                  id="route"
                  v-model="form.route"
                  type="text"
                  required
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Customer Account Code -->
              <div>
                <label for="customer_account_code" class="block text-sm font-medium text-gray-700">Account Code</label>
                <input
                  id="customer_account_code"
                  v-model="form.customer_account_code"
                  type="text"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Plan Delivery Date -->
              <div>
                <label for="plan_delivery_date" class="block text-sm font-medium text-gray-700">Delivery Date</label>
                <input
                  id="plan_delivery_date"
                  v-model="form.plan_delivery_date"
                  type="date"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Price -->
              <div>
                <label for="price" class="block text-sm font-medium text-gray-700">Price</label>
                <input
                  id="price"
                  v-model.number="form.price"
                  type="number"
                  step="0.01"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Status -->
              <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <v-select
                  id="status"
                  v-model="form.status"
                  :options="assignStatuses"
                  :reduce="status => status.key"
                  label="value"
                  placeholder="Select Status"
                  class="mt-1"
                  :clearable="false"
                />
              </div>

              <!-- Delivery Assign Date -->
              <div>
                <label for="delivery_assign_date" class="block text-sm font-medium text-gray-700">Assign Date</label>
                <input
                  id="delivery_assign_date"
                  v-model="form.delivery_assign_date"
                  type="date"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Driver (Delivery User) -->
              <div>
                <label for="delivery_id" class="block text-sm font-medium text-gray-700">Driver</label>
                <v-select
                  id="delivery_id"
                  v-model="form.delivery_id"
                  :options="users"
                  :reduce="user => user.id"
                  label="name"
                  placeholder="Select Driver"
                  class="mt-1"
                  :clearable="true"
                />
              </div>
            </div>

            <!-- Submit Buttons -->
            <div class="mt-6 flex items-center justify-end space-x-3">
              <Link href="/assigns" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                Cancel
              </Link>
              <button
                type="submit"
                :disabled="processing"
                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
              >
                {{ processing ? 'Updating...' : 'Update Assign' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';
import { useForm, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';

const props = defineProps({
  assign: Object,
  assignStatuses: Array,
  users: Array,
});

const form = useForm({
  route: props.assign.route || '',
  customer_account_code: props.assign.customer_account_code || '',
  plan_delivery_date: props.assign.plan_delivery_date || '',
  price: props.assign.price || '',
  status: props.assign.status || '',
  delivery_assign_date: props.assign.delivery_assign_date || '',
  delivery_id: props.assign.delivery_id || '',
});

onMounted(() => {
  // Initialize Select2 for status
  if (statusSelect.value) {
    $(statusSelect.value).select2({
      placeholder: 'Select Status',
      allowClear: true,
      width: '100%'
    }).on('change', (e) => {
      form.status = e.target.value;
    });
  }

  // Initialize Select2 for driver
  if (driverSelect.value) {
    $(driverSelect.value).select2({
      placeholder: 'Select Driver',
      allowClear: true,
      width: '100%'
    }).on('change', (e) => {
      form.delivery_id = e.target.value;
    });
  }
});

const submit = () => {
  form.put(route('assigns.update', props.assign.id));
};
</script>