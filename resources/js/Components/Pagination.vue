<template>
  <nav class="pagination" aria-label="Pagination">
    <ul class="inline-flex -space-x-px">
      <li v-for="link in links" :key="link.url" v-if="link.url" class="px-1">
        <Link
          v-if="!link.active"
          :href="link.url"
          class="px-3 py-1 bg-white border border-gray-300 text-gray-500 hover:bg-gray-100"
          v-html="link.label"
        />
        <span
          v-else
          class="px-3 py-1 bg-gray-200 border border-gray-300 text-gray-500"
          v-html="link.label"
        ></span>
      </li>
    </ul>
  </nav>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
  links: Array,
});
</script>
