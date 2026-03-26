<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Create New Assign</h2>
    </template>

    <div class="py-12">
      <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <form @submit.prevent="submit">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Route -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Route *</label>
                  <input v-model="form.route" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" required />
                </div>

                <!-- Sequence -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Sequence</label>
                  <input v-model="form.sequence" type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Customer Account Code -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Customer Account Code</label>
                  <input v-model="form.customer_account_code" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Customer Account ID -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Customer Account ID</label>
                  <input v-model="form.customer_account_id" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Tracking No -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Tracking No</label>
                  <input v-model="form.tracking_no" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Status -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                  <input v-model="form.status" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Plan Delivery Date -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Plan Delivery Date</label>
                  <input v-model="form.plan_delivery_date" type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Delivery Assign Date -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Assign Date</label>
                  <input v-model="form.delivery_assign_date" type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Driver Name -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Driver Name</label>
                  <input v-model="form.driver_name" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Price -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Price</label>
                  <input v-model="form.price" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Weight -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Weight</label>
                  <input v-model="form.weight" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Weight Type -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Weight Type</label>
                  <input v-model="form.weight_type" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Address -->
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                  <textarea v-model="form.address" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" rows="3"></textarea>
                </div>

                <!-- Unit -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Unit</label>
                  <input v-model="form.unit" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Zip Code -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Zip Code</label>
                  <input v-model="form.zip_code" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Courier Code -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Courier Code</label>
                  <input v-model="form.courier_code" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Fleet Name -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Fleet Name</label>
                  <input v-model="form.fleet_name" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Final Status -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Final Status</label>
                  <input v-model="form.final_status" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Payment Types -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Payment Types</label>
                  <input v-model="form.payment_types" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Refine Status -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Refine Status</label>
                  <input v-model="form.refine_status" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Route Name -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Route Name</label>
                  <input v-model="form.route_name" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Mis Sort Route -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Mis Sort Route</label>
                  <input v-model="form.mis_sort_route" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Mis Sort Driver -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Mis Sort Driver</label>
                  <input v-model="form.mis_sort_driver" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- DSP Adjust -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">DSP Adjust</label>
                  <input v-model="form.dsp_adjust" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Same Address Price Adjust -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Same Address Price Adjust</label>
                  <input v-model="form.same_address_price_adjust" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Route Price Adjust -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Route Price Adjust</label>
                  <input v-model="form.route_price_adjust" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Final Price -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Final Price</label>
                  <input v-model="form.final_price" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Confirm Rate -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Rate</label>
                  <input v-model="form.confirm_rate" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
                </div>

                <!-- Refine Address -->
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Refine Address</label>
                  <textarea v-model="form.refine_address" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" rows="3"></textarea>
                </div>

                <!-- Note -->
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Note</label>
                  <textarea v-model="form.note" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" rows="3"></textarea>
                </div>
              </div>

              <!-- Submit -->
              <div class="flex gap-3 mt-6">
                <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded" :disabled="loading">
                  {{ loading ? 'Creating...' : 'Create Assign' }}
                </button>
                <Link href="/assigns" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">Cancel</Link>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';

const loading = ref(false);

const form = reactive({
  route: '',
  sequence: '',
  address: '',
  unit: '',
  zip_code: '',
  tracking_no: '',
  status: '',
  final_status: '',
  weight: '',
  weight_type: '',
  courier_code: '',
  fleet_name: '',
  driver_name: '',
  customer_account_id: '',
  customer_account_code: '',
  plan_delivery_date: '',
  mis_sort_route: '',
  mis_sort_driver: '',
  mis_sort_driver_fleet: '',
  payment_types: '',
  refine_status: '',
  price: '',
  same_address_deduction_zone: '',
  route_name: '',
  delivery_assign_date: '',
  refine_address: '',
  dsp_adjust: '',
  same_address_price_adjust: '',
  route_price_adjust: '',
  final_price: '',
  note: '',
  confirm_rate: '',
});

function submit() {
  loading.value = true;
  Inertia.post(route('assigns.store'), form, {
    onFinish: () => {
      loading.value = false;
    },
  });
}
</script>