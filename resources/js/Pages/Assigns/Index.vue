<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Assigns</h2>
    </template>

    <div class="py-12">
      <div class="max-w-9xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-4 flex gap-3">
          <Link href="/excel-import" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
            Import Excel
          </Link>
          <Link href="/assigns/create" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            New Assign
          </Link>
        </div>

        <!-- Search and Filters -->
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg mb-6">
          <div class="p-6 bg-white border-b border-gray-200">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <!-- Search -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <input
                  v-model="filters.search"
                  @input="debouncedSearch"
                  type="text"
                  placeholder="Search by route, account code, status, or driver..."
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Status Filter -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select
                  v-model="filters.status"
                  @change="applyFilters"
                  class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                >
                  <option value="">All Status</option>
                  <option v-for="status in assignStatuses" :key="status.key" :value="status.key">
                    {{ status.value }}
                  </option>
                </select>
              </div>

              <!-- Clear Filters -->
              <div class="flex items-end">
                <button
                  @click="clearFilters"
                  class="w-full px-3 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-md"
                >
                  Clear Filters
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <table class="min-w-full divide-y divide-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sequence</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Route</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account Code</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Internal Driver</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assign Date</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Delivery Date</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3"></th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <tr 
                  v-for="assign in assigns.data" 
                  :key="assign.id"
                  :class="editingId === assign.id ? 'bg-blue-50' : 'hover:bg-gray-50'"
                >
                  <!-- View Mode -->
                  <template v-if="editingId !== assign.id">
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.sequence }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.route }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.customer_account_code }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.delivery.name }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.delivery_name }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.delivery_assign_date }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.plan_delivery_date }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${{ Number(assign.price).toFixed(2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.status }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                      <button 
                        @click="openViewModal(assign)"
                        class="text-blue-600 hover:text-blue-900 font-semibold"
                      >
                        View
                      </button>
                      <button 
                        @click="startEdit(assign)"
                        class="text-indigo-600 hover:text-indigo-900 font-semibold"
                      >
                        Edit
                      </button>
                    </td>
                  </template>

                  <!-- Edit Mode -->
                  <template v-else>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.sequence }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <input 
                        v-model="formData.route"
                        type="text" 
                        class="w-full px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:border-indigo-500"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <input 
                        v-model="formData.customer_account_code"
                        type="text" 
                        class="w-full px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:border-indigo-500"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <v-select
                        v-model="formData.delivery_id"
                        :options="users"
                        :reduce="user => user.id"
                        label="name"
                        placeholder="Select driver"
                        class="w-full"
                        :clearable="true"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <input 
                        v-model="formData.delivery_assign_date"
                        type="date" 
                        class="w-full px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:border-indigo-500"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <input 
                        v-model="formData.plan_delivery_date"
                        type="date" 
                        class="w-full px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:border-indigo-500"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <input 
                        v-model="formData.price"
                        type="number" 
                        step="0.01"
                        class="w-full px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:border-indigo-500"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                      <v-select
                        v-model="formData.status"
                        :options="assignStatuses"
                        :reduce="status => status.key"
                        label="value"
                        placeholder="Select status"
                        class="w-full"
                        :clearable="false"
                      />
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                      <button 
                        @click="saveEdit(assign.id)"
                        :disabled="saving"
                        class="text-green-600 hover:text-green-900 font-semibold disabled:opacity-50"
                      >
                        {{ saving ? 'Saving...' : 'Save' }}
                      </button>
                      <button 
                        @click="cancelEdit"
                        :disabled="saving"
                        class="text-gray-600 hover:text-gray-900 font-semibold disabled:opacity-50"
                      >
                        Cancel
                      </button>
                    </td>
                  </template>
                </tr>
              </tbody>
            </table>
            <div class="mt-4 jon">
              <Pagination :links="assigns.links || []" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- View/Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 overflow-y-auto">
      <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 my-8">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
          <h3 class="text-lg font-medium text-gray-900">Assign #{{ selectedAssign?.id }}</h3>
          <button @click="closeViewModal" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
        </div>

        <div class="p-6 overflow-y-auto max-h-96">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Route -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Route</label>
              <input v-model="modalForm.route" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Sequence -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Sequence</label>
              <input v-model="modalForm.sequence" type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Customer Account Code -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Customer Account Code</label>
              <input v-model="modalForm.customer_account_code" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Customer Account ID -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Customer Account ID</label>
              <input v-model="modalForm.customer_account_id" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Tracking No -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tracking No</label>
              <input v-model="modalForm.tracking_no" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Status -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
              <v-select v-model="modalForm.status" :options="assignStatuses" :reduce="status => status.key" label="value" placeholder="Select status" class="w-full" :clearable="false" />
            </div>

            <!-- Plan Delivery Date -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Plan Delivery Date</label>
              <input v-model="modalForm.plan_delivery_date" type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Delivery Assign Date -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Assign Date</label>
              <input v-model="modalForm.delivery_assign_date" type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Driver -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Driver</label>
              <v-select v-model="modalForm.delivery_id" :options="users" :reduce="user => user.id" label="name" placeholder="Select driver" class="w-full" :clearable="true" />
            </div>

            <!-- Price -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Price</label>
              <input v-model="modalForm.price" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Weight -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Weight</label>
              <input v-model="modalForm.weight" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Weight Type -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Weight Type</label>
              <input v-model="modalForm.weight_type" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Courier Code -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Courier Code</label>
              <input v-model="modalForm.courier_code" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Fleet Name -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Fleet Name</label>
              <input v-model="modalForm.fleet_name" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Final Status -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Final Status</label>
              <input v-model="modalForm.final_status" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Payment Types -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Payment Types</label>
              <input v-model="modalForm.payment_types" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Refine Status -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Refine Status</label>
              <input v-model="modalForm.refine_status" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Route Name -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Route Name</label>
              <input v-model="modalForm.route_name" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Mis Sort Route -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Mis Sort Route</label>
              <input v-model="modalForm.mis_sort_route" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Mis Sort Driver -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Mis Sort Driver</label>
              <input v-model="modalForm.mis_sort_driver" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- DSP Adjust -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">DSP Adjust</label>
              <input v-model="modalForm.dsp_adjust" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Same Address Price Adjust -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Same Address Price Adjust</label>
              <input v-model="modalForm.same_address_price_adjust" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Route Price Adjust -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Route Price Adjust</label>
              <input v-model="modalForm.route_price_adjust" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Final Price -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Final Price</label>
              <input v-model="modalForm.final_price" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Confirm Rate -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Rate</label>
              <input v-model="modalForm.confirm_rate" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            <!-- Address -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
              <textarea v-model="modalForm.address" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" rows="3"></textarea>
            </div>

            <!-- Refine Address -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Refine Address</label>
              <textarea v-model="modalForm.refine_address" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" rows="3"></textarea>
            </div>

            <!-- Note -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Note</label>
              <textarea v-model="modalForm.note" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" rows="3"></textarea>
            </div>
          </div>
        </div>

        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button @click="closeViewModal" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">Cancel</button>
          <button @click="saveModal" :disabled="savingModal" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50">
            {{ savingModal ? 'Saving...' : 'Save Changes' }}
          </button>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ref, reactive, onMounted } from 'vue';
import axios from 'axios';
import Pagination from '@/Components/Pagination.vue';
import { router } from '@inertiajs/vue3';
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';

const props = defineProps({
  assigns: Object,
  assignStatuses: Array,
  users: Array,
  filters: Object,
});

const editingId = ref(null);
const saving = ref(false);
const showModal = ref(false);
const savingModal = ref(false);
const selectedAssign = ref(null);

const formData = ref({
  route: '',
  customer_account_code: '',
  plan_delivery_date: '',
  price: '',
  status: '',
  delivery_assign_date: '',
  delivery_id: '',
});

const modalForm = reactive({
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
  delivery_id: '',
});

const filters = reactive({
  search: props.filters.search || '',
  status: props.filters.status || '',
});

// Debounced search
let searchTimeout = null;
const debouncedSearch = () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    applyFilters();
  }, 500);
};

const applyFilters = () => {
  router.get(route('assigns.index'), filters, {
    preserveState: true,
    replace: true,
  });
};

const clearFilters = () => {
  filters.search = '';
  filters.status = '';
  applyFilters();
};

const startEdit = (assign) => {
  editingId.value = assign.id;
  formData.value = {
    route: assign.route,
    customer_account_code: assign.customer_account_code,
    plan_delivery_date: assign.plan_delivery_date,
    price: assign.price,
    status: assign.status,
    delivery_assign_date: assign.delivery_assign_date,
    delivery_id: assign.delivery_id,
  };
};

const cancelEdit = () => {
  editingId.value = null;
  formData.value = {
    route: '',
    customer_account_code: '',
    plan_delivery_date: '',
    price: '',
    status: '',
    delivery_assign_date: '',
    delivery_id: '',
  };
};

const saveEdit = async (assignId) => {
  saving.value = true;
  try {
    await axios.patch(`/api/assigns/${assignId}`, formData.value);
    // Force page reload to get updated data
    window.location.reload();
  } catch (error) {
    console.error('Error updating assign:', error);
    alert('Error updating assign: ' + (error.response?.data?.message || error.message));
  } finally {
    saving.value = false;
  }
};

const openViewModal = (assign) => {
  selectedAssign.value = assign;
  modalForm.route = assign.route;
  modalForm.sequence = assign.sequence;
  modalForm.address = assign.address;
  modalForm.unit = assign.unit;
  modalForm.zip_code = assign.zip_code;
  modalForm.tracking_no = assign.tracking_no;
  modalForm.status = assign.status;
  modalForm.final_status = assign.final_status;
  modalForm.weight = assign.weight;
  modalForm.weight_type = assign.weight_type;
  modalForm.courier_code = assign.courier_code;
  modalForm.fleet_name = assign.fleet_name;
  modalForm.driver_name = assign.driver_name;
  modalForm.customer_account_id = assign.customer_account_id;
  modalForm.customer_account_code = assign.customer_account_code;
  modalForm.plan_delivery_date = assign.plan_delivery_date;
  modalForm.mis_sort_route = assign.mis_sort_route;
  modalForm.mis_sort_driver = assign.mis_sort_driver;
  modalForm.mis_sort_driver_fleet = assign.mis_sort_driver_fleet;
  modalForm.payment_types = assign.payment_types;
  modalForm.refine_status = assign.refine_status;
  modalForm.price = assign.price;
  modalForm.same_address_deduction_zone = assign.same_address_deduction_zone;
  modalForm.route_name = assign.route_name;
  modalForm.delivery_assign_date = assign.delivery_assign_date;
  modalForm.refine_address = assign.refine_address;
  modalForm.dsp_adjust = assign.dsp_adjust;
  modalForm.same_address_price_adjust = assign.same_address_price_adjust;
  modalForm.route_price_adjust = assign.route_price_adjust;
  modalForm.final_price = assign.final_price;
  modalForm.note = assign.note;
  modalForm.confirm_rate = assign.confirm_rate;
  modalForm.delivery_id = assign.delivery_id;
  showModal.value = true;
};

const closeViewModal = () => {
  showModal.value = false;
  selectedAssign.value = null;
};

const saveModal = async () => {
  savingModal.value = true;
  try {
    await axios.put(`/api/assigns/${selectedAssign.value.id}`, modalForm);
    // Force page reload to get updated data
    window.location.reload();
  } catch (error) {
    console.error('Error updating assign:', error);
    alert('Error updating assign: ' + (error.response?.data?.message || error.message));
  } finally {
    savingModal.value = false;
  }
};
</script>