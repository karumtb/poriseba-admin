<script setup>
import { ref, reactive, onMounted } from 'vue';

import {
  CRow,
  CCol,
  CCard,
  CCardHeader,
  CCardBody,
  CButton,
  CSpinner,
  CModal,
  CModalHeader,
  CModalTitle,
  CModalBody,
  CModalFooter,
} from '@coreui/vue';

import CIcon from '@coreui/icons-vue';

import { cilList, cilLowVision, cilCheckCircle, cilSearch, cilReload } from '@coreui/icons';
import api from '@/services/adminAxios';

import Swal from 'sweetalert2';
import { useToast } from 'vue-toastification';
import { useBreadcrumb } from '@/services/useBreadcrumb';

import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Select from 'primevue/select';
import Tag from 'primevue/tag';

const toast = useToast();
const { breadcrumbs } = useBreadcrumb();

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const requests = ref([]);

const areas = ref([]);
const careTypes = ref([]);
const dutyHours = ref([]);

const totalRecords = ref(0);

const loading = ref(false);
const approving = ref(false);

const visibleView = ref(false);
const viewData = ref(null);

const approvingId = ref(null);

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

const defaultFilters = {
  search: null,
  area_id: null,
  care_type_id: null,
  duty_hours_id: null,
};

const filters = reactive({ ...defaultFilters });

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

const lazyParams = ref({
  first: 0,
  rows: 10,
  page: 0,
});

/*
|--------------------------------------------------------------------------
| Get Caregiver Requests
|--------------------------------------------------------------------------
*/

const getRequests = async () => {
  try {
    loading.value = true;

    const response = await api.post('/caregiver/requests', {
      page: lazyParams.value.page + 1,
      per_page: lazyParams.value.rows,
      ...filters,
    });

    if (response.data?.status) {
      const result = response.data.data;

      requests.value = result?.data || [];
      totalRecords.value = result?.total || 0;
    } else {
      requests.value = [];
      totalRecords.value = 0;

      toast.error(response.data?.message || 'Unable to load caregiver requests.');
    }
  } catch (error) {
    console.error('Caregiver Request Error:', error);

    requests.value = [];
    totalRecords.value = 0;

    toast.error(error.response?.data?.message || 'Unable to load caregiver requests.');
  } finally {
    loading.value = false;
  }
};

/*
|--------------------------------------------------------------------------
| Get Master Data
|--------------------------------------------------------------------------
*/

const getMasters = async () => {
  try {
    const response = await api.post('/masters', {});

    if (response.data?.status) {
      const data = response.data.data || {};

      areas.value = data.areas || [];
      careTypes.value = data.care_types || [];
      dutyHours.value = data.duty_hours || [];
    }
  } catch (error) {
    console.error('Master Data Error:', error);

    toast.error(error.response?.data?.message || 'Unable to load master data.');
  }
};

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

const onPage = (event) => {
  lazyParams.value = {
    first: event.first,
    rows: event.rows,
    page: event.page,
  };

  getRequests();
};

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

const searchFilters = () => {
  lazyParams.value.page = 0;
  lazyParams.value.first = 0;

  getRequests();
};

/*
|--------------------------------------------------------------------------
| Reset Filters
|--------------------------------------------------------------------------
*/

const resetFilters = () => {
  Object.assign(filters, defaultFilters);

  lazyParams.value.page = 0;
  lazyParams.value.first = 0;

  getRequests();
};

/*
|--------------------------------------------------------------------------
| View Request
|--------------------------------------------------------------------------
*/

const viewRequest = (data) => {
  viewData.value = data;
  visibleView.value = true;
};

/*
|--------------------------------------------------------------------------
| Approve Request
|--------------------------------------------------------------------------
*/

const approveRequest = (id) => {
  Swal.fire({
    title: 'Approve Request?',
    text: 'Are you sure you want to approve this caregiver request?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, Approve',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#198754',
  }).then(async (result) => {
    if (!result.isConfirmed) return;

    try {
      approving.value = true;
      approvingId.value = id;

      const response = await api.post('/caregiver/requests/approve', {
        id: id,
      });

      console.log('Approve API Response:', response.data);

      const responseData = response.data;

      if (responseData?.status === true || responseData?.success === true) {
        toast.success(responseData.message || 'Caregiver request approved successfully.');

        visibleView.value = false;
        viewData.value = null;

        await getRequests();
      } else {
        toast.error(responseData?.message || 'Unable to approve caregiver request.');
      }
    } catch (error) {
      console.error('Approve Request Error:', error);
      console.log('API Error Response:', error.response?.data);

      toast.error(error.response?.data?.message || 'Unable to approve caregiver request.');
    } finally {
      approving.value = false;
      approvingId.value = null;
    }
  });
};

/*
|--------------------------------------------------------------------------
| Date Formatting
|--------------------------------------------------------------------------
*/

const formatDate = (date) => {
  if (!date) return '-';

  return new Date(date).toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
};

/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/

onMounted(() => {
  breadcrumbs.value = ['Caregiver Requests'];

  getRequests();
  getMasters();
});
</script>

<template>
  <CRow class="caregiver-request-page">
    <!-- ====================================================== -->
    <!-- LISTING -->
    <!-- ====================================================== -->

    <CCol :lg="12" :md="12" :sm="12">
      <CCard class="mb-4 onboarding-panel">
        <CCardHeader class="pb-card-header">
          <div class="pb-card-header-left">
            <div class="pb-card-icon">
              <CIcon :icon="cilList" />
            </div>

            <div class="pb-card-title">Caregiver Requests</div>
          </div>
        </CCardHeader>

        <CCardBody class="px-0 pb-0">
          <!-- FILTERS -->

          <CCard class="filter-card mb-4">
            <CCardBody class="py-4">
              <div class="row g-3 align-items-end">
                <!-- Search Name -->

                <div class="col-lg-3 col-md-6">
                  <label class="form-label">Search Name</label>

                  <input
                    type="text"
                    class="form-control"
                    v-model.trim="filters.search"
                    placeholder="Search by name"
                    @keyup.enter="searchFilters" />
                </div>

                <!-- Area -->

                <div class="col-lg-3 col-md-6">
                  <label class="form-label">Area</label>

                  <Select
                    v-model="filters.area_id"
                    :options="areas"
                    optionLabel="name"
                    optionValue="id"
                    placeholder="All Areas"
                    class="w-100"
                    showClear />
                </div>

                <!-- Care Type -->

                <div class="col-lg-2 col-md-6">
                  <label class="form-label">Care Type</label>

                  <Select
                    v-model="filters.care_type_id"
                    :options="careTypes"
                    optionLabel="name"
                    optionValue="id"
                    placeholder="All Care Types"
                    class="w-100"
                    showClear />
                </div>

                <!-- Duty Hours -->

                <div class="col-lg-2 col-md-6">
                  <label class="form-label">Duty Hours</label>

                  <Select
                    v-model="filters.duty_hours_id"
                    :options="dutyHours"
                    optionLabel="name"
                    optionValue="id"
                    placeholder="All Duty Hours"
                    class="w-100"
                    showClear />
                </div>

                <!-- Search -->

                <div class="col-lg-1 col-md-6">
                  <CButton color="primary" class="w-100 py-2" @click="searchFilters">
                    <CIcon :icon="cilSearch" />
                  </CButton>
                </div>

                <!-- Reset -->

                <div class="col-lg-1 col-md-6">
                  <CButton color="light" class="w-100 py-2 border" @click="resetFilters">
                    <CIcon :icon="cilReload" />
                  </CButton>
                </div>
              </div>
            </CCardBody>
          </CCard>

          <!-- DATA TABLE -->

          <div class="card onboarding-panel p-3 mb-0">
            <DataTable
              :value="requests"
              dataKey="id"
              lazy
              paginator
              :first="lazyParams.first"
              :rows="lazyParams.rows"
              :totalRecords="totalRecords"
              :loading="loading"
              :rowsPerPageOptions="[10, 25, 50, 100]"
              paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
              currentPageReportTemplate="Showing {first} to {last} of {totalRecords} records"
              responsiveLayout="scroll"
              @page="onPage">
              <template #empty>
                <div class="text-center py-4">No caregiver requests found.</div>
              </template>

              <template #loading>
                <div class="text-center py-4">Loading caregiver requests...</div>
              </template>

              <!-- SERIAL NUMBER -->

              <Column header="#">
                <template #body="{ index }">
                  {{ lazyParams.first + index + 1 }}
                </template>
              </Column>

              <!-- NAME -->

              <Column header="Name" field="name">
                <template #body="{ data }">
                  <strong>{{ data.name || '-' }}</strong>
                </template>
              </Column>

              <!-- NAME -->

              <Column header="Phone No" field="phone_number">
                <template #body="{ data }">
                  <strong>{{ data.phone_number || '-' }}</strong>
                </template>
              </Column>

              <!-- GENDER -->

              <Column header="Gender" field="gender">
                <template #body="{ data }">
                  {{ data.gender || '-' }}
                </template>
              </Column>

              <!-- AGE GROUP -->

              <Column header="Age Group" field="age_group">
                <template #body="{ data }">
                  {{ data.age_group || '-' }}
                </template>
              </Column>

              <!-- CARE TYPE -->

              <Column header="Care Type">
                <template #body="{ data }">
                  {{ data.care_type?.name || '-' }}
                </template>
              </Column>

              <!-- DUTY HOURS -->

              <Column header="Duty Hours">
                <template #body="{ data }">
                  {{ data.duty_hour?.name || '-' }}
                </template>
              </Column>

              <!-- AREA -->

              <Column header="Area">
                <template #body="{ data }">
                  {{ data.area?.name || '-' }}
                </template>
              </Column>

              <!-- WHEN NEEDED -->

              <Column header="When Needed" field="when_need">
                <template #body="{ data }">
                  <Tag :value="data.when_need || '-'" :severity="data.when_need === 'Immediately' ? 'danger' : 'info'" />
                </template>
              </Column>

              <!-- BUDGET -->

              <Column header="Budget" field="budget_range">
                <template #body="{ data }">
                  {{ data.budget_range || '-' }}
                </template>
              </Column>

              <!-- REQUEST DATE -->

              <Column header="Request Date">
                <template #body="{ data }">
                  {{ formatDate(data.created_at) }}
                </template>
              </Column>

              <!-- ACTION -->

              <Column header="Action">
                <template #body="{ data }">
                  <div class="d-flex align-items-center gap-2">
                    <!-- VIEW -->

                    <CButton color="warning" variant="outline" size="sm" title="View Request" @click="viewRequest(data)">
                      <CIcon :icon="cilLowVision" />
                    </CButton>

                    <!-- APPROVE -->

                    <CButton
                      color="success"
                      variant="outline"
                      size="sm"
                      title="Approve Request"
                      :disabled="approving"
                      @click="approveRequest(data.id)">
                      <CSpinner v-if="approvingId === data.id" size="sm" />

                      <CIcon v-else :icon="cilCheckCircle" />
                    </CButton>
                  </div>
                </template>
              </Column>
            </DataTable>
          </div>
        </CCardBody>
      </CCard>
    </CCol>
  </CRow>

  <!-- ====================================================== -->
  <!-- VIEW REQUEST MODAL -->
  <!-- ====================================================== -->

  <CModal :visible="visibleView" alignment="center" size="lg" scrollable @close="visibleView = false">
    <CModalHeader>
      <CModalTitle> Caregiver Request Details </CModalTitle>
    </CModalHeader>

    <CModalBody v-if="viewData">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="text-medium-emphasis small">Name</label>
          <div class="fw-semibold">
            {{ viewData.name || '-' }}
          </div>
        </div>
        <div class="col-md-6">
          <label class="text-medium-emphasis small">Phone No</label>
          <div class="fw-semibold">
            {{ viewData.phone_number || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Gender</label>
          <div class="fw-semibold">
            {{ viewData.gender || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Age Group</label>
          <div class="fw-semibold">
            {{ viewData.age_group || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Medical Condition</label>
          <div class="fw-semibold">
            {{ viewData.primary_medical_condition || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Care Type</label>
          <div class="fw-semibold">
            {{ viewData.care_type?.name || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Duty Hours</label>
          <div class="fw-semibold">
            {{ viewData.duty_hour?.name || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Area</label>
          <div class="fw-semibold">
            {{ viewData.area?.name || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">When Needed</label>
          <div class="fw-semibold">
            {{ viewData.when_need || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Budget Range</label>
          <div class="fw-semibold">
            {{ viewData.budget_range || '-' }}
          </div>
        </div>

        <div class="col-md-6">
          <label class="text-medium-emphasis small">Request Date</label>
          <div class="fw-semibold">
            {{ formatDate(viewData.created_at) }}
          </div>
        </div>

        <div class="col-12">
          <label class="text-medium-emphasis small"> Additional Details </label>

          <div class="p-3 bg-light rounded border mt-1">
            {{ viewData.additional_detail || 'No additional details provided.' }}
          </div>
        </div>
      </div>
    </CModalBody>

    <CModalFooter>
      <CButton color="secondary" variant="outline" @click="visibleView = false"> Close </CButton>

      <CButton color="success" :disabled="approving" @click="approveRequest(viewData.id)">
        <CSpinner v-if="approving" size="sm" class="me-1" />

        <CIcon v-else :icon="cilCheckCircle" class="me-1" />

        Approve Request
      </CButton>
    </CModalFooter>
  </CModal>
</template>

<!-- Hello -->
