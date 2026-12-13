<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import api from '@/services/adminAxios';

const props = defineProps({
  patientId: { type: [Number, String], required: true },
});

const loading = ref(false);
const errorMessage = ref('');
const patient = ref(null);
const serviceRequirement = ref(null);
const currentCaregiver = ref(null);
const assignments = ref([]);
const totalRecords = ref(0);
const totalAssignments = ref(0);
const lazyParams = ref({ first: 0, rows: 10, page: 0 });

const patientName = computed(() => patient.value?.patient_name || 'Patient');
const patientCode = computed(() => patient.value?.patient_code || '—');

const valueOrDash = (value) => (value === null || value === undefined || value === '' ? '—' : value);

const formatDate = (value) => {
  if (!value) return '—';
  const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (match) {
    const month = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])).toLocaleString('en-IN', { month: 'short' });
    return `${match[3]} ${month} ${match[1]}`;
  }
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleDateString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
      });
};

const caregiverName = (row) => {
  const caregiver = row?.caregiver;
  if (!caregiver) return '—';
  return caregiver.name || [caregiver.first_name, caregiver.middle_name, caregiver.last_name].filter(Boolean).join(' ') || '—';
};

const caregiverCode = (row) => row?.caregiver?.caregiver_code || row?.caregiver?.enrolment_code || '—';
const roleName = (row) =>
  row?.role ||
  row?.caregiver?.designation?.name ||
  row?.service_requirement?.serviceCategoryMaster?.name ||
  row?.service_requirement?.service_category_master?.name ||
  '—';
const dutyHours = (row) =>
  row?.duty_hours ?? row?.service_requirement?.dutyHoursMaster?.name ?? row?.service_requirement?.duty_hours_master?.name ?? '—';

const money = (value) => {
  if (value === null || value === undefined || value === '') return '—';
  const number = Number(value);
  return Number.isNaN(number) ? value : `₹${number.toLocaleString('en-IN')}`;
};
const feeLabel = (row) => money(row?.fee ?? row?.fee_per_hour ?? row?.expected_fee_range);
const totalAmountLabel = (row) => money(row?.total_amount ?? row?.totalAmount);

const statusSeverity = (status) => {
  const s = String(status ?? '').toLowerCase();
  if (['active', 'a', 'approved', 'assigned'].includes(s)) return 'success';
  if (['pending', 'p', 'requested'].includes(s)) return 'warn';
  if (['completed', 'complete'].includes(s)) return 'info';
  if (['cancelled', 'canceled', 'rejected', 'inactive'].includes(s)) return 'danger';
  return 'secondary';
};
const statusLabel = (status) => {
  if (!status) return '—';
  const labels = { A: 'Active', P: 'Pending', C: 'Cancelled' };
  return labels[status] || String(status).charAt(0).toUpperCase() + String(status).slice(1);
};

const fetchAssignmentHistory = async () => {
  if (!props.patientId) return;
  loading.value = true;
  errorMessage.value = '';
  try {
    const response = await api.post('/patient/caregiver/detail', {
      patient_id: props.patientId,
      page: lazyParams.value.page + 1,
      per_page: lazyParams.value.rows,
    });
    if (response.data?.status === false) throw new Error(response.data.message || 'Unable to fetch assignment history.');

    const data = response.data?.data ?? response.data ?? {};
    const paginator = data.assignments ?? {};
    patient.value = data.patient ?? null;
    serviceRequirement.value = data.current_service_requirement ?? data.currentServiceRequirement ?? data.service_requirement ?? null;
    currentCaregiver.value = data.current_caregiver ?? null;
    assignments.value = Array.isArray(paginator) ? paginator : (paginator.data ?? data.assignment_history ?? []);
    totalRecords.value = Array.isArray(paginator) ? paginator.length : Number(paginator.total ?? assignments.value.length);
    totalAssignments.value = Number(data.total_assignments ?? data.totalAssignments ?? totalRecords.value);
  } catch (error) {
    console.error('Assignment History Error:', error);
    errorMessage.value = error.response?.data?.message || error.message || 'Unable to load assignment history.';
    assignments.value = [];
    totalRecords.value = 0;
    totalAssignments.value = 0;
  } finally {
    loading.value = false;
  }
};

const onPage = (event) => {
  lazyParams.value = { first: event.first, rows: event.rows, page: event.page };
  fetchAssignmentHistory();
};

watch(
  () => props.patientId,
  () => {
    lazyParams.value = { first: 0, rows: 10, page: 0 };
    fetchAssignmentHistory();
  }
);
onMounted(fetchAssignmentHistory);
</script>

<template>
  <div class="assignment-history-page">
    <div class="assignment-heading">
      <div>
        <h4>Assignment History</h4>
        <p class="patient-subtitle">
          {{ patientName }} <span v-if="patientCode !== '—'">({{ patientCode }})</span>
        </p>
      </div>
      <div class="assignment-count">Total Assignments: {{ totalAssignments }}</div>
    </div>

    <div v-if="errorMessage" class="alert alert-danger py-2" role="alert">{{ errorMessage }}</div>

    <section v-if="serviceRequirement" class="service-requirement-card">
      <div class="service-card-heading">
        <h5>Current Service Requirement</h5>
        <Tag :value="statusLabel(serviceRequirement.status)" :severity="statusSeverity(serviceRequirement.status)" />
      </div>
      <div class="service-details-grid">
        <div class="service-detail">
          <span>Care Type</span
          ><strong>{{
            valueOrDash(
              serviceRequirement.careTypeMaster?.name || serviceRequirement.care_type_master?.name || serviceRequirement.care_type
            )
          }}</strong>
        </div>
        <div class="service-detail">
          <span>Service Category</span
          ><strong>{{
            valueOrDash(
              serviceRequirement.serviceCategoryMaster?.name ||
                serviceRequirement.service_category_master?.name ||
                serviceRequirement.service_category
            )
          }}</strong>
        </div>
        <div class="service-detail">
          <span>Care Start Date</span><strong>{{ formatDate(serviceRequirement.care_start_date) }}</strong>
        </div>
        <div class="service-detail">
          <span>Duration</span
          ><strong>{{
            serviceRequirement.duration ? `${serviceRequirement.duration} ${serviceRequirement.duration_unit || ''}`.trim() : '—'
          }}</strong>
        </div>
        <div class="service-detail">
          <span>Duty Hours</span
          ><strong>{{
            valueOrDash(
              serviceRequirement.dutyHoursMaster?.name || serviceRequirement.duty_hours_master?.name || serviceRequirement.duty_hours
            )
          }}</strong>
        </div>
        <div class="service-detail">
          <span>Service Location</span
          ><strong>{{
            valueOrDash(
              serviceRequirement.preferred_area?.name ||
                serviceRequirement.service_location_area?.name ||
                serviceRequirement.service_location
            )
          }}</strong>
        </div>
        <div class="service-detail">
          <span>City</span><strong>{{ valueOrDash(serviceRequirement.service_city) }}</strong>
        </div>
        <div class="service-detail">
          <span>Caregiver Gender</span><strong>{{ valueOrDash(serviceRequirement.caregiver_gender) }}</strong>
        </div>
        <div class="service-detail">
          <span>Preferred Language</span
          ><strong>{{
            valueOrDash(
              serviceRequirement.preferredLanguage?.name ||
                serviceRequirement.preferred_language_master?.name ||
                serviceRequirement.preferred_language
            )
          }}</strong>
        </div>
        <div class="service-detail">
          <span>Preferred Religion</span
          ><strong>{{
            valueOrDash(
              serviceRequirement.preferred_religion?.name ||
                serviceRequirement.preferredReligion?.name ||
                serviceRequirement.preferred_religion_name ||
                serviceRequirement.preferred_religion
            )
          }}</strong>
        </div>
        <div class="service-detail">
          <span>Expected Fee Range</span><strong>{{ valueOrDash(serviceRequirement.expected_fee_range) }}</strong>
        </div>
      </div>
      <div v-if="serviceRequirement.service_details" class="service-description">
        <span>Service Details</span>
        <p>{{ serviceRequirement.service_details }}</p>
      </div>
      <div v-if="serviceRequirement.additional_facilities?.length" class="service-description">
        <span>Additional Facilities</span>
        <p>
          {{
            Array.isArray(serviceRequirement.additional_facilities)
              ? serviceRequirement.additional_facilities
                  .map((item) => (typeof item === 'object' ? item.name || item.label : item))
                  .filter(Boolean)
                  .join(', ')
              : serviceRequirement.additional_facilities
          }}
        </p>
      </div>
    </section>

    <section v-if="currentCaregiver?.caregiver" class="current-caregiver-card">
      <div class="current-caregiver-heading">Current Caregiver</div>
      <div class="current-caregiver-content">
        <strong>{{ caregiverName(currentCaregiver) }}</strong>
        <span>{{ caregiverCode(currentCaregiver) }}</span>
        <span>{{ roleName(currentCaregiver) }}</span>
        <Tag :value="statusLabel(currentCaregiver.status)" :severity="statusSeverity(currentCaregiver.status)" />
      </div>
    </section>

    <section class="assignment-table-card">
      <DataTable
        :value="assignments"
        lazy
        paginator
        dataKey="id"
        :first="lazyParams.first"
        :rows="lazyParams.rows"
        :totalRecords="totalRecords"
        :loading="loading"
        :rowsPerPageOptions="[10, 25, 50, 100]"
        paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
        currentPageReportTemplate="Showing {first} to {last} of {totalRecords} records"
        responsiveLayout="scroll"
        scrollable
        @page="onPage">
        <template #empty><div class="empty-state">No assignment history found.</div></template>
        <template #loading><div class="empty-state">Loading assignment history...</div></template>
        <Column header="#" style="min-width: 55px"
          ><template #body="{ index }">{{ lazyParams.first + index + 1 }}</template></Column
        >
        <Column header="Assignment ID" style="min-width: 145px"
          ><template #body="{ data }"
            ><strong class="assignment-id">{{ data.assignment_code || data.assignment_id || `ASG-${data.id}` }}</strong></template
          ></Column
        >
        <Column header="Caregiver" style="min-width: 180px"
          ><template #body="{ data }"
            ><div class="caregiver-cell">
              <strong>{{ caregiverName(data) }}</strong
              ><small>{{ caregiverCode(data) }}</small>
            </div></template
          ></Column
        >
        <Column header="Role" style="min-width: 120px"
          ><template #body="{ data }">{{ roleName(data) }}</template></Column
        >
        <Column header="From" style="min-width: 125px"
          ><template #body="{ data }">{{ formatDate(data.start_date || data.from_date) }}</template></Column
        >
        <Column header="To" style="min-width: 125px"
          ><template #body="{ data }">{{ formatDate(data.end_date || data.to_date) }}</template></Column
        >
        <Column header="Duty Hours" style="min-width: 105px"
          ><template #body="{ data }">{{ dutyHours(data) }}</template></Column
        >
        <Column header="Fee (₹)" style="min-width: 125px"
          ><template #body="{ data }">{{ feeLabel(data) }}</template></Column
        >
        <Column header="Total Amount (₹)" style="min-width: 145px"
          ><template #body="{ data }">{{ totalAmountLabel(data) }}</template></Column
        >
        <Column header="Status" style="min-width: 105px"
          ><template #body="{ data }"><Tag :value="statusLabel(data.status)" :severity="statusSeverity(data.status)" /></template
        ></Column>
        <Column header="Remarks" style="min-width: 150px"
          ><template #body="{ data }">{{ valueOrDash(data.notes || data.remarks) }}</template></Column
        >
        <Column header="Assigned Date" style="min-width: 135px"
          ><template #body="{ data }">{{ formatDate(data.assigned_date || data.created_at) }}</template></Column
        >
      </DataTable>
    </section>
  </div>
</template>

<style scoped>
.assignment-history-page {
  width: 100%;
  min-width: 0;
  color: #26384c;
}
.assignment-heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 15px;
  margin-bottom: 18px;
}
.assignment-heading h4 {
  margin: 0;
  font-size: 17px;
  font-weight: 600;
  color: #26384c;
}
.patient-subtitle {
  margin: 5px 0 0;
  color: #7b8794;
  font-size: 13px;
}
.assignment-count {
  flex-shrink: 0;
  padding: 5px 11px;
  border-radius: 6px;
  background: #e8e4ff;
  color: #6254a5;
  font-size: 12px;
  font-weight: 700;
}
.service-requirement-card {
  margin-bottom: 18px;
  overflow: hidden;
  border: 1px solid #e0e8f0;
  border-radius: 8px;
  background: #fff;
}
.service-card-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 15px;
  background: #f1f6fc;
  border-bottom: 1px solid #e0e8f0;
}
.service-card-heading h5 {
  margin: 0;
  font-size: 14px;
  font-weight: 700;
}
.service-details-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}
.service-detail {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
  padding: 11px 14px;
  border-bottom: 1px solid #edf1f5;
}
.service-detail span,
.service-description span {
  color: #7b8794;
  font-size: 11px;
}
.service-detail strong {
  color: #2d3d50;
  font-size: 12px;
  font-weight: 600;
  overflow-wrap: anywhere;
}
.service-description {
  padding: 11px 14px;
  border-top: 1px solid #edf1f5;
}
.service-description p {
  margin: 5px 0 0;
  color: #2d3d50;
  font-size: 12px;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
.current-caregiver-card {
  margin: 0 0 18px;
  border: 1px solid #e0e8f0;
  border-radius: 8px;
  overflow: hidden;
  background: #fff;
}
.current-caregiver-heading {
  padding: 10px 14px;
  background: #eff9f2;
  border-bottom: 1px solid #e0e8f0;
  font-size: 13px;
  font-weight: 700;
}
.current-caregiver-content {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  font-size: 12px;
}
.current-caregiver-content strong {
  color: #2d3d50;
}
.current-caregiver-content span {
  color: #687789;
}
.assignment-table-card {
  width: 100%;
  min-width: 0;
}
.assignment-id {
  color: #6254a5;
  font-weight: 700;
  white-space: nowrap;
}
.caregiver-cell {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.caregiver-cell strong {
  color: #2d3d50;
  font-size: 12px;
  font-weight: 600;
}
.caregiver-cell small {
  color: #8793a1;
  font-size: 11px;
}
.empty-state {
  padding: 25px 12px;
  color: #7b8794;
  text-align: center;
  font-size: 13px;
}
@media (max-width: 991px) {
  .service-details-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 575px) {
  .assignment-heading {
    flex-direction: column;
  }
  .service-details-grid {
    grid-template-columns: 1fr;
  }
}
</style>
