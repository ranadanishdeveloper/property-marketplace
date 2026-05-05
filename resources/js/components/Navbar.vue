<template>
  <n-layout-header class="site-nav" :class="{ 'site-nav--scrolled': isScrolled }">
    <div class="site-nav__inner">
      <button class="site-nav__brand" type="button" @click="router.push(homePath)">
        <span class="site-nav__brand-mark">
          <n-icon size="20">
            <business-outline />
          </n-icon>
        </span>
        <span class="site-nav__brand-copy">
          <strong>WasilaConnect</strong>
          <small>Multi-tenant marketplace operations</small>
        </span>
      </button>

      <div class="site-nav__links">
        <template v-for="item in navItems" :key="item.key">
          <n-tooltip v-if="item.requiresOrganization && !hasOrganization" trigger="hover">
            <template #trigger>
              <n-button text class="site-nav__link site-nav__link--locked" @click="handleLockedClick">
                <span>{{ item.label }}</span>
                <n-icon size="14">
                  <lock-closed-outline />
                </n-icon>
              </n-button>
            </template>
            Create an organization to unlock this area.
          </n-tooltip>

          <n-button
            v-else
            text
            class="site-nav__link"
            :class="{ 'site-nav__link--active': isItemActive(item.key) }"
            @click="navigateToWorkspacePath(item.path, router)"
          >
            {{ item.label }}
          </n-button>
        </template>
      </div>

      <div class="site-nav__actions">
        <n-button v-if="!currentUser" quaternary class="site-nav__signin" @click="router.push(loginPath)">
          Sign In
        </n-button>

        <n-dropdown
          v-else
          trigger="click"
          :options="userMenuOptions"
          @select="handleUserMenuSelect"
        >
          <button class="site-nav__profile" type="button">
            <n-avatar round size="medium" class="site-nav__avatar">
              {{ userInitials }}
            </n-avatar>
            <span class="site-nav__profile-copy">
              <strong>{{ currentUser.name }}</strong>
              <small>{{ displayRole }}</small>
            </span>
            <n-icon size="14" class="site-nav__caret">
              <caret-down-outline />
            </n-icon>
          </button>
        </n-dropdown>

        <n-button type="primary" class="site-nav__cta" @click="openPrimaryAction">
          {{ primaryActionLabel }}
        </n-button>

        <n-button circle quaternary class="site-nav__mobile-toggle" @click="showMobileMenu = true">
          <template #icon>
            <n-icon>
              <menu-outline />
            </n-icon>
          </template>
        </n-button>
      </div>
    </div>
  </n-layout-header>

  <n-drawer v-model:show="showMobileMenu" placement="right" :width="300">
    <n-drawer-content closable>
      <template #header>
        <div class="site-nav__drawer-header">
          <strong>WasilaConnect</strong>
          <small>{{ hasOrganization ? 'Workspace unlocked' : 'Landing mode' }}</small>
        </div>
      </template>

      <div class="site-nav__drawer-links">
        <template v-for="item in navItems" :key="`mobile-${item.key}`">
          <button
            class="site-nav__drawer-link"
            :class="{ 'site-nav__drawer-link--locked': item.requiresOrganization && !hasOrganization }"
            type="button"
            @click="handleMobileItem(item)"
          >
            <span>{{ item.label }}</span>
            <small v-if="item.requiresOrganization && !hasOrganization">Create organization first</small>
          </button>
        </template>

        <div class="site-nav__drawer-actions">
          <n-button block secondary @click="navigateAndClose(loginPath)">
            {{ currentUser ? 'Switch Account' : 'Sign In' }}
          </n-button>
          <n-button block type="primary" @click="navigateAndClose(primaryActionPath)">
            {{ primaryActionLabel }}
          </n-button>
          <n-button v-if="currentUser" block quaternary @click="logout">
            Logout
          </n-button>
        </div>
      </div>
    </n-drawer-content>
  </n-drawer>
</template>

<script setup>
import { computed, h, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useMessage } from 'naive-ui';
import axios from 'axios';
import {
  BusinessOutline,
  CaretDownOutline,
  GridOutline,
  HomeOutline,
  LockClosedOutline,
  LogOutOutline,
  MenuOutline,
  PersonOutline,
  BriefcaseOutline,
} from '@vicons/ionicons5';
import {
  getHomePath,
  getMarketplacePath,
  getOrganizationContext,
  getRoleWorkspaceLabel,
  getTenantSlugFromRoute,
  getWorkspacePath,
  navigateToWorkspacePath,
} from '../utils/organizationContext';

const router = useRouter();
const route = useRoute();
const message = useMessage();

const currentUser = ref(null);
const isScrolled = ref(false);
const showMobileMenu = ref(false);

const currentUserRole = computed(() => currentUser.value?.tenant_role || currentUser.value?.role || null);

const syncUserState = async () => {
  const contextUser = getOrganizationContext(route).user;
  currentUser.value = contextUser;

  const token = localStorage.getItem('token');
  const activeTenantSlug = getOrganizationContext(route).tenantSlug;

  if (!token || !activeTenantSlug) {
    return;
  }

  try {
    const response = await fetch(`/${activeTenantSlug}/api/user`, {
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
        'X-Tenant-Slug': activeTenantSlug,
      },
      credentials: 'include',
    });

    if (!response.ok) {
      return;
    }

    const data = await response.json();
    const liveUser = data?.user || null;

    if (liveUser) {
      liveUser.tenant_id = liveUser.tenant_id || activeTenantSlug;
      currentUser.value = liveUser;
      localStorage.setItem('user', JSON.stringify(liveUser));
    }
  } catch (error) {
    console.error('Failed to sync navbar user state', error);
  }
};

const handleScroll = () => {
  isScrolled.value = window.scrollY > 16;
};

onMounted(() => {
  syncUserState();
  handleScroll();
  window.addEventListener('scroll', handleScroll);
  window.addEventListener('storage', syncUserState);
});

onBeforeUnmount(() => {
  window.removeEventListener('scroll', handleScroll);
  window.removeEventListener('storage', syncUserState);
});

watch(() => route.fullPath, () => {
  syncUserState();
});

const organizationContext = computed(() => getOrganizationContext(route));
const hasOrganization = computed(() => organizationContext.value.hasOrganization);
const tenantSlug = computed(() => organizationContext.value.tenantSlug);
const homePath = computed(() => getHomePath(route));
const marketplacePath = computed(() => getMarketplacePath(route));
const workspacePath = computed(() => getWorkspacePath(route));
const sellerDashboardPath = computed(() => (tenantSlug.value ? `/${tenantSlug.value}/seller/dashboard` : '/'));
const vendorDashboardPath = computed(() => (tenantSlug.value ? `/${tenantSlug.value}/vendor/dashboard` : '/'));
const loginPath = computed(() => (tenantSlug.value ? `/${tenantSlug.value}/login/user` : '/login'));
const primaryActionLabel = computed(() => (hasOrganization.value ? getRoleWorkspaceLabel({ ...currentUser.value, role: currentUserRole.value }) : 'Create Organization'));
const primaryActionPath = computed(() => (hasOrganization.value ? workspacePath.value : '/signup'));

const navItems = computed(() => [
  { key: 'home', label: 'Home', path: homePath.value, requiresOrganization: false },
  { key: 'marketplace', label: 'Marketplace', path: marketplacePath.value, requiresOrganization: true },
  { key: 'workspace', label: 'Workspace', path: workspacePath.value, requiresOrganization: true },
]);

const displayRole = computed(() => {
  const role = currentUserRole.value || 'guest';
  return role.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
});

const userInitials = computed(() => {
  const name = currentUser.value?.name || 'WasilaConnect';
  return name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join('');
});

const userPrimaryOption = computed(() => {
  if (currentUser.value?.is_super_admin || currentUserRole.value === 'super_admin') {
    return { label: 'Admin Dashboard', key: 'primary', icon: renderIcon(GridOutline) };
  }

  if (currentUserRole.value === 'seller') {
    return { label: 'My Properties', key: 'primary', icon: renderIcon(HomeOutline) };
  }

  if (currentUserRole.value === 'vendor') {
    return { label: 'Vendor Dashboard', key: 'primary', icon: renderIcon(BriefcaseOutline) };
  }

  if (currentUserRole.value === 'buyer') {
    return { label: 'Buyer Dashboard', key: 'primary', icon: renderIcon(PersonOutline) };
  }

  return { label: 'Open Workspace', key: 'primary', icon: renderIcon(PersonOutline) };
});

const userMenuOptions = computed(() => {
  const options = [];

  if (currentUserRole.value === 'seller') {
    options.push({
      label: 'Manage Properties',
      key: 'seller-properties',
      icon: renderIcon(HomeOutline),
    });
  } else if (currentUserRole.value === 'vendor') {
    options.push({
      label: 'Vendor Dashboard',
      key: 'vendor-dashboard',
      icon: renderIcon(BriefcaseOutline),
    });
  } else if (currentUserRole.value === 'buyer') {
    options.push({
      label: 'Buyer Dashboard',
      key: 'buyer-dashboard',
      icon: renderIcon(PersonOutline),
    });
  } else {
    options.push(userPrimaryOption.value);
  }

  options.push({
    label: 'Logout',
    key: 'logout',
    icon: renderIcon(LogOutOutline),
  });

  return options;
});

function renderIcon(icon) {
  return () => h('div', { class: 'site-nav__dropdown-icon' }, [h(icon)]);
}

const isItemActive = (key) => {
  if (key === 'home') {
    const tenantHomePath = tenantSlug.value ? `/${tenantSlug.value}` : '';
    return route.path === '/' || route.path === tenantHomePath;
  }

  if (key === 'marketplace') {
    return (
      (route.path.includes('/properties') && !route.path.includes('/seller/dashboard')) ||
      route.path.includes('/property/')
    );
  }

  if (key === 'workspace') {
    return (
      route.path.startsWith('/org') ||
      route.path.startsWith('/admin') ||
      route.path.startsWith('/user') ||
      route.path.includes('/seller/dashboard') ||
      route.path.includes('/vendor/dashboard') ||
      route.path.includes('/buyer/dashboard')
    );
  }

  return false;
};

const handleLockedClick = () => {
  message.info('Create an organization first to unlock marketplace navigation.');
};

const handleUserMenuSelect = (key) => {
  if (key === 'logout') {
    logout();
    return;
  }

  if (key === 'seller-properties') {
    navigateToWorkspacePath(sellerDashboardPath.value, router);
    return;
  }

  if (key === 'vendor-dashboard') {
    navigateToWorkspacePath(vendorDashboardPath.value, router);
    return;
  }

  if (key === 'buyer-dashboard') {
    navigateToWorkspacePath(workspacePath.value, router);
    return;
  }

  navigateToWorkspacePath(workspacePath.value, router);
};

const navigateAndClose = (path) => {
  showMobileMenu.value = false;
  navigateToWorkspacePath(path, router);
};

const openPrimaryAction = () => {
  navigateToWorkspacePath(primaryActionPath.value, router);
};

const handleMobileItem = (item) => {
  if (item.requiresOrganization && !hasOrganization.value) {
    handleLockedClick();
    return;
  }

  navigateAndClose(item.path);
};

const logout = async () => {
  try {
    await axios.post('/api/logout');
  } catch (error) {
    console.error('Logout error:', error);
  }

  localStorage.removeItem('user');
  localStorage.removeItem('token');
  currentUser.value = null;
  showMobileMenu.value = false;
  router.push(getTenantSlugFromRoute(route) ? `/${getTenantSlugFromRoute(route)}` : '/');
};
</script>

<style scoped>
.site-nav {
  position: sticky;
  top: 0;
  z-index: 1000;
  border-bottom: 1px solid rgba(15, 23, 42, 0.08);
  background: rgba(248, 250, 252, 0.82);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  transition: background-color 0.25s ease, box-shadow 0.25s ease;
}

.site-nav--scrolled {
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 18px 48px rgba(15, 23, 42, 0.08);
}

.site-nav__inner {
  max-width: 1320px;
  margin: 0 auto;
  min-height: 84px;
  padding: 0 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.site-nav__brand {
  border: 0;
  background: transparent;
  padding: 0;
  display: inline-flex;
  align-items: center;
  gap: 14px;
  cursor: pointer;
}

.site-nav__brand-mark {
  width: 44px;
  height: 44px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  background: linear-gradient(135deg, #0f766e 0%, #0f766e 20%, #2563eb 100%);
  box-shadow: 0 14px 30px rgba(15, 118, 110, 0.2);
}

.site-nav__brand-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.1;
}

.site-nav__brand-copy strong {
  color: #0f172a;
  font-size: 1rem;
  letter-spacing: -0.02em;
}

.site-nav__brand-copy small {
  color: #64748b;
  font-size: 0.72rem;
}

.site-nav__links {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-left: auto;
}

.site-nav__link {
  height: 40px;
  padding: 0 14px;
  border-radius: 999px;
  color: #475569;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.site-nav__link:hover {
  background: rgba(37, 99, 235, 0.08);
  color: #0f172a;
}

.site-nav__link--active {
  background: rgba(15, 118, 110, 0.1);
  color: #0f766e;
}

.site-nav__link--locked {
  color: #94a3b8;
}

.site-nav__actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.site-nav__signin {
  font-weight: 600;
  color: #334155;
}

.site-nav__cta {
  height: 44px;
  padding: 0 20px;
  border-radius: 999px;
  font-weight: 700;
  background: linear-gradient(135deg, #0f766e 0%, #2563eb 100%);
  border: 0;
  box-shadow: 0 18px 32px rgba(37, 99, 235, 0.18);
}

.site-nav__profile {
  border: 1px solid rgba(148, 163, 184, 0.22);
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.96), rgba(240, 249, 255, 0.96));
  border-radius: 999px;
  padding: 6px 10px 6px 6px;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.site-nav__profile:hover {
  transform: translateY(-1px);
  box-shadow: 0 14px 26px rgba(15, 23, 42, 0.08);
}

.site-nav__avatar {
  background: linear-gradient(135deg, #0f766e 0%, #1d4ed8 100%);
  color: #ffffff;
  font-weight: 700;
}

.site-nav__profile-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.1;
}

.site-nav__profile-copy strong {
  color: #0f172a;
  font-size: 0.88rem;
}

.site-nav__profile-copy small {
  color: #64748b;
  font-size: 0.7rem;
}

.site-nav__caret {
  color: #64748b;
}

.site-nav__mobile-toggle {
  display: none;
}

.site-nav__drawer-header {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.site-nav__drawer-header strong {
  color: #0f172a;
}

.site-nav__drawer-header small {
  color: #64748b;
}

.site-nav__drawer-links {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.site-nav__drawer-link {
  width: 100%;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: #ffffff;
  border-radius: 18px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
  cursor: pointer;
  color: #0f172a;
  font-weight: 600;
}

.site-nav__drawer-link small {
  color: #64748b;
  font-size: 0.76rem;
}

.site-nav__drawer-link--locked {
  background: #f8fafc;
  color: #64748b;
}

.site-nav__drawer-actions {
  display: grid;
  gap: 10px;
  margin-top: 14px;
}

@media (max-width: 1024px) {
  .site-nav__links,
  .site-nav__signin,
  .site-nav__profile {
    display: none;
  }

  .site-nav__mobile-toggle {
    display: inline-flex;
  }

  .site-nav__inner {
    min-height: 76px;
    padding: 0 18px;
  }
}

@media (max-width: 640px) {
  .site-nav__brand-copy small {
    display: none;
  }

  .site-nav__cta {
    padding: 0 16px;
  }
}
</style>
