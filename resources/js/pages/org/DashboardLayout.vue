<template>
  <n-layout has-sider class="org-layout" style="height: 100vh; width: 100vw;">
    <n-layout-sider
      bordered
      collapse-mode="width"
      :collapsed-width="72"
      :width="260"
      :collapsed="collapsed"
      show-trigger
      @collapse="collapsed = true"
      @expand="collapsed = false"
      class="org-sider"
    >
      <div class="logo-area" :class="{ 'collapsed': collapsed }">
        <h2 v-if="!collapsed" class="logo-text">Tenant<span>Panel</span></h2>
        <h2 v-else class="logo-text logo-icon">T</h2>
      </div>
      
      <div class="menu-container">
        <n-menu
          :collapsed="collapsed"
          :collapsed-width="72"
          :collapsed-icon-size="22"
          :options="menuOptions"
          :value="activeKey"
          @update:value="handleMenuClick"
          class="crm-menu"
        />
      </div>
      
    </n-layout-sider>
    
    <n-layout class="org-main">
      <n-layout-header bordered class="org-header">
        <div class="header-left">
          <span class="page-title">{{ pageTitle }}</span>
        </div>
        <div class="header-right">
           <div class="user-profile">
               <n-avatar round size="small" src="https://i.pravatar.cc/150?img=12"></n-avatar>
               <div class="user-info">
                   <span class="admin-name">{{ user?.name || 'Org Admin' }}</span>
                   <span class="org-name" v-if="organizationName">{{ organizationName }}</span>
               </div>
           </div>
           <n-button class="logout-btn" type="error" text @click="handleLogout">Logout</n-button>
        </div>
      </n-layout-header>
      
      <n-layout-content class="org-content" :native-scrollbar="false">
        <router-view />
      </n-layout-content>
    </n-layout>
  </n-layout>
</template>

<script setup>
import { ref, h, computed, onMounted } from 'vue';
import { NLayout, NLayoutSider, NLayoutHeader, NLayoutContent, NMenu, NButton, NIcon, NAvatar } from 'naive-ui';
import { useRouter, useRoute } from 'vue-router';
import axios from 'axios';
import {
  SpeedometerOutline,
  StorefrontOutline,
  PeopleOutline,
  HomeOutline,
  SettingsOutline
} from '@vicons/ionicons5';

const collapsed = ref(false);
const user = ref(null);
const organizationName = ref('');
const router = useRouter();
const route = useRoute();

function renderIcon (icon) {
  return () => h(NIcon, null, { default: () => h(icon) })
}

const tenantSlug = computed(() => route.params.tenant || user.value?.tenant_id || '');

const menuOptions = computed(() => [
  {
    label: 'Dashboard',
    key: `/${tenantSlug.value}/org/dashboard`,
    icon: renderIcon(SpeedometerOutline)
  },
  {
    label: 'Services (Vendors)',
    key: `/${tenantSlug.value}/org/services`,
    icon: renderIcon(StorefrontOutline)
  },
  {
    label: 'Properties (Sellers)',
    key: `/${tenantSlug.value}/org/properties`,
    icon: renderIcon(HomeOutline)
  },
  {
    label: 'Users',
    key: `/${tenantSlug.value}/org/users`,
    icon: renderIcon(PeopleOutline)
  },
  {
    label: 'Organization Settings',
    key: `/${tenantSlug.value}/org/settings`,
    icon: renderIcon(SettingsOutline)
  }
]);

const activeKey = computed(() => {
    return menuOptions.value.find(o => route.path.startsWith(o.key))?.key || (tenantSlug.value ? `/${tenantSlug.value}/org/dashboard` : '');
});

const pageTitle = computed(() => {
    const activeItem = menuOptions.value.find(o => o.key === activeKey.value);
    return activeItem ? activeItem.label : 'Organization Dashboard';
});

onMounted(async () => {
    try {
        const res = await axios.get('/api/user');

        const currentUser = res.data.user;
        if (!currentUser.organization_users || currentUser.organization_users.length === 0) {
             if (currentUser.is_super_admin) {
                 router.push('/admin/dashboard');
                 return;
             }
             router.push('/login');
             return;
        }
        
        user.value = currentUser;
        
        // Find the active organization for this user context
        if(currentUser.organization_users[0].organization) {
            organizationName.value = currentUser.organization_users[0].organization.name;
        }

    } catch (e) {
        router.push('/login');
    }
});

const handleLogout = async () => {
    try {
        await axios.post('/api/logout');
        localStorage.removeItem('user');
        router.push('/login');
    } catch(e) {
        console.error(e);
        localStorage.removeItem('user');
        router.push('/login');
    }
}

const handleMenuClick = (key) => {
    router.push(key);
}
</script>


