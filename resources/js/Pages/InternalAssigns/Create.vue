<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Create Internal Assignment</h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <!-- Error Messages -->
            <div v-if="Object.keys(errors).length > 0" class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
              <ul>
                <li v-for="(messages, field) in errors" :key="field">
                  {{ Array.isArray(messages) ? messages[0] : messages }}
                </li>
              </ul>
            </div>

            <form @submit.prevent="submit">
              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Driver *</label>
                <select v-model="form.user_id" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required>
                  <option value="">Select a driver</option>
                  <option v-for="user in deliveryUsers" :key="user.id" :value="user.id">{{ user.name }} ({{ user.email }})</option>
                </select>
              </div>

              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Delivery Date *</label>
                <input v-model="form.plan_delivery_date" type="date" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required />
              </div>
              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Route *</label>
                <input v-model="form.route" type="text" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" required />
              </div>

              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Sequences *</label>
                <input
                  v-model="form.sequences"
                  type="text"
                  class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700"
                  placeholder="e.g., 1,2,3 or 6-100 or 1,5-10,15"
                  required
                />
                <p class="text-sm text-gray-600 mt-2">
                  Enter sequences as comma-separated values or ranges. Examples:
                  <br />- Single sequences: 1,2,3,5,10
                  <br />- Ranges: 1-100 (sequences 1 through 100)
                  <br />- Mixed: 1,3,5-10,20
                </p>
              </div>
              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Not scanned Packages</label>
                <input
                  v-model="form.missing_packages"
                  type="text"
                  class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700"
                  placeholder="e.g., 1,2,3 or 6-100 or 1,5-10,15"
                />
                <p class="text-sm text-gray-600 mt-2">
                  Enter not scanned package sequences as comma-separated values or ranges. These packages will be skipped from assign creation.
                </p>
              </div>

              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Missed Packages</label>
                <input
                  v-model="form.missed_packages"
                  type="text"
                  class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700"
                  placeholder="e.g., 1,2,3 or 6-100 or 1,5-10,15"
                />
                <p class="text-sm text-gray-600 mt-2">
                  Enter missed package sequences as comma-separated values or ranges. These packages will be marked as <strong>missed</strong> and will apply a -65 discount per package on the payments report.
                </p>
              </div>

              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Refund / Return Sequences</label>
                <input
                  v-model="form.refund_sequences"
                  type="text"
                  class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700"
                  placeholder="e.g., 1,2,3 or 6-100"
                />
                <p class="text-sm text-gray-600 mt-2">
                  These sequences will be marked as <strong>refund</strong> in Assign records for this date+route. If removed later, status returns to <strong>assigned</strong>.
                </p>
              </div>

              

              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                <select v-model="form.status" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700">
                  <option value="pending">Pending</option>
                  <option value="completed">Completed</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>

              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Notes</label>
                <textarea v-model="form.notes" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" rows="4" placeholder="Add any notes about this assignment"></textarea>
              </div>

              <div class="flex space-x-3">
                <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded" :disabled="loading">
                  {{ loading ? 'Creating...' : 'Create Assignment' }}
                </button>
                <Link href="/internal-assigns" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">Cancel</Link>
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

const props = defineProps({
  deliveryUsers: Array,
  errors: Object,
});

const loading = ref(false);

const form = reactive({
  user_id: '',
  plan_delivery_date: new Date().toISOString().split('T')[0], // Today's date
  sequences: '',
  missing_packages: '',
  missed_packages: '',
  refund_sequences: '',
  status: 'pending',
  notes: '',
});

function submit() {
  loading.value = true;
  Inertia.post(route('internal-assigns.store'), form, {
    onFinish: () => {
      loading.value = false;
    },
  });
}
</script>
