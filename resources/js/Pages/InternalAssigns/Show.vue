<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Assignment Details</h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <div class="grid grid-cols-2 gap-6">
              <div>
                <h3 class="text-lg font-medium text-gray-900">Driver</h3>
                <p class="mt-2 text-gray-600">
                  {{ internalAssign.driver_name }}
                  <span class="text-sm text-gray-500">({{ internalAssign.user.email }})</span>
                </p>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900">Delivery Date</h3>
                <p class="mt-2 text-gray-600">{{ formatDate(internalAssign.plan_delivery_date) }}</p>
              </div>

              <div class="col-span-2">
                <h3 class="text-lg font-medium text-gray-900">Sequences</h3>
                <p class="mt-2 text-gray-600 font-mono bg-gray-50 p-3 rounded">{{ internalAssign.sequences }}</p>
              </div>

              <div class="col-span-2" v-if="internalAssign.refund_sequences">
                <h3 class="text-lg font-medium text-gray-900">Refund / Return Sequences</h3>
                <p class="mt-2 text-gray-600 font-mono bg-red-50 p-3 rounded">{{ internalAssign.refund_sequences }}</p>
              </div>

              <div class="col-span-2" v-if="internalAssign.missed_packages">
                <h3 class="text-lg font-medium text-gray-900">Missed Packages</h3>
                <p class="mt-2 text-gray-600 font-mono bg-yellow-50 p-3 rounded">{{ internalAssign.missed_packages }}</p>
              </div>

              <div class="col-span-2" v-if="internalAssign.missing_packages">
                <h3 class="text-lg font-medium text-gray-900">Not scanned Packages</h3>
                <p class="mt-2 text-gray-600 font-mono bg-gray-50 p-3 rounded">{{ internalAssign.missing_packages }}</p>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900">Status</h3>
                <p class="mt-2">
                  <span :class="statusBadge(internalAssign.status)">{{ internalAssign.status }}</span>
                </p>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900">Created</h3>
                <p class="mt-2 text-gray-600">{{ formatDateTime(internalAssign.created_at) }}</p>
              </div>

              <div v-if="internalAssign.notes" class="col-span-2">
                <h3 class="text-lg font-medium text-gray-900">Notes</h3>
                <p class="mt-2 text-gray-600 bg-gray-50 p-3 rounded whitespace-pre-wrap">{{ internalAssign.notes }}</p>
              </div>

              <div class="col-span-2">
                <h3 class="text-lg font-medium text-gray-900">Last Updated</h3>
                <p class="mt-2 text-sm text-gray-600">{{ formatDateTime(internalAssign.updated_at) }}</p>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-8 flex space-x-3 border-t pt-6">
              <Link :href="route('internal-assigns.edit', internalAssign.id)" class="bg-indigo-500 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                Edit
              </Link>
              <button @click="deleteAssign" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                Delete
              </button>
              <Link href="/internal-assigns" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                Back to List
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Inertia } from '@inertiajs/inertia';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
  internalAssign: Object,
});

function formatDate(date) {
  return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function formatDateTime(datetime) {
  return new Date(datetime).toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function statusBadge(status) {
  const badges = {
    'pending': 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800',
    'completed': 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800',
    'cancelled': 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800',
  };
  return badges[status] || 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800';
}

function deleteAssign() {
  if (confirm(`Are you sure you want to delete this assignment for ${props.internalAssign.driver_name}?`)) {
    Inertia.delete(route('internal-assigns.destroy', props.internalAssign.id), {
      onSuccess: () => {
        // Redirect handled by Laravel
      },
    });
  }
}
</script>
