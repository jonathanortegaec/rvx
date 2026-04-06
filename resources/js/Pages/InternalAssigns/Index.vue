<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Internal Assigns</h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success Message -->
        <div v-if="$page.props.flash?.success" class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
          {{ $page.props.flash?.success }}
        </div>

        <!-- Error Message -->
        <div v-if="$page.props.flash?.error" class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
          {{ $page.props.flash?.error }}
        </div>

        <!-- Create Button -->
        <div class="mb-6">
          <Link href="/internal-assigns/create" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Create New Assignment
          </Link>
        </div>

        <!-- Table -->
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 bg-white border-b border-gray-200">
            <table class="min-w-full divide-y divide-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Route</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sequences</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Refund Sequences</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Missed Sequences</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                  <th class="px-6 py-3"></th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="assign in internalAssigns.data" :key="assign.id">
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.driver_name }}</td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatDate(assign.plan_delivery_date) }}</td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ assign.route }}</td>
                  <td class="px-6 py-4 text-sm text-gray-900">{{ assign.sequences }}</td>
                  <td class="px-6 py-4 text-sm text-gray-900">{{ assign.refund_sequences || '-' }}</td>
                  <td class="px-6 py-4 text-sm text-gray-900">{{ assign.missed_packages || '-' }}</td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm">
                    <span :class="statusBadge(assign.status)">{{ assign.status }}</span>
                  </td>
                  <td class="px-6 py-4 text-sm text-gray-900">{{ assign.notes ? assign.notes.substring(0, 30) + '...' : '-' }}</td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <Link :href="route('internal-assigns.show', assign.id)" class="text-blue-600 hover:text-blue-900">View</Link>
                    <Link :href="route('internal-assigns.edit', assign.id)" class="ml-4 text-indigo-600 hover:text-indigo-900">Edit</Link>
                    <button @click="deleteAssign(assign)" class="ml-4 text-red-600 hover:text-red-900">Delete</button>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Pagination -->
            <div v-if="internalAssigns.links" class="mt-6 flex justify-between items-center">
              <div class="text-sm text-gray-600">
                Showing {{ internalAssigns.from }} to {{ internalAssigns.to }} of {{ internalAssigns.total }} results
              </div>
              <div class="flex space-x-2">
                <template v-for="link in internalAssigns.links">
                  <Link
                    v-if="link.url"
                    :href="link.url"
                    :class="{
                      'bg-blue-500 text-white': link.active,
                      'bg-gray-200 text-gray-800': !link.active
                    }"
                    class="px-3 py-2 rounded"
                    v-html="link.label"
                  ></Link>
                  <span v-else :class="{ 'bg-gray-100': !link.active }" class="px-3 py-2 rounded text-gray-600" v-html="link.label"></span>
                </template>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
  internalAssigns: Object,
});

function formatDate(date) {
  return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function statusBadge(status) {
  const badges = {
    'pending': 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800',
    'completed': 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800',
    'cancelled': 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800',
  };
  return badges[status] || 'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800';
}

function deleteAssign(assign) {
  if (confirm(`Are you sure you want to delete this assignment for ${assign.driver_name}?`)) {
    Inertia.delete(route('internal-assigns.destroy', assign.id));
  }
}
</script>