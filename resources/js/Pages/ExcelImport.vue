<template>
  <AuthenticatedLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Excel Import - Assigns
      </h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 lg:p-8 bg-white border-b border-gray-200">

            <!-- Step 1: File Upload -->
            <template v-if="step === 1">
              <div class="space-y-6">
                <div>
                  <h3 class="text-lg font-medium text-gray-900">Step 1: Upload Excel File</h3>
                  <p class="mt-1 text-sm text-gray-600">Select an Excel file (.xlsx or .xls) to import</p>
                </div>

                <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
                  <div class="text-center">
                    <div v-if="uploadingFile" class="mb-4">
                      <svg class="mx-auto h-12 w-12 text-indigo-600 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                      </svg>
                      <p class="mt-2 text-sm text-gray-600">Uploading file...</p>
                    </div>
                    <div v-else>
                      <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                      </svg>
                      <div class="mt-4">
                        <label for="file-upload" class="cursor-pointer">
                          <span class="mt-2 block text-sm font-medium text-gray-900">Upload Excel File</span>
                          <input id="file-upload" name="file-upload" type="file" class="sr-only" @change="handleFileUpload" accept=".xlsx,.xls" :disabled="uploadingFile" />
                        </label>
                        <p class="mt-1 text-xs text-gray-500">XLSX, XLS up to 10MB</p>
                      </div>
                    </div>
                  </div>
                </div>

                <div v-if="uploadedFile" class="bg-green-50 border border-green-200 rounded-md p-4">
                  <div class="flex">
                    <div class="flex-shrink-0">
                      <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                      </svg>
                    </div>
                    <div class="ml-3">
                      <p class="text-sm font-medium text-green-800">File uploaded successfully</p>
                      <p class="text-sm text-green-700">{{ uploadedFile.name }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </template>

            <!-- Step 2: Select Sheet -->
            <template v-if="step === 2">
              <div class="space-y-6">
                <div>
                  <h3 class="text-lg font-medium text-gray-900">Step 2: Select Sheet</h3>
                  <p class="mt-1 text-sm text-gray-600">Choose which sheet to import from the Excel file</p>
                </div>

                <div class="space-y-4">
                  <div v-if="loadingColumns" class="text-center py-8">
                    <svg class="mx-auto h-8 w-8 text-indigo-600 animate-spin" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="mt-2 text-sm text-gray-600">Loading sheet data...</p>
                  </div>
                  <div v-else>
                    <div v-for="sheet in sheets" :key="sheet" class="flex items-center">
                      <input :id="sheet" :value="sheet" v-model="selectedSheet" type="radio" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300" :disabled="loadingColumns" />
                      <label :for="sheet" class="ml-3 block text-sm font-medium text-gray-700">{{ sheet }}</label>
                    </div>
                  </div>
                </div>

                <div class="flex space-x-3">
                  <button @click="step = 1" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                    Back
                  </button>
                  <button @click="convertToCsv" :disabled="!selectedSheet || convertingToCsv" class="bg-blue-500 hover:bg-blue-700 disabled:bg-gray-400 text-white font-bold py-2 px-4 rounded flex items-center">
                    <svg v-if="convertingToCsv" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    {{ convertingToCsv ? 'Converting...' : 'Next' }}
                  </button>
                </div>
              </div>
            </template>

            <!-- Step 3: Column Mapping -->
            <template v-if="step === 3">
              <div class="space-y-6">
                <div>
                  <h3 class="text-lg font-medium text-gray-900">Step 3: Map Columns</h3>
                  <p class="mt-1 text-sm text-gray-600">Map CSV columns to database fields</p>
                </div>

                <div class="overflow-x-auto">
                  <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                      <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Database Field</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CSV Column</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sample Data</th>
                      </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                      <tr v-for="field in databaseFields" :key="field.key">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                          {{ field.label }}
                          <span v-if="field.required" class="text-red-500">*</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                          <select v-model="mapping[field.key]" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <option value="">-- Select Column --</option>
                            <option v-for="column in excelColumns" :key="column" :value="column">{{ column }}</option>
                          </select>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                          <div v-if="sampleData.length > 0" class="max-w-xs truncate">
                            {{ getSampleData(field.key) }}
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <div class="flex space-x-3 items-center">
                  <button @click="step = 2" :disabled="importingData" class="bg-gray-300 hover:bg-gray-400 disabled:opacity-50 text-gray-800 font-bold py-2 px-4 rounded">
                    Back
                  </button>
                  <button @click="importData" :disabled="!canImport || importingData" class="bg-green-500 hover:bg-green-700 disabled:bg-gray-400 text-white font-bold py-2 px-4 rounded flex items-center">
                    <svg v-if="importingData" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    {{ importingData ? 'Importing...' : 'Import Data' }}
                  </button>
                </div>

                <!-- Barra de progreso — visible solo mientras procesa -->
                <div v-if="importingData" class="mt-4 space-y-2">
                  <div class="flex justify-between text-sm text-gray-600">
                    <span>{{ importStatusMsg }}</span>
                    <span>{{ importProgress }}%</span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-2.5">
                    <div
                      class="bg-green-500 h-2.5 rounded-full transition-all duration-500"
                      :style="{ width: importProgress + '%' }"
                    ></div>
                  </div>
                  <p class="text-xs text-gray-400">
                    Puedes dejar esta pantalla abierta. El proceso continúa en el servidor.
                  </p>
                </div>

              </div>
            </template>

            <!-- Step 4: Results -->
            <template v-if="step === 4">
              <div class="space-y-6">
                <div>
                  <h3 class="text-lg font-medium text-gray-900">Import Results</h3>
                </div>

                <div v-if="importResults" class="space-y-4">
                  <div class="bg-green-50 border border-green-200 rounded-md p-4">
                    <div class="flex">
                      <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                      </div>
                      <div class="ml-3">
                        <p class="text-sm font-medium text-green-800">Import completed successfully</p>
                        <p class="text-sm text-green-700">{{ importResults.imported }} records imported</p>
                      </div>
                    </div>
                  </div>

                  <div v-if="importResults.errors && importResults.errors.length > 0" class="bg-red-50 border border-red-200 rounded-md p-4">
                    <div class="flex">
                      <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                        </svg>
                      </div>
                      <div class="ml-3">
                        <p class="text-sm font-medium text-red-800">Import errors ({{ importResults.errors.length }})</p>
                        <ul class="text-sm text-red-700 list-disc list-inside max-h-40 overflow-y-auto">
                          <li v-for="error in importResults.errors" :key="error">{{ error }}</li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>

                <button @click="resetImport" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                  Import Another File
                </button>
              </div>
            </template>

          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import * as XLSX from 'xlsx'

const step            = ref(1)
const uploadedFile    = ref(null)
const sheets          = ref([])
const selectedSheet   = ref('')
const csvPath         = ref('')
const excelColumns    = ref([])
const sampleData      = ref([])
const mapping         = ref({})
const importResults   = ref(null)

// Loading states
const uploadingFile    = ref(false)
const convertingToCsv  = ref(false)
const loadingColumns   = ref(false)
const importingData    = ref(false)

// Progress del job
const importProgress   = ref(0)
const importStatusMsg  = ref('')

const databaseFields = [
  { key: 'route',                      label: 'Route',                       required: true  },
  { key: 'sequence',                   label: 'Sequence',                    required: false },
  { key: 'address',                    label: 'Address',                     required: false },
  { key: 'unit',                       label: 'Unit',                        required: false },
  { key: 'zip_code',                   label: 'Zip Code',                    required: false },
  { key: 'tracking_no',                label: 'Tracking No',                 required: false },
  { key: 'status',                     label: 'Status',                      required: false },
  { key: 'final_status',               label: 'Final Status',                required: false },
  { key: 'complete_time',              label: 'Complete Time',               required: false },
  { key: 'weight',                     label: 'Weight',                      required: false },
  { key: 'weight_type',                label: 'Weight Type',                 required: false },
  { key: 'courier_code',               label: 'Courier Code',                required: false },
  { key: 'fleet_name',                 label: 'Fleet Name',                  required: false },
  { key: 'driver_name',                label: 'Driver Name',                 required: true  },
  { key: 'customer_account_id',        label: 'Customer Account ID',         required: false },
  { key: 'customer_account_code',      label: 'Customer Account Code',       required: false },
  { key: 'sync_time',                  label: 'Sync Time',                   required: false },
  { key: 'plan_delivery_date',         label: 'Plan Delivery Date',          required: false },
  { key: 'mis_sort_route',             label: 'Mis-sort Route',              required: false },
  { key: 'mis_sort_driver',            label: 'Mis-sort Driver',             required: false },
  { key: 'mis_sort_fleet',             label: 'Mis-sort Fleet',              required: false },
  { key: 'mis_sort_time',              label: 'Mis-sort Time',               required: false },
  { key: 'geo_location',               label: 'Geo Location',                required: false },
  { key: 'payment_types',              label: 'Payment Types',               required: false },
  { key: 'refine_status',              label: 'Refine Status',               required: false },
  { key: 'price',                      label: 'Price',                       required: false },
  { key: 'same_address_deduction_zone',label: 'Same Address Deduction Zone', required: false },
  { key: 'route_name',                 label: 'Route Name',                  required: false },
  { key: 'delivery_assign_date',       label: 'Delivery Assign Date',        required: false },
  { key: 'refine_address',             label: 'Refine Address',              required: false },
  { key: 'dsp_adjust',                 label: 'DSP Adjust',                  required: false },
  { key: 'same_address_price_adjust',  label: 'Same Address Price Adjust',   required: false },
  { key: 'route_price_adjust',         label: 'Route Price Adjust',          required: false },
  { key: 'final_price',                label: 'Final Price',                 required: false },
  { key: 'note',                       label: 'Note',                        required: false },
  { key: 'confirm_rate',               label: 'Confirm Rate',                required: false },
]

const canImport = computed(() => {
  return mapping.value.route && mapping.value.driver_name
})

const handleFileUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  uploadingFile.value = true

  try {
    const arrayBuffer = await file.arrayBuffer()
    const workbook    = XLSX.read(arrayBuffer, { type: 'array' })

    sheets.value        = workbook.SheetNames
    uploadedFile.value  = file
    window.excelWorkbook = workbook

    step.value = 2
  } catch (error) {
    console.error('File read failed:', error)
    alert('Failed to read Excel file. Please ensure it is a valid .xlsx or .xls file.')
  } finally {
    uploadingFile.value = false
  }
}

const convertToCsv = async () => {
  if (!window.excelWorkbook || !selectedSheet.value) {
    alert('Please select a sheet first')
    return
  }

  convertingToCsv.value = true

  try {
    const workbook  = window.excelWorkbook
    const worksheet = workbook.Sheets[selectedSheet.value]

    if (!worksheet) throw new Error('Sheet not found')

    const csv     = XLSX.utils.sheet_to_csv(worksheet)
    const formData = new FormData()
    formData.append('csv', new File([csv], 'import.csv', { type: 'text/csv' }))

    const csrf = document.querySelector('meta[name="csrf-token"]').content

    const response = await fetch('/excel/upload-csv', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': csrf },
      body: formData
    })

    if (!response.ok) {
      if (response.status === 401 || response.status === 419) {
        alert('Your session has expired. Please log in again.')
        window.location.href = '/login'
        return
      }
      throw new Error(`HTTP error! status: ${response.status}`)
    }

    const data      = await response.json()
    csvPath.value   = data.csv_path

    await loadColumns()
  } catch (error) {
    console.error('CSV conversion failed:', error)
    alert('Failed to convert sheet to CSV. Please try again.')
  } finally {
    convertingToCsv.value = false
  }
}

const loadColumns = async () => {
  loadingColumns.value = true
  try {
    const response = await fetch('/excel/columns', {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      body: JSON.stringify({ csv_path: csvPath.value })
    })

    if (!response.ok) {
      if (response.status === 401 || response.status === 419) {
        alert('Your session has expired. Please log in again.')
        window.location.href = '/login'
        return
      }
      throw new Error(`HTTP error! status: ${response.status}`)
    }

    const data       = await response.json()
    excelColumns.value = data.columns
    sampleData.value   = data.sample_data

    // Auto-mapear columnas que coincidan con los campos de BD
    databaseFields.forEach(field => {
      const matchingColumn = excelColumns.value.find(col =>
        col.toLowerCase().replace(/[^a-zA-Z0-9]/g, '') === field.key.toLowerCase().replace(/[^a-zA-Z0-9]/g, '')
      )
      if (matchingColumn) {
        mapping.value[field.key] = matchingColumn
      }
    })

    step.value = 3
  } catch (error) {
    console.error('Failed to load columns:', error)
    if (error.message.includes('JSON')) {
      alert('Authentication required. Please log in first.')
      window.location.href = '/login'
    } else {
      alert('Failed to load columns. Please try again.')
    }
  } finally {
    loadingColumns.value = false
  }
}

const importData = async () => {
  importingData.value   = true
  importProgress.value  = 0
  importStatusMsg.value = 'Enviando al servidor...'

  try {
    const csrf = document.querySelector('meta[name="csrf-token"]').content

    // POST que responde inmediato con import_id (202)
    const response = await fetch('/excel/import', {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify({
        csv_path: csvPath.value,
        mapping:  mapping.value
      })
    })

    if (!response.ok) {
      if (response.status === 401 || response.status === 419) {
        alert('Your session has expired. Please log in again.')
        window.location.href = '/login'
        return
      }
      throw new Error(`HTTP error! status: ${response.status}`)
    }

    const { import_id } = await response.json()
    importStatusMsg.value = 'Procesando en background...'

    // Polling hasta que el job termine
    await pollImportStatus(import_id, csrf)

  } catch (error) {
    console.error('Import failed:', error)
    if (error.message.includes('JSON')) {
      alert('Authentication required. Please log in first.')
      window.location.href = '/login'
    } else {
      alert('Import failed. Please try again.')
    }
    importingData.value = false
  }
}

const pollImportStatus = (importId, csrf) => {
  return new Promise((resolve) => {
    const interval = setInterval(async () => {
      try {
        const res  = await fetch(`/excel/import/${importId}/status`, {
          credentials: 'include',
          headers: { 'X-CSRF-TOKEN': csrf }
        })
        const data = await res.json()

        importProgress.value  = data.percent ?? 0
        importStatusMsg.value = data.message ?? 'Procesando...'

        if (data.status === 'completed') {
          clearInterval(interval)
          importResults.value  = data
          importingData.value  = false
          importProgress.value = 100
          step.value           = 4
          resolve()
        }

        if (data.status === 'failed') {
          clearInterval(interval)
          importingData.value = false
          alert(`Error en la importación: ${data.message}`)
          resolve()
        }

      } catch (err) {
        clearInterval(interval)
        importingData.value = false
        alert('Error consultando el estado del import.')
        resolve()
      }
    }, 2000)
  })
}

const getSampleData = (fieldKey) => {
  const columnIndex = excelColumns.value.indexOf(mapping.value[fieldKey])
  if (columnIndex !== -1 && sampleData.value.length > 0) {
    return sampleData.value[0][columnIndex] || ''
  }
  return ''
}

const resetImport = () => {
  step.value            = 1
  uploadedFile.value    = null
  csvPath.value         = ''
  sheets.value          = []
  selectedSheet.value   = ''
  excelColumns.value    = []
  sampleData.value      = []
  mapping.value         = {}
  importResults.value   = null
  importProgress.value  = 0
  importStatusMsg.value = ''
  window.excelWorkbook  = null
}
</script>