<template>
  <nav v-if="links && Array.isArray(links) && links.length > 0" class="pagination" aria-label="Pagination">
    <ul class="inline-flex -space-x-px">
      <li v-for="(link, index) in links" :key="index" class="px-1">
        <Link
          v-if="!link.active && link.url"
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

console.log('Pagination links:', props.links[0]);
</script>
