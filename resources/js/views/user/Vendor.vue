<script setup>
import { ref, reactive, computed, watch, nextTick } from 'vue';

import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

import { CRow, CCol, CCard, CCardHeader, CCardBody, CForm, CFormLabel, CFormFeedback, CButton, CSpinner, CFormSwitch } from '@coreui/vue';

import { CPasswordInput } from '@coreui/vue-pro';
import '@coreui/coreui-pro/dist/css/coreui.css';

import CIcon from '@coreui/icons-vue';

import { cilPencil, cilTrash, cilPlus, cilSave, cilX, cilSearch, cilReload } from '@coreui/icons';

import Swal from 'sweetalert2';
import { useToast } from 'vue-toastification';
import { useRoute } from 'vue-router';

import api from '@/services/adminAxios';
import { loadingStore } from '@/services/loading';
import { useBreadcrumb } from '@/services/useBreadcrumb';

// --------------------------------------------------
// INITIALIZATION
// --------------------------------------------------

const toast = useToast();
const route = useRoute();

const { breadcrumbs } = useBreadcrumb();

// --------------------------------------------------
// STATE
// --------------------------------------------------

const vendors = ref([]);
const totalRecords = ref(0);

const btnLoading = ref(false);
const submitted = ref(false);
const validated = ref(false);

const editMode = ref(false);
const editingId = ref(null);

const formSection = ref(null);

const role = ref(null);

// --------------------------------------------------
// DYNAMIC ROLE LABEL
// --------------------------------------------------

const roleLabel = computed(() => {
  const labels = {
    Hospital: 'Hiring Organization',
    Staff: 'Staff',
  };

  return labels[role.value] || 'Institute';
});

// --------------------------------------------------
// FORM
// --------------------------------------------------

const form = reactive({
  id: null,
  name: null,
  phone: null,
  email: null,
  password: null,
});

// --------------------------------------------------
// FILTERS
// --------------------------------------------------

const defaultFilters = {
  keyword: null,
};

const filters = reactive({
  ...defaultFilters,
});

const lazyParams = ref({
  first: 0,
  rows: 10,
  page: 0,
});

// --------------------------------------------------
// LOADING
// --------------------------------------------------

const loading = computed(() => loadingStore.loading);

// --------------------------------------------------
// GET VENDOR DATA
// --------------------------------------------------

const getVendors = async () => {
  if (!role.value) return;

  try {
    const page = lazyParams.value.page + 1;

    const response = await api.post('/vendor/listing', {
      page: page,
      per_page: lazyParams.value.rows,
      ...filters,
      role: role.value.toLowerCase(),
    });

    const result = response.data.data;

    vendors.value = result.data || [];
    totalRecords.value = result.total || 0;
  } catch (error) {
    console.error('Vendor Error:', error);

    toast.error(error.response?.data?.message || 'Unable to load records.');
  }
};

// --------------------------------------------------
// PAGINATION
// --------------------------------------------------

const onPage = (event) => {
  lazyParams.value = {
    first: event.first,
    rows: event.rows,
    page: event.page,
  };

  getVendors();
};

// --------------------------------------------------
// SEARCH
// --------------------------------------------------

const searchFilters = () => {
  lazyParams.value.page = 0;
  lazyParams.value.first = 0;

  getVendors();
};

// --------------------------------------------------
// RESET FILTERS
// --------------------------------------------------

const resetFilters = () => {
  Object.assign(filters, defaultFilters);

  lazyParams.value.page = 0;
  lazyParams.value.first = 0;

  getVendors();
};

// --------------------------------------------------
// RESET FORM
// --------------------------------------------------

const resetForm = () => {
  Object.assign(form, {
    id: null,
    name: null,
    phone: null,
    email: null,
    password: null,
  });

  editingId.value = null;
  editMode.value = false;

  submitted.value = false;
  validated.value = false;
};

// --------------------------------------------------
// ADD NEW
// --------------------------------------------------

const addNew = () => {
  resetForm();

  formSection.value?.$el?.scrollIntoView({
    behavior: 'smooth',
    block: 'start',
  });
};

// --------------------------------------------------
// EDIT
// --------------------------------------------------

const editVendor = (item) => {
  Object.assign(form, {
    id: item.id,
    name: item.name,
    phone: item.phone,
    email: item.email,
    password: null,
  });

  editingId.value = item.id;

  editMode.value = true;
  validated.value = false;
  submitted.value = false;

  formSection.value?.$el?.scrollIntoView({
    behavior: 'smooth',
    block: 'start',
  });
};

// --------------------------------------------------
// VALIDATION
// --------------------------------------------------

const isValidEmail = (email) => {
  if (!email) return false;

  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
};

const isValidPhone = (phone) => {
  return /^\d{10}$/.test(phone || '');
};

const isStrongPassword = (password) => {
  if (!password || password.length < 8) {
    return false;
  }

  const hasUppercase = /[A-Z]/.test(password);
  const hasLowercase = /[a-z]/.test(password);
  const hasNumber = /[0-9]/.test(password);
  const hasSpecial = /[^A-Za-z0-9]/.test(password);

  return hasUppercase && hasLowercase && hasNumber && hasSpecial;
};

// --------------------------------------------------
// SAVE
// --------------------------------------------------

const saveMaster = async (event) => {
  submitted.value = true;

  const formElement = event.currentTarget;

  if (!formElement.checkValidity()) {
    event.preventDefault();
    event.stopPropagation();

    nextTick(() => {
      const firstErrorEl = formElement.querySelector('.is-invalid, :invalid');

      if (firstErrorEl) {
        firstErrorEl.scrollIntoView({
          behavior: 'smooth',
          block: 'center',
        });
      }
    });

    return;
  }

  validated.value = true;
  btnLoading.value = true;

  try {
    const response = await api.post('/vendor/save', {
      ...form,
      role: role.value.toLowerCase(),
    });

    if (response.data.status) {
      toast.success(response.data.message || 'Saved successfully.');

      resetForm();

      await getVendors();
    } else {
      toast.error(response.data.message || 'Unable to save data.');
    }
  } catch (error) {
    console.error(error);

    toast.error(error.response?.data?.message || 'Something went wrong.');
  } finally {
    btnLoading.value = false;
  }
};

// --------------------------------------------------
// DELETE
// --------------------------------------------------

const deleteVendor = (id) => {
  Swal.fire({
    title: 'Are you sure?',
    text: 'You will not be able to recover this record!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
  }).then(async (result) => {
    if (!result.isConfirmed) return;

    try {
      const response = await api.post('/vendor/remove', {
        id: id,
      });

      if (response.data.status) {
        toast.success(response.data.message || 'Deleted successfully.');

        if (editingId.value === id) {
          resetForm();
        }

        await getVendors();
      } else {
        toast.error(response.data.message || 'Unable to delete data.');
      }
    } catch (error) {
      console.error(error);

      toast.error(error.response?.data?.message || 'Unable to delete data.');
    }
  });
};

// --------------------------------------------------
// FORMAT DATE
// --------------------------------------------------

const formatDate = (date) => {
  if (!date) return '-';

  const formattedDate = new Date(date.replace(' ', 'T'));

  return formattedDate.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
};

// --------------------------------------------------
// TOGGLE STATUS
// --------------------------------------------------

const toogleStatus = async (id = null) => {
  try {
    const response = await api.post('/vendor/status/toggle', {
      id: id,
    });

    if (response.data.status) {
      toast.success(response.data.message);

      await getVendors();
    }
  } catch (error) {
    console.error(error);

    toast.error(error.response?.data?.message || 'Unable to update status.');
  }
};

// --------------------------------------------------
// DYNAMIC ROUTE WATCHER
// --------------------------------------------------

watch(
  () => route.name,
  (newRoute) => {
    if (!newRoute) return;

    // Store original route name for API
    role.value = String(newRoute);

    // Update global breadcrumb dynamically
    breadcrumbs.value = ['User', roleLabel.value];

    // Reset pagination and filters when route changes
    lazyParams.value = {
      first: 0,
      rows: 10,
      page: 0,
    };

    Object.assign(filters, defaultFilters);

    // Reset form
    resetForm();

    // Fetch records
    getVendors();
  },
  {
    immediate: true,
  }
);
</script>

<template>
  <CRow>
    <!-- ================================================== -->
    <!-- LISTING -->
    <!-- ================================================== -->

    <CCol :lg="12" :md="12" :sm="12">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <!-- DYNAMIC LIST TITLE -->

            <strong> {{ roleLabel }} Lists </strong>

            <CButton color="primary" @click="addNew">
              <CIcon :icon="cilPlus" class="me-1" />

              Add New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <div class="card">
            <!-- SEARCH FILTER -->

            <CCard class="border-0 shadow-sm mb-4">
              <CCardBody class="py-4">
                <div class="row g-3 align-items-end">
                  <div class="col-lg-8 col-md-6">
                    <label class="form-label fw-semibold text-secondary mb-2"> Keyword </label>

                    <input
                      type="text"
                      class="form-control"
                      v-model.trim="filters.keyword"
                      placeholder="Filter By Name or Email Or Phone No" />
                  </div>

                  <!-- SEARCH -->

                  <div class="col-lg-2 col-md-6">
                    <CButton color="primary" class="w-100 py-2" @click="searchFilters">
                      <CIcon :icon="cilSearch" class="me-2" />

                      Search
                    </CButton>
                  </div>

                  <!-- RESET -->

                  <div class="col-lg-2 col-md-6">
                    <CButton color="light" class="w-100 py-2 border" @click="resetFilters">
                      <CIcon :icon="cilReload" class="me-2" />

                      Reset
                    </CButton>
                  </div>
                </div>
              </CCardBody>
            </CCard>

            <!-- DATA TABLE -->

            <DataTable
              :value="vendors"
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
                <div class="text-center py-4">No records found.</div>
              </template>

              <template #loading>
                <div class="text-center py-4">Loading records...</div>
              </template>

              <!-- SERIAL NUMBER -->

              <Column header="#">
                <template #body="{ index }">
                  {{ lazyParams.first + index + 1 }}
                </template>
              </Column>

              <Column header="Name" field="name" />

              <Column header="Email" field="email" />

              <Column header="Phone" field="phone" />

              <!-- STATUS -->

              <Column header="Status">
                <template #body="{ data }">
                  <CFormSwitch
                    style="cursor: pointer"
                    :id="`formSwitchCheckChecked${data.id}`"
                    label=""
                    :checked="data.status === 'A'"
                    @change="toogleStatus(data.id)" />
                </template>
              </Column>

              <!-- UPDATED AT -->

              <Column header="Updated At">
                <template #body="{ data }">
                  {{ formatDate(data.updated_at) || 'N/A' }}
                </template>
              </Column>

              <!-- ACTION -->

              <Column header="Action">
                <template #body="{ data }">
                  <CButton color="warning" variant="outline" size="sm" class="me-2 mb-2" @click="editVendor(data)">
                    <CIcon :icon="cilPencil" />
                  </CButton>

                  <CButton color="danger" variant="outline" size="sm" class="me-2 mb-2" @click="deleteVendor(data.id)">
                    <CIcon :icon="cilTrash" />
                  </CButton>
                </template>
              </Column>
            </DataTable>
          </div>
        </CCardBody>
      </CCard>
    </CCol>

    <!-- ================================================== -->
    <!-- ADD / EDIT FORM -->
    <!-- ================================================== -->

    <CCol :lg="12" :md="12" :sm="12" ref="formSection">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <!-- DYNAMIC FORM TITLE -->

            <strong>
              {{ editMode ? `Edit ${roleLabel}` : `Add ${roleLabel}` }}
            </strong>

            <CButton v-if="editMode" color="secondary" variant="outline" size="sm" @click="addNew">
              <CIcon :icon="cilX" class="me-1" />

              New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <CForm class="row g-3 needs-validation" novalidate :validated="validated" @submit.prevent="saveMaster">
            <CCol :md="12">
              <!-- NAME -->

              <CFormLabel>Name</CFormLabel>

              <input
                v-model.trim="form.name"
                type="text"
                required
                class="form-control"
                :class="{
                  'is-invalid': submitted && !form.name,
                }" />

              <CFormFeedback invalid> Name is required. </CFormFeedback>

              <!-- EMAIL -->

              <CFormLabel>Email</CFormLabel>

              <input
                v-model.trim="form.email"
                type="email"
                required
                class="form-control"
                :class="{
                  'is-invalid': submitted && !isValidEmail(form.email),
                }" />

              <CFormFeedback invalid> Please enter a valid email address. </CFormFeedback>

              <!-- PHONE -->

              <CFormLabel>Phone No</CFormLabel>

              <input
                v-model.trim="form.phone"
                type="text"
                required
                minlength="10"
                maxlength="10"
                pattern="[0-9]{10}"
                class="form-control"
                :class="{
                  'is-invalid': submitted && !isValidPhone(form.phone),
                }"
                @input="form.phone = form.phone.replace(/\D/g, '')" />

              <CFormFeedback invalid> Phone No must be exactly 10 digits. </CFormFeedback>

              <!-- PASSWORD -->

              <CFormLabel>Password</CFormLabel>

              <CPasswordInput
                v-model.trim="form.password"
                type="password"
                :required="form.id === null"
                minlength="8"
                class="form-control"
                :class="{
                  'is-invalid': submitted && (form.id === null || form.password) && !isStrongPassword(form.password),
                }" />

              <CFormFeedback invalid>
                Password must be at least 8 characters and contain uppercase, lowercase, number and special character.
              </CFormFeedback>

              <!-- PASSWORD REQUIREMENTS -->

              <small class="text-muted d-block mt-1">
                Password must contain:

                <br />

                • Minimum 8 characters

                <br />

                • At least one uppercase letter

                <br />

                • At least one lowercase letter

                <br />

                • At least one number

                <br />

                • At least one special character
              </small>
            </CCol>

            <!-- BUTTONS -->

            <CCol :xs="12">
              <div class="d-flex gap-2">
                <CButton type="submit" color="primary" :disabled="btnLoading">
                  <CSpinner v-if="btnLoading" size="sm" class="me-1" />

                  <CIcon v-else :icon="cilSave" class="me-1" />

                  {{ editMode ? 'Update' : 'Save' }}
                </CButton>

                <CButton type="button" color="secondary" variant="outline" :disabled="btnLoading" @click="resetForm">
                  <CIcon :icon="cilX" class="me-1" />

                  Clear
                </CButton>
              </div>
            </CCol>
          </CForm>
        </CCardBody>
      </CCard>
    </CCol>
  </CRow>
</template>
