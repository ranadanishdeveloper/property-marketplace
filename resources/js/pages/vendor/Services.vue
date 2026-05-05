<template>
  <div class="vendor-services-page">
    <section class="hero">
      <div class="shell hero__grid">
        <div class="hero__copy">
          <span class="eyebrow">
            <n-icon size="16"><briefcase-outline /></n-icon>
            Vendor Workspace
          </span>
          <h1>Manage a polished service catalog for {{ workspaceLabel }}.</h1>
          <p>
            Publish services, update pricing, and keep your tenant marketplace current from one professional dashboard.
          </p>
          <div class="hero__actions">
            <n-button type="primary" size="large" class="primary-btn" @click="openAddModal">
              <template #icon><n-icon><add-outline /></n-icon></template>
              Add Service
            </n-button>
            <n-button size="large" secondary @click="statusFilter = 'active'">Show Active</n-button>
          </div>
          <div class="stats">
            <div v-for="item in stats" :key="item.label" class="stat-card">
              <strong>{{ item.value }}</strong>
              <span>{{ item.label }}</span>
            </div>
          </div>
        </div>

        <div class="hero__panel">
          <div class="panel-card">
            <h3>Service operations</h3>
            <div class="panel-list">
              <article v-for="item in highlights" :key="item.title" class="panel-item">
                <div class="panel-item__icon" :style="{ background: item.bg }">
                  <n-icon size="18" :color="item.color"><component :is="item.icon" /></n-icon>
                </div>
                <div>
                  <strong>{{ item.title }}</strong>
                  <p>{{ item.text }}</p>
                </div>
              </article>
            </div>
            <div class="panel-foot">
              <span>{{ tenantSlug || 'tenant' }}</span>
              <small>Active tenant route</small>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="shell content">
      <div class="toolbar">
        <div>
          <span class="toolbar__eyebrow">Service Inventory</span>
          <h2>All services in one workspace.</h2>
          <p>Search, filter, add, edit, and remove service listings without leaving the tenant dashboard.</p>
        </div>
        <div class="toolbar__controls">
          <n-input v-model:value="searchQuery" clearable class="search" placeholder="Search title or location">
            <template #prefix><n-icon><search-outline /></n-icon></template>
          </n-input>
          <n-select v-model:value="statusFilter" :options="statusOptions" class="filter" placeholder="Status" />
          <n-select v-model:value="categoryFilter" :options="categoryFilterOptions" class="filter" placeholder="Category" />
        </div>
      </div>

      <div class="table-card">
        <div class="table-card__header">
          <div>
            <h3>Service Portfolio</h3>
            <p>{{ filteredServices.length }} service{{ filteredServices.length === 1 ? '' : 's' }} in view</p>
          </div>
          <n-button type="primary" secondary @click="openAddModal">
            <template #icon><n-icon><add-outline /></n-icon></template>
            Add Service
          </n-button>
        </div>

        <div class="table-card__body">
          <n-data-table
            :columns="columns"
            :data="filteredServices"
            :loading="loading"
            :pagination="pagination"
            :bordered="false"
            :single-line="false"
          />
        </div>

        <div v-if="!loading && services.length === 0" class="empty-state">
          <div class="empty-state__icon"><n-icon size="42"><briefcase-outline /></n-icon></div>
          <h3>No services yet</h3>
          <p>Create your first service offering to appear in this tenant marketplace.</p>
          <n-button type="primary" @click="openAddModal">Create Service</n-button>
        </div>
      </div>
    </section>

    <n-modal
      v-model:show="showModal"
      preset="card"
      class="service-modal"
      :bordered="false"
      style="width: 780px; max-height: 92vh; border-radius: 28px;"
      :content-style="{ padding: '0 30px 30px 30px', maxHeight: '64vh', overflowY: 'auto' }"
      :header-style="{ padding: '30px 30px 20px 30px' }"
      :footer-style="{ padding: '18px 30px 28px 30px', borderTop: '1px solid #e2e8f0' }"
      :trap-focus="false"
      :block-scroll="false"
      @after-leave="resetModalState"
    >
      <template #header>
        <div class="modal-head">
          <div class="modal-head__icon">
            <n-icon size="28" color="#2563eb"><component :is="isEditing ? CreateOutline : AddOutline" /></n-icon>
          </div>
          <div>
            <h2>{{ isEditing ? 'Edit Service' : 'Create New Service' }}</h2>
            <p>{{ isEditing ? 'Refine your service details.' : 'Add a professional service listing for your marketplace.' }}</p>
          </div>
        </div>
      </template>

      <n-form ref="formRef" :model="formValue" :rules="rules" label-placement="top" size="large">
        <div class="form-section">
          <div class="form-section__title"><n-icon><list-outline /></n-icon><span>Service Details</span></div>
          <n-form-item label="Service Title" path="title">
            <n-input v-model:value="formValue.title" placeholder="e.g. Premium HVAC Maintenance Plan" />
          </n-form-item>
          <n-form-item label="Description" path="description">
            <n-input v-model:value="formValue.description" type="textarea" :autosize="{ minRows: 3, maxRows: 5 }" placeholder="Describe the service scope, quality, and deliverables." />
          </n-form-item>
        </div>

        <div class="form-grid">
          <div class="form-section">
            <div class="form-section__title"><n-icon><cash-outline /></n-icon><span>Pricing</span></div>
            <n-form-item label="Starting Price" path="price">
              <n-input-number v-model:value="formValue.price" :show-button="false" style="width: 100%" placeholder="0.00">
                <template #prefix>$</template>
              </n-input-number>
            </n-form-item>
            <n-form-item label="Status" path="status">
              <n-select v-model:value="formValue.status" :options="statusOptions" />
            </n-form-item>
          </div>

          <div class="form-section">
            <div class="form-section__title"><n-icon><layers-outline /></n-icon><span>Placement</span></div>
            <n-form-item label="Category" path="category_id">
              <n-select v-model:value="formValue.category_id" :options="categoryOptions" placeholder="Select category" />
            </n-form-item>
            <n-form-item label="Location" path="location">
              <n-input v-model:value="formValue.location" placeholder="e.g. Remote, City-wide, Karachi" />
            </n-form-item>
          </div>
        </div>

        <div class="form-section">
          <div class="form-section__title"><n-icon><link-outline /></n-icon><span>Proof & Media</span></div>
          <n-form-item label="Video / Portfolio URL" path="video_url">
            <n-input v-model:value="formValue.video_url" placeholder="https://youtube.com/... or portfolio link" />
          </n-form-item>
        </div>
      </n-form>

      <template #footer>
        <div class="modal-foot">
          <n-button strong secondary round size="large" @click="showModal = false">Cancel</n-button>
          <n-button type="primary" round size="large" class="primary-btn" :loading="submitting" @click="handleSubmit">
            <template #icon><n-icon><checkmark-outline /></n-icon></template>
            {{ isEditing ? 'Save Changes' : 'Publish Service' }}
          </n-button>
        </div>
      </template>
    </n-modal>
  </div>
</template>

<script setup>
import { computed, h, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useDialog, useMessage, NButton, NIcon, NSpace, NTag } from 'naive-ui';
import axios from 'axios';
import {
  AddOutline,
  BriefcaseOutline,
  CashOutline,
  CheckmarkCircleOutline,
  CheckmarkOutline,
  CreateOutline,
  FlashOutline,
  LayersOutline,
  LinkOutline,
  ListOutline,
  SearchOutline,
  TrashOutline,
} from '@vicons/ionicons5';

const route = useRoute();
const message = useMessage();
const dialog = useDialog();
const loading = ref(false);
const submitting = ref(false);
const showModal = ref(false);
const isEditing = ref(false);
const editingServiceId = ref(null);
const services = ref([]);
const categoryOptions = ref([]);
const formRef = ref(null);
const searchQuery = ref('');
const statusFilter = ref(null);
const categoryFilter = ref(null);

const tenantSlug = computed(() => route.path.split('/').filter(Boolean)[0] || '');
const workspaceLabel = computed(() => (tenantSlug.value || 'your tenant').split('-').filter(Boolean).map((p) => p.charAt(0).toUpperCase() + p.slice(1)).join(' '));
const buildTenantApiPath = (path) => {
  const normalizedPath = path.startsWith('/') ? path : `/${path}`;
  return tenantSlug.value ? `/${tenantSlug.value}${normalizedPath}` : normalizedPath;
};

const initialForm = () => ({ title: '', description: '', price: null, category_id: null, location: '', video_url: '', status: 'active' });
const formValue = ref(initialForm());

const rules = {
  title: { required: true, message: 'Please enter a service title', trigger: 'blur' },
  price: { required: true, type: 'number', message: 'Please enter a service price', trigger: 'blur' },
  category_id: { required: true, type: 'number', message: 'Please select a category', trigger: 'change' },
  location: { required: true, message: 'Please enter a location', trigger: 'blur' },
};

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

const categoryFilterOptions = computed(() => [{ label: 'All Categories', value: null }, ...categoryOptions.value]);
const activeCount = computed(() => services.value.filter((s) => s.status === 'active').length);
const avgPrice = computed(() => services.value.length ? Math.round(services.value.reduce((sum, s) => sum + Number(s.price || 0), 0) / services.value.length) : 0);
const categoryCount = computed(() => new Set(services.value.map((s) => s.category_id).filter(Boolean)).size);

const stats = computed(() => [
  { label: 'Total services', value: services.value.length },
  { label: 'Active services', value: activeCount.value },
  { label: 'Category coverage', value: categoryCount.value },
]);

const highlights = [
  { title: 'Professional catalog', text: 'Present services with stronger structure and cleaner pricing details.', icon: CheckmarkCircleOutline, color: '#0f766e', bg: 'linear-gradient(135deg, rgba(15,118,110,.16), rgba(45,212,191,.08))' },
  { title: 'Faster edits', text: 'Update service data quickly from a clearer management modal.', icon: CreateOutline, color: '#2563eb', bg: 'linear-gradient(135deg, rgba(37,99,235,.16), rgba(96,165,250,.08))' },
  { title: 'Live visibility', text: 'Track active services and service mix from one vendor dashboard.', icon: FlashOutline, color: '#7c3aed', bg: 'linear-gradient(135deg, rgba(124,58,237,.16), rgba(196,181,253,.08))' },
];

const filteredServices = computed(() => services.value.filter((service) => {
  const q = searchQuery.value?.toLowerCase() || '';
  const matchSearch = !q || service.title?.toLowerCase().includes(q) || service.location?.toLowerCase().includes(q);
  const matchStatus = !statusFilter.value || service.status === statusFilter.value;
  const matchCategory = !categoryFilter.value || Number(service.category_id) === Number(categoryFilter.value);
  return matchSearch && matchStatus && matchCategory;
}));

const pagination = { pageSize: 8, showSizePicker: true, pageSizes: [8, 12, 20] };

const getAuthConfig = () => {
  const user = JSON.parse(localStorage.getItem('user') || '{}');
  const token = localStorage.getItem('token') || user.token || '';
  const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  if (csrf) headers['X-CSRF-TOKEN'] = csrf;
  if (tenantSlug.value) headers['X-Tenant-Slug'] = tenantSlug.value;
  if (token) headers.Authorization = `Bearer ${token}`;
  return { headers, withCredentials: true };
};

const fetchServices = async () => {
  loading.value = true;
  try {
    const response = await axios.get(buildTenantApiPath('/api/vendor/services'), getAuthConfig());
    services.value = Array.isArray(response.data) ? response.data : response.data?.data || [];
  } catch (error) {
    console.error(error);
    message.error(error.response?.data?.message || 'Failed to load services');
  } finally {
    loading.value = false;
  }
};

const fetchCategories = async () => {
  try {
    const response = await axios.get(buildTenantApiPath('/api/service-categories'), getAuthConfig());
    categoryOptions.value = (response.data || []).map((category) => ({ label: category.name, value: category.id }));
  } catch (error) {
    console.error(error);
    message.error(error.response?.data?.message || 'Failed to load categories');
  }
};

const resetModalState = () => {
  isEditing.value = false;
  editingServiceId.value = null;
  formValue.value = initialForm();
};

const openAddModal = () => {
  resetModalState();
  showModal.value = true;
};

const openEditModal = (service) => {
  isEditing.value = true;
  editingServiceId.value = service.id;
  formValue.value = {
    title: service.title || '',
    description: service.description || '',
    price: Number(service.price),
    category_id: Number(service.category_id),
    location: service.location || '',
    video_url: service.video_url || '',
    status: service.status || 'active',
  };
  showModal.value = true;
};

const handleSubmit = () => {
  formRef.value?.validate(async (errors) => {
    if (errors) return;
    submitting.value = true;
    try {
      if (isEditing.value) {
        await axios.put(buildTenantApiPath(`/api/vendor/services/${editingServiceId.value}`), formValue.value, getAuthConfig());
        message.success('Service updated successfully');
      } else {
        await axios.post(buildTenantApiPath('/api/vendor/services'), formValue.value, getAuthConfig());
        message.success('Service created successfully');
      }
      showModal.value = false;
      await fetchServices();
    } catch (error) {
      console.error(error);
      message.error(error.response?.data?.message || 'Failed to save service');
    } finally {
      submitting.value = false;
    }
  });
};

const handleDelete = (id) => {
  dialog.warning({
    title: 'Delete service',
    content: 'This will permanently remove the service from your catalog.',
    positiveText: 'Delete',
    negativeText: 'Cancel',
    onPositiveClick: async () => {
      try {
        await axios.delete(buildTenantApiPath(`/api/vendor/services/${id}`), getAuthConfig());
        message.success('Service deleted successfully');
        await fetchServices();
      } catch (error) {
        console.error(error);
        message.error(error.response?.data?.message || 'Failed to delete service');
      }
    },
  });
};

const columns = [
  { title: 'Service', key: 'title', minWidth: 260, render: (row) => h('div', { class: 'service-row' }, [h('strong', { class: 'service-row__title' }, row.title), h('p', { class: 'service-row__desc' }, row.description || 'No description added yet.')]) },
  { title: 'Category', key: 'category', minWidth: 150, render: (row) => h('span', { class: 'service-chip' }, row.category?.name || 'Unassigned') },
  { title: 'Price', key: 'price', width: 120, render: (row) => h('span', { class: 'price-cell' }, `$${Number(row.price || 0).toLocaleString()}`) },
  { title: 'Location', key: 'location', minWidth: 170, render: (row) => h('span', { class: 'location-cell' }, row.location || 'Not specified') },
  { title: 'Status', key: 'status', width: 110, render: (row) => h(NTag, { type: row.status === 'active' ? 'success' : 'warning', round: true, size: 'small' }, { default: () => (row.status || 'inactive').replace(/\b\w/g, (c) => c.toUpperCase()) }) },
  { title: 'Actions', key: 'actions', width: 130, render: (row) => h(NSpace, { size: 'small' }, { default: () => [h(NButton, { size: 'small', quaternary: true, type: 'primary', round: true, onClick: () => openEditModal(row) }, { default: () => h(NIcon, { size: 16 }, { default: () => h(CreateOutline) }) }), h(NButton, { size: 'small', quaternary: true, type: 'error', round: true, onClick: () => handleDelete(row.id) }, { default: () => h(NIcon, { size: 16 }, { default: () => h(TrashOutline) }) })] }) },
];

onMounted(async () => {
  await Promise.all([fetchServices(), fetchCategories()]);
});
</script>

<style scoped>
.vendor-services-page{min-height:100vh;background:radial-gradient(circle at top left,rgba(37,99,235,.08),transparent 24%),radial-gradient(circle at bottom right,rgba(15,118,110,.08),transparent 28%),linear-gradient(180deg,#f8fafc 0%,#eef2ff 100%);color:#0f172a}
.shell{width:min(1200px,calc(100% - 40px));margin:0 auto}
.hero{padding:40px 0 28px}
.hero__grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(320px,.95fr);gap:28px}
.hero__copy{padding:36px;border-radius:32px;background:linear-gradient(135deg,rgba(15,23,42,.96) 0%,rgba(30,64,175,.92) 58%,rgba(15,118,110,.88) 100%);color:#e2e8f0;box-shadow:0 24px 60px rgba(15,23,42,.18)}
.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:999px;border:1px solid rgba(191,219,254,.18);background:rgba(255,255,255,.08);color:#bfdbfe;font-size:.82rem;font-weight:700}
.hero__copy h1{margin:18px 0 16px;font-size:clamp(2.4rem,4vw,4rem);line-height:1;letter-spacing:-.05em;color:#fff}
.hero__copy p{margin:0;line-height:1.8;color:rgba(226,232,240,.82)}
.hero__actions{display:flex;flex-wrap:wrap;gap:14px;margin-top:28px}
.primary-btn{border:0;background:linear-gradient(135deg,#2563eb 0%,#0f766e 100%);box-shadow:0 18px 36px rgba(37,99,235,.22)}
.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:34px}
.stat-card{padding:18px;border-radius:22px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.08)}
.stat-card strong{display:block;font-size:1.28rem;color:#fff}
.stat-card span{color:rgba(226,232,240,.78);font-size:.88rem}
.panel-card{padding:28px;border-radius:32px;background:linear-gradient(180deg,#fff 0%,#eff6ff 100%);border:1px solid rgba(148,163,184,.16);box-shadow:0 24px 54px rgba(15,23,42,.08)}
.panel-card h3{margin:0 0 18px}
.panel-list{display:grid;gap:14px}
.panel-item{display:grid;grid-template-columns:auto 1fr;gap:14px;padding:16px;border-radius:20px;background:#fff;border:1px solid rgba(226,232,240,.9)}
.panel-item__icon{width:48px;height:48px;border-radius:16px;display:inline-flex;align-items:center;justify-content:center}
.panel-item p{margin:6px 0 0;color:#64748b;line-height:1.7}
.panel-foot{margin-top:18px;padding-top:18px;border-top:1px solid rgba(226,232,240,.9);display:flex;justify-content:space-between;color:#64748b}
.panel-foot span{font-weight:700;color:#0f172a}
.content{padding-bottom:40px}
.toolbar{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:22px;padding:30px;border-radius:30px;background:rgba(255,255,255,.76);border:1px solid rgba(148,163,184,.14);box-shadow:0 20px 44px rgba(15,23,42,.07)}
.toolbar__eyebrow{color:#2563eb;font-size:.82rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em}
.toolbar h2{margin:10px 0;font-size:2rem;line-height:1.05;letter-spacing:-.04em}
.toolbar p{margin:0;color:#64748b;line-height:1.7;max-width:560px}
.toolbar__controls{display:flex;flex-wrap:wrap;align-items:center;gap:12px;justify-content:flex-end}
.search{width:280px}.filter{width:180px}
.table-card{margin-top:22px;padding:0 22px 22px;border-radius:30px;background:rgba(255,255,255,.76);border:1px solid rgba(148,163,184,.14);box-shadow:0 20px 44px rgba(15,23,42,.07)}
.table-card__header{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:22px 8px 18px}
.table-card__header h3{margin:0 0 4px}.table-card__header p{margin:0;color:#64748b}
.table-card__body{padding:10px;border-radius:24px;background:linear-gradient(180deg,#fff 0%,#f8fafc 100%);border:1px solid rgba(226,232,240,.9)}
.service-row{display:flex;flex-direction:column;gap:6px;padding:4px 0}.service-row__title{color:#0f172a}.service-row__desc{margin:0;color:#64748b;line-height:1.6;font-size:.88rem}
.service-chip{display:inline-flex;padding:6px 10px;border-radius:999px;background:rgba(37,99,235,.08);color:#2563eb;font-size:.8rem;font-weight:700}
.price-cell{font-weight:700;color:#0f766e}.location-cell{color:#475569}
.empty-state{text-align:center;padding:62px 24px 54px}.empty-state__icon{display:inline-flex;align-items:center;justify-content:center;width:84px;height:84px;border-radius:24px;background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(15,118,110,.12));color:#2563eb;margin-bottom:20px}
.empty-state h3{margin:0 0 10px;font-size:1.3rem}.empty-state p{margin:0 0 24px;color:#64748b;line-height:1.8}
.service-modal :deep(.n-card){border-radius:28px;box-shadow:0 24px 60px rgba(15,23,42,.18)}
.modal-head{display:grid;grid-template-columns:auto 1fr;gap:18px;align-items:center}.modal-head__icon{width:68px;height:68px;border-radius:22px;display:inline-flex;align-items:center;justify-content:center;background:linear-gradient(135deg,rgba(37,99,235,.14),rgba(15,118,110,.12))}
.modal-head h2{margin:0 0 6px;font-size:1.5rem;color:#0f172a}.modal-head p{margin:0;color:#64748b;line-height:1.7}
.form-section{margin-bottom:28px}.form-section:last-child{margin-bottom:0}
.form-section__title{display:flex;align-items:center;gap:10px;margin-bottom:16px;color:#334155;font-size:.9rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.modal-foot{display:flex;justify-content:flex-end;gap:12px}
@media (max-width:1080px){.hero__grid,.toolbar{grid-template-columns:1fr}.toolbar__controls{justify-content:flex-start}}
@media (max-width:820px){.shell{width:min(1200px,calc(100% - 28px))}.stats,.form-grid{grid-template-columns:1fr}.table-card__header{flex-direction:column;align-items:flex-start}}
@media (max-width:640px){.hero__copy,.panel-card,.toolbar,.table-card{border-radius:24px;padding-left:20px;padding-right:20px}.search,.filter,.hero__actions :deep(button),.modal-foot :deep(button){width:100%}.hero__actions,.toolbar__controls,.modal-foot{flex-direction:column}}
</style>
