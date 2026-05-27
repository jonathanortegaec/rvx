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
              <div v-if="step === 1">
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
                  <div v-if="duplicateLoading" class="mt-2 text-sm text-blue-600">Validando duplicados de paquetes...</div>
                  <div v-if="duplicateError" class="mt-2 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                    {{ duplicateError }}
                  </div>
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

                <div class="flex justify-end space-x-3">
                  <button
                    type="button"
                    :disabled="duplicateLoading || duplicateError || !form.user_id || !form.plan_delivery_date || !form.route || !form.sequences"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
                    @click="step = 2"
                  >
                    Next: Package Types
                  </button>
                </div>
              </div>

              <div v-if="step === 2">
                <div class="mb-4">
                  <p class="text-sm text-gray-700 mb-2">Enter the number of packages for each type. The sum must equal sequences minus not-scanned packages.</p>
                  <p class="text-sm text-gray-600">Sequences: <strong>{{ sequencesCount }}</strong> • Not scanned: <strong>{{ missingCount }}</strong> • Expected total: <strong>{{ expectedTotal }}</strong></p>
                </div>
                <div v-if="packageTypes && packageTypes.length">
                  <div v-for="pt in packageTypes" :key="pt.id" class="mb-4 grid grid-cols-2 gap-4">
                    <div>
                      <label class="block text-gray-700 text-sm font-bold mb-2">{{ pt.key }} - Quantity</label>
                      <input type="number" min="0" v-model.number="form.package_counts[pt.id]" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" />
                    </div>
                    <div>
                      <label class="block text-gray-700 text-sm font-bold mb-2">{{ pt.key }} - Price</label>
                      <input type="number" step="0.01" min="0" v-model.number="form.package_prices[pt.id]" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" />
                    </div>
                  </div>
                </div>

                <div v-if="mismatch" class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">
                  The sum of quantities ({{ sumCounts }}) does not match the expected total ({{ expectedTotal }}).
                </div>

                <div class="flex justify-between">
                  <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded" @click="step = 1">Back</button>
                  <button type="button" :disabled="mismatch" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50" @click="step = 3">Next: Missed & Refund</button>
                </div>
              </div>

              <div v-if="step === 3">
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

                <div class="flex justify-between">
                  <button type="button" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded" @click="step = 2">Back</button>
                  <div class="flex space-x-3">
                    <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded" :disabled="loading">
                      {{ loading ? 'Creating...' : 'Create Assignment' }}
                    </button>
                    <Link href="/internal-assigns" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">Cancel</Link>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { reactive, ref, watch, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
  deliveryUsers: Array,
  packageTypes: Array,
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
  package_counts: {},
  package_prices: {},
  status: 'pending',
  notes: '',
});

// Initialize package_counts with zeros for each provided package type
if (props.packageTypes && Array.isArray(props.packageTypes)) {
  props.packageTypes.forEach((pt) => {
    form.package_counts[pt.id] = form.package_counts[pt.id] || 0;
    // initialize price from catalog value
    form.package_prices[pt.id] = form.package_prices[pt.id] || parseFloat(pt.value) || 0;
  });
}

const duplicateError = ref('');
const duplicateLoading = ref(false);
let duplicateCheckTimer = null;

const step = ref(1);

function parseCount(str) {
  if (!str) return 0;
  return String(str)
    .split(',')
    .map(s => s.trim())
    .filter(Boolean)
    .reduce((acc, token) => {
      if (token.includes('-')) {
        const [a, b] = token.split('-').map(Number);
        if (!isNaN(a) && !isNaN(b) && b >= a) {
          return acc + (b - a + 1);
        }
        return acc;
      }
      const n = Number(token);
      return acc + (isNaN(n) ? 0 : 1);
    }, 0);
}

function parseSequencesInput(value) {
  if (!value) return [];
  const sequences = new Set();
  String(value)
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean)
    .forEach((token) => {
      if (token.includes('-')) {
        const [a, b] = token.split('-').map(Number);
        if (!isNaN(a) && !isNaN(b) && b >= a) {
          for (let i = a; i <= b; i += 1) {
            sequences.add(i);
          }
        }
      } else {
        const n = Number(token);
        if (!isNaN(n)) {
          sequences.add(n);
        }
      }
    });
  return Array.from(sequences).sort((a, b) => a - b);
}

function getAssignedSequences() {
  const allSequences = parseSequencesInput(form.sequences);
  const missingSequences = parseSequencesInput(form.missing_packages);
  return allSequences.filter((sequence) => !missingSequences.includes(sequence));
}

async function checkDuplicateSequences() {
  duplicateLoading.value = true;
  duplicateError.value = '';

  if (!form.plan_delivery_date || !form.route.trim() || !form.sequences.trim()) {
    duplicateLoading.value = false;
    return;
  }

  const assignedSequences = getAssignedSequences();
  if (assignedSequences.length === 0) {
    duplicateLoading.value = false;
    return;
  }

  try {
    const params = new URLSearchParams({
      plan_delivery_date: form.plan_delivery_date,
      route: form.route,
      sequences: form.sequences,
      missing_packages: form.missing_packages || '',
    });
    const url = `${route('internal-assigns.check-duplicates', {}, false)}?${params.toString()}`;
    const response = await fetch(url, {
      headers: {
        Accept: 'application/json',
      },
      credentials: 'same-origin',
    });

    if (!response.ok) {
      throw new Error(`HTTP error ${response.status}`);
    }

    const json = await response.json();
    if (json.duplicate) {
      const list = (json.matches || []).slice(0, 20).join(', ');
      duplicateError.value = `Hay paquetes duplicados en esta fecha y ruta: ${list}. El mismo paquete no puede asignarse más de una vez.`;
    } else {
      duplicateError.value = '';
    }
  } catch (error) {
    duplicateError.value = 'No se pudo validar la duplicidad de paquetes. Intenta de nuevo.';
  } finally {
    duplicateLoading.value = false;
  }
}

watch([
  () => form.plan_delivery_date,
  () => form.route,
  () => form.sequences,
  () => form.missing_packages,
], () => {
  if (duplicateCheckTimer) {
    clearTimeout(duplicateCheckTimer);
  }
  duplicateCheckTimer = setTimeout(checkDuplicateSequences, 400);
});

const sequencesCount = computed(() => parseCount(form.sequences));
const missingCount = computed(() => parseCount(form.missing_packages));
const expectedTotal = computed(() => Math.max(0, sequencesCount.value - missingCount.value));
const sumCounts = computed(() => Object.values(form.package_counts || {}).reduce((s, v) => s + (parseInt(v) || 0), 0));
const mismatch = computed(() => sumCounts.value !== expectedTotal.value);

function submit() {
  loading.value = true;
  Inertia.post(route('internal-assigns.store'), form, {
    onFinish: () => {
      loading.value = false;
    },
  });
}
</script>
