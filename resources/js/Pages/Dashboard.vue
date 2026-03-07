<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    assignsToday: Number,
    assignsThisMonth: Number,
    totalAssigns: Number,
    assignsByUser: Array,
    assignsByStatus: Array,
});

// Reactive data
const stats = ref({
    assignsToday: props.assignsToday || 0,
    assignsThisMonth: props.assignsThisMonth || 0,
    totalAssigns: props.totalAssigns || 0,
    assignsByUser: props.assignsByUser || [],
    assignsByStatus: props.assignsByStatus || [],
});

let refreshInterval = null;

// Function to fetch updated stats
const fetchStats = async () => {
    try {
        const response = await axios.get('/dashboard/stats');
        stats.value = response.data;
    } catch (error) {
        console.error('Error fetching dashboard stats:', error);
    }
};

// Start auto-refresh when component mounts
onMounted(() => {
    refreshInterval = setInterval(fetchStats, 5000); // Refresh every 5 seconds
});

// Clean up interval when component unmounts
onUnmounted(() => {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800"
            >
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Key Indicators -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <!-- Assigns Today -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-gray-500 text-sm font-semibold uppercase">Assigns Today</div>
                        <div class="text-4xl font-bold text-blue-600 mt-2">{{ stats.assignsToday }}</div>
                        <div class="text-xs text-gray-400 mt-1">Based on plan delivery date</div>
                    </div>

                    <!-- Assigns This Month -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-gray-500 text-sm font-semibold uppercase">This Month</div>
                        <div class="text-4xl font-bold text-green-600 mt-2">{{ stats.assignsThisMonth }}</div>
                        <div class="text-xs text-gray-400 mt-1">Planned deliveries</div>
                    </div>

                    <!-- Total Assigns -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-gray-500 text-sm font-semibold uppercase">Total Assigns</div>
                        <div class="text-4xl font-bold text-purple-600 mt-2">{{ stats.totalAssigns }}</div>
                        <div class="text-xs text-gray-400 mt-1">All assignments</div>
                    </div>

                    <!-- Status Count -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-gray-500 text-sm font-semibold uppercase">Unique Statuses</div>
                        <div class="text-4xl font-bold text-orange-600 mt-2">{{ stats.assignsByStatus.length }}</div>
                        <div class="text-xs text-gray-400 mt-1">Refine status types</div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Assigns by User -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Users</h3>
                            <div class="space-y-3">
                                <div v-for="user in stats.assignsByUser" :key="user.name" class="flex items-center justify-between">
                                    <span class="text-gray-700">{{ user.name }}</span>
                                    <div class="flex items-center">
                                        <div class="bg-blue-200 h-2 rounded-full" :style="{ width: (user.count / Math.max(...stats.assignsByUser.map(u => u.count))) * 200 + 'px' }"></div>
                                        <span class="ml-2 font-semibold text-gray-900">{{ user.count }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Assigns by Status -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Assigns by Status</h3>
                            <div class="space-y-3">
                                <div v-for="status in stats.assignsByStatus" :key="status.status" class="flex items-center justify-between">
                                    <span class="text-gray-700">{{ status.status }}</span>
                                    <div class="flex items-center">
                                        <div class="bg-green-200 h-2 rounded-full" :style="{ width: (status.count / Math.max(...stats.assignsByStatus.map(s => s.count))) * 200 + 'px' }"></div>
                                        <span class="ml-2 font-semibold text-gray-900">{{ status.count }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
