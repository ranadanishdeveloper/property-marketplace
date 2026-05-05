<template>
  <div class="org-wrapper">
    <div class="page-header">
      <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-subtitle">View Vendors, Sellers, and Buyers within your organization.</p>
      </div>
    </div>

    <n-card class="content-card" :bordered="false">
      <n-data-table 
        :bordered="false"
        :single-line="false"
        :columns="columns"
        :data="orgUsers"
        :loading="loading"
        :pagination="pagination"
      />
    </n-card>
  </div>
</template>

<script setup>
import { ref, onMounted, h } from 'vue';
import { NCard, NDataTable, NButton, NTag, useMessage } from 'naive-ui';
import axios from 'axios';

const message = useMessage();
const orgUsers = ref([]);
const loading = ref(false);

const columns = [
  { title: 'User Name', key: 'user.name' },
  { title: 'Email', key: 'user.email' },
  { title: 'Role', key: 'role', render(row) {
      let type = 'default';
      if(row.role === 'vendor') type = 'info';
      if(row.role === 'seller') type = 'success';
      if(row.role === 'buyer') type = 'warning';

      return h(NTag, {
        type: type,
        round: true,
        size: 'small'
      }, { default: () => row.role.toUpperCase() });
    }
  },
  { title: 'Added On', key: 'created_at', render(row) { return new Date(row.created_at).toLocaleDateString() } },
  {
    title: 'Action',
    key: 'actions',
    render() {
      return h(NButton, { size: 'small', tertiary: true, type: 'primary' }, { default: () => 'Manage' });
    }
  }
];

const pagination = { pageSize: 10 };

const fetchUsers = async () => {
    loading.value = true;
    try {
        const res = await axios.get('/api/org-users');
        orgUsers.value = res.data;
    } catch(e) {
        message.error('Failed to load organization users.');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    fetchUsers();
});
</script>
