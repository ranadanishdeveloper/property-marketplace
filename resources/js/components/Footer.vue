<template>
  <n-layout-footer class="site-footer">
    <div class="site-footer__inner">
      <div class="site-footer__brand">
        <div class="site-footer__logo">
          <n-icon size="20">
            <business-outline />
          </n-icon>
        </div>
        <div>
          <strong>WasilaConnect</strong>
          <p>
            A tenant-first platform for launching organization workspaces, onboarding marketplace members,
            and keeping navigation aligned with real organization availability.
          </p>
        </div>
      </div>

      <div class="site-footer__grid">
        <div class="site-footer__column">
          <h4>Start Here</h4>
          <button type="button" class="site-footer__link" @click="router.push('/signup')">Create Organization</button>
          <button type="button" class="site-footer__link" @click="router.push(loginPath)">Sign In</button>
          <button type="button" class="site-footer__link" @click="router.push('/admin/login')">Super Admin Login</button>
        </div>

        <div class="site-footer__column">
          <h4>Workspace</h4>
          <button type="button" class="site-footer__link" @click="openMarketplace">Marketplace</button>
          <button type="button" class="site-footer__link" @click="openWorkspace">Workspace</button>
          <span class="site-footer__hint">
            {{ hasOrganization ? 'Organization context detected.' : 'Create an organization to unlock workspace routes.' }}
          </span>
        </div>

        <div class="site-footer__column">
          <h4>Contact</h4>
          <a class="site-footer__link site-footer__link--anchor" href="mailto:info@wasilaconnect.com">info@wasilaconnect.com</a>
          <a class="site-footer__link site-footer__link--anchor" href="tel:+15551234567">+1 (555) 123-4567</a>
          <span class="site-footer__hint">Business onboarding, tenant rollout, and organization setup support.</span>
        </div>
      </div>

      <div class="site-footer__bottom">
        <span>Copyright {{ currentYear }} WasilaConnect</span>
        <span>Landing page mode respects organization availability before activating product navigation.</span>
      </div>
    </div>
  </n-layout-footer>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useMessage } from 'naive-ui';
import { BusinessOutline } from '@vicons/ionicons5';
import { getMarketplacePath, getOrganizationContext, getWorkspacePath, navigateToWorkspacePath } from '../utils/organizationContext';

const router = useRouter();
const route = useRoute();
const message = useMessage();
const currentYear = new Date().getFullYear();

const organizationContext = computed(() => getOrganizationContext(route));
const hasOrganization = computed(() => organizationContext.value.hasOrganization);
const loginPath = computed(() => (organizationContext.value.tenantSlug ? `/${organizationContext.value.tenantSlug}/login/user` : '/login'));

const openMarketplace = () => {
  if (!hasOrganization.value) {
    message.info('Create an organization first to unlock marketplace routes.');
    return;
  }

  router.push(getMarketplacePath(route));
};

const openWorkspace = () => {
  if (!hasOrganization.value) {
    message.info('Create an organization first to unlock workspace routes.');
    return;
  }

  navigateToWorkspacePath(getWorkspacePath(route), router);
};
</script>

<style scoped>
.site-footer {
  background:
    radial-gradient(circle at top left, rgba(15, 118, 110, 0.18), transparent 28%),
    linear-gradient(180deg, #0f172a 0%, #111827 100%);
  color: #cbd5e1;
  margin-top: auto;
}

.site-footer__inner {
  width: min(1180px, calc(100% - 40px));
  margin: 0 auto;
  padding: 54px 0 26px;
}

.site-footer__brand {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 18px;
  align-items: start;
  padding-bottom: 34px;
  border-bottom: 1px solid rgba(148, 163, 184, 0.14);
}

.site-footer__logo {
  width: 48px;
  height: 48px;
  border-radius: 16px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  background: linear-gradient(135deg, #0f766e 0%, #2563eb 100%);
}

.site-footer__brand strong {
  display: inline-block;
  margin-bottom: 10px;
  color: #ffffff;
  font-size: 1.1rem;
}

.site-footer__brand p {
  max-width: 720px;
  margin: 0;
  color: rgba(203, 213, 225, 0.82);
  line-height: 1.8;
}

.site-footer__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 28px;
  padding: 34px 0;
}

.site-footer__column {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.site-footer__column h4 {
  margin: 0 0 8px;
  color: #ffffff;
  font-size: 0.98rem;
}

.site-footer__link {
  width: fit-content;
  padding: 0;
  border: 0;
  background: transparent;
  color: #cbd5e1;
  cursor: pointer;
  font: inherit;
  text-decoration: none;
  transition: color 0.2s ease;
}

.site-footer__link:hover {
  color: #5eead4;
}

.site-footer__link--anchor {
  display: inline-flex;
}

.site-footer__hint {
  margin-top: 6px;
  color: rgba(148, 163, 184, 0.84);
  line-height: 1.7;
  font-size: 0.88rem;
}

.site-footer__bottom {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  padding-top: 24px;
  border-top: 1px solid rgba(148, 163, 184, 0.14);
  color: rgba(148, 163, 184, 0.84);
  font-size: 0.86rem;
}

@media (max-width: 860px) {
  .site-footer__grid,
  .site-footer__bottom {
    grid-template-columns: 1fr;
    flex-direction: column;
  }
}

@media (max-width: 640px) {
  .site-footer__inner {
    width: min(1180px, calc(100% - 28px));
    padding-top: 44px;
  }

  .site-footer__brand {
    grid-template-columns: 1fr;
  }
}
</style>
