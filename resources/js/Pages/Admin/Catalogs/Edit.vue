<template>
  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Catalog Item</h2>
        <Link href="/admin/catalogs" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
          Back to Catalogs
        </Link>
      </div>
    </template>

    <div class="py-12">
      <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <form @submit.prevent="submit" class="p-6 bg-white border-b border-gray-200">
            <div class="space-y-6">
              <!-- Group -->
              <div>
                <label for="group" class="block text-sm font-medium text-gray-700">Group</label>
                <select
                  id="group"
                  v-model="form.group"
                  required
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                >
                  <option value="">Select a group</option>
                  <option v-for="group in groups" :key="group" :value="group">{{ group }}</option>
                  <option value="new">+ Create new group</option>
                </select>
                <p class="mt-1 text-sm text-gray-500">Choose an existing group or create a new one</p>
              </div>

              <!-- New Group Input (shown when "new" is selected) -->
              <div v-if="form.group === 'new'">
                <label for="new_group" class="block text-sm font-medium text-gray-700">New Group Name</label>
                <input
                  id="new_group"
                  v-model="form.new_group"
                  type="text"
                  required
                  placeholder="e.g., user_status, product_category"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
              </div>

              <!-- Key -->
              <div>
                <label for="key" class="block text-sm font-medium text-gray-700">Key</label>
                <input
                  id="key"
                  v-model="form.key"
                  type="text"
                  required
                  placeholder="e.g., ACTIVE, PENDING, COMPLETED"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
                <p class="mt-1 text-sm text-gray-500">Unique identifier within the group (usually uppercase)</p>
              </div>

              <!-- Value -->
              <div>
                <label for="value" class="block text-sm font-medium text-gray-700">Display Value</label>
                <input
                  id="value"
                  v-model="form.value"
                  type="text"
                  required
                  placeholder="e.g., Active, Pending, Completed"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
                <p class="mt-1 text-sm text-gray-500">Human-readable display text</p>
              </div>

              <!-- Description -->
              <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea
                  id="description"
                  v-model="form.description"
                  rows="3"
                  placeholder="Optional description of this catalog item"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                ></textarea>
              </div>

              <!-- Sort Order -->
              <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700">Sort Order</label>
                <input
                  id="sort_order"
                  v-model.number="form.sort_order"
                  type="number"
                  min="0"
                  placeholder="0"
                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                />
                <p class="mt-1 text-sm text-gray-500">Order for display (lower numbers appear first)</p>
              </div>

              <!-- Is Active -->
              <div class="flex items-center">
                <input
                  id="is_active"
                  v-model="form.is_active"
                  type="checkbox"
                  class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                />
                <label for="is_active" class="ml-2 block text-sm text-gray-900">
                  Active
                </label>
              </div>
            </div>

            <!-- Submit Button -->
            <div class="mt-6 flex items-center justify-end">
              <Link href="/admin/catalogs" class="mr-4 bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                Cancel
              </Link>
              <button
                type="submit"
                :disabled="processing"
                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
              >
                {{ processing ? 'Updating...' : 'Update Catalog Item' }}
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
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
  catalog: Object,
  groups: Array,
});

const form = useForm({
  group: props.catalog.group,
  new_group: '',
  key: props.catalog.key,
  value: props.catalog.value,
  description: props.catalog.description,
  sort_order: props.catalog.sort_order,
  is_active: props.catalog.is_active,
});

const submit = () => {
  // If creating a new group, use the new_group value
  if (form.group === 'new') {
    form.group = form.new_group;
  }

  form.put(route('admin.catalogs.update', props.catalog.id));
};
</script>