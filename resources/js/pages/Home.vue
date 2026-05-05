<template>
  <div class="landing-shell">
    <template v-if="isTenantContext">
      <section class="portal-hero">
        <div class="portal-hero__glow portal-hero__glow--left"></div>
        <div class="portal-hero__glow portal-hero__glow--right"></div>

        <div class="landing-container portal-hero__content">
          <div class="portal-hero__copy">
            <span class="landing-eyebrow">
              <n-icon size="16">
                <storefront-outline />
              </n-icon>
              {{ tenantDisplayName }} workspace
            </span>
            <h1>Enter a branded marketplace built for your organization.</h1>
            <p>
              Access listings, services, and team workflows inside {{ tenantDisplayName }}.
              Buyers, sellers, and vendors all work from one tenant-powered experience.
            </p>

            <div class="landing-actions">
              <n-button type="primary" size="large" class="landing-button landing-button--primary" @click="handleTenantPrimaryAction">
                {{ tenantPrimaryLabel }}
              </n-button>
              <n-button size="large" secondary class="landing-button landing-button--secondary" @click="router.push(tenantSecondaryPath)">
                {{ tenantSecondaryLabel }}
              </n-button>
              <n-button v-if="isLoggedIn" size="large" quaternary class="landing-button" @click="handleLogout">
                Logout
              </n-button>
            </div>

            <div class="landing-stats">
              <div v-for="item in tenantStats" :key="item.label" class="landing-stat">
                <strong>{{ item.value }}</strong>
                <span>{{ item.label }}</span>
              </div>
            </div>
          </div>

          <div class="portal-hero__panel">
            <div class="portal-panel">
              <div class="portal-panel__header">
                <span class="portal-panel__dot"></span>
                <strong>Tenant access points</strong>
              </div>

              <div class="portal-panel__stack">
                <div v-for="card in tenantRoleCards" :key="card.title" class="portal-card">
                  <div class="portal-card__icon" :style="{ background: card.background }">
                    <n-icon size="20" :color="card.color">
                      <component :is="card.icon" />
                    </n-icon>
                  </div>
                  <div class="portal-card__copy">
                    <strong>{{ card.title }}</strong>
                    <p>{{ card.description }}</p>
                  </div>
                </div>
              </div>

              <div class="portal-panel__footer">
                <span>{{ tenantSlug }}</span>
                <small>Active organization route</small>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section v-if="sellerWorkspaceVisible" class="landing-section landing-section--plain seller-management">
        <div class="landing-container">
          <div class="section-heading section-heading--left section-heading--compact">
            <span class="section-heading__eyebrow">Seller Property Management</span>
            <h2>Your property management section is now directly visible from the seller workspace.</h2>
            <p>Add listings, update property information, and review your current portfolio from one place.</p>
          </div>

          <div class="feature-grid feature-grid--three">
            <article v-for="item in sellerManagementCards" :key="item.title" class="feature-card feature-card--elevated">
              <div class="feature-card__icon" :style="{ background: item.background }">
                <n-icon size="24" :color="item.color">
                  <component :is="item.icon" />
                </n-icon>
              </div>
              <h3>{{ item.title }}</h3>
              <p>{{ item.description }}</p>
            </article>
          </div>

          <div class="landing-actions seller-management__actions">
            <n-button type="primary" size="large" class="landing-button landing-button--primary" @click="navigateToWorkspacePath(sellerWorkspacePath, router)">
              Open Property Management
            </n-button>
            <n-button size="large" secondary class="landing-button landing-button--secondary" @click="router.push(marketplacePath)">
              View Public Listings
            </n-button>
          </div>
        </div>
      </section>

      <section class="landing-section landing-section--plain">
        <div class="landing-container">
          <div class="section-heading">
            <span class="section-heading__eyebrow">Built for every tenant role</span>
            <h2>Keep marketplace activity organized from entry to execution.</h2>
            <p>Each member type lands in a guided flow that matches how they work inside the organization.</p>
          </div>

          <div class="feature-grid feature-grid--three">
            <article v-for="item in tenantExperienceCards" :key="item.title" class="feature-card">
              <div class="feature-card__icon" :style="{ background: item.background }">
                <n-icon size="22" :color="item.color">
                  <component :is="item.icon" />
                </n-icon>
              </div>
              <h3>{{ item.title }}</h3>
              <p>{{ item.description }}</p>
            </article>
          </div>
        </div>
      </section>
    </template>

    <template v-else>
      <section class="landing-hero">
        <div class="landing-hero__grid landing-container">
          <div class="landing-hero__copy">
            <span class="landing-eyebrow">
              <n-icon size="16">
                <business-outline />
              </n-icon>
              Main application landing page
            </span>
            <h1>Launch your own marketplace organization from one professional control center.</h1>
            <p>
              WasilaConnect helps organizations create a branded tenant, onboard teams,
              and manage property and service operations across buyers, sellers, and vendors.
            </p>

            <div class="landing-actions">
              <n-button type="primary" size="large" class="landing-button landing-button--primary" @click="router.push(primaryActionPath)">
                {{ primaryActionLabel }}
              </n-button>
              <n-button size="large" secondary class="landing-button landing-button--secondary" @click="router.push('/login')">
                Sign In
              </n-button>
            </div>

            <div class="landing-proof">
              <div v-for="item in platformProof" :key="item.label" class="landing-proof__item">
                <strong>{{ item.value }}</strong>
                <span>{{ item.label }}</span>
              </div>
            </div>
          </div>

          <div class="landing-hero__panel">
            <div class="hero-panel">
              <div class="hero-panel__rail">
                <span class="hero-panel__status">Ready to launch</span>
                <strong>Organization rollout</strong>
              </div>

              <div class="hero-panel__stack">
                <div v-for="step in heroSteps" :key="step.title" class="hero-step">
                  <span class="hero-step__index">{{ step.index }}</span>
                  <div class="hero-step__copy">
                    <strong>{{ step.title }}</strong>
                    <p>{{ step.description }}</p>
                  </div>
                </div>
              </div>

              <div class="hero-panel__summary">
                <div class="hero-panel__metric">
                  <strong>1 tenant</strong>
                  <span>starts free</span>
                </div>
                <div class="hero-panel__metric">
                  <strong>3 roles</strong>
                  <span>buyers, sellers, vendors</span>
                </div>
                <div class="hero-panel__metric">
                  <strong>1 login</strong>
                  <span>for central admins</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="landing-strip">
        <div class="landing-container landing-strip__grid">
          <div v-for="item in operatingPrinciples" :key="item.title" class="landing-strip__item">
            <strong>{{ item.title }}</strong>
            <span>{{ item.description }}</span>
          </div>
        </div>
      </section>

      <section class="landing-section">
        <div class="landing-container">
          <div class="section-heading">
            <span class="section-heading__eyebrow">Designed around your actual operating model</span>
            <h2>Everything starts with organization creation, then the platform opens up.</h2>
            <p>
              The landing page now guides teams into the right first action instead of exposing tenant navigation before a workspace exists.
            </p>
          </div>

          <div class="feature-grid feature-grid--three">
            <article v-for="item in audienceCards" :key="item.title" class="feature-card feature-card--elevated">
              <div class="feature-card__icon" :style="{ background: item.background }">
                <n-icon size="24" :color="item.color">
                  <component :is="item.icon" />
                </n-icon>
              </div>
              <h3>{{ item.title }}</h3>
              <p>{{ item.description }}</p>
              <span class="feature-card__tag">{{ item.tag }}</span>
            </article>
          </div>
        </div>
      </section>

      <section class="landing-section landing-section--muted">
        <div class="landing-container">
          <div class="section-heading section-heading--compact">
            <span class="section-heading__eyebrow">Launch sequence</span>
            <h2>From signup to tenant activation in three steps.</h2>
          </div>

          <div class="timeline-grid">
            <article v-for="item in launchSequence" :key="item.step" class="timeline-card">
              <span class="timeline-card__step">{{ item.step }}</span>
              <h3>{{ item.title }}</h3>
              <p>{{ item.description }}</p>
            </article>
          </div>
        </div>
      </section>

      <section class="landing-section">
        <div class="landing-container capabilities-layout">
          <div class="section-heading section-heading--left">
            <span class="section-heading__eyebrow">What your team unlocks</span>
            <h2>Operational clarity across listings, services, users, and tenant access.</h2>
            <p>
              Once the organization exists, the navbar shifts from landing mode into active workspace navigation,
              so users only see live product routes when the platform is actually ready.
            </p>
          </div>

          <div class="feature-grid feature-grid--two">
            <article v-for="item in capabilityCards" :key="item.title" class="capability-card">
              <div class="capability-card__icon">
                <n-icon size="22" :color="item.color">
                  <component :is="item.icon" />
                </n-icon>
              </div>
              <div>
                <h3>{{ item.title }}</h3>
                <p>{{ item.description }}</p>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section class="landing-cta">
        <div class="landing-container landing-cta__panel">
          <div>
            <span class="section-heading__eyebrow">Start from the right first step</span>
            <h2>Create your organization and activate the rest of the application.</h2>
            <p>The public landing page stays focused until a real tenant exists. After that, marketplace and workspace navigation unlock automatically.</p>
          </div>

          <div class="landing-actions landing-actions--compact">
            <n-button type="primary" size="large" class="landing-button landing-button--primary" @click="router.push('/signup')">
              Create Organization
            </n-button>
            <n-button size="large" secondary class="landing-button landing-button--secondary" @click="router.push('/login')">
              Organization Login
            </n-button>
          </div>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useMessage } from 'naive-ui';
import axios from 'axios';
import {
  ArrowForwardOutline,
  BarChartOutline,
  BriefcaseOutline,
  BusinessOutline,
  CheckmarkCircleOutline,
  CreateOutline,
  GridOutline,
  HomeOutline,
  LayersOutline,
  PeopleOutline,
  PersonAddOutline,
  PencilOutline,
  LogInOutline,
  ReaderOutline,
  ShieldCheckmarkOutline,
  StorefrontOutline,
} from '@vicons/ionicons5';
import {
  getMarketplacePath,
  getOrganizationContext,
  getRoleWorkspaceLabel,
  getTenantSlugFromRoute,
  navigateToWorkspacePath,
  getWorkspacePathForUser,
  getWorkspacePath,
} from '../utils/organizationContext';

const route = useRoute();
const router = useRouter();
const message = useMessage();

const currentUser = ref(null);

const syncUserState = () => {
  currentUser.value = getOrganizationContext(route).user;
};

onMounted(syncUserState);
watch(() => route.fullPath, syncUserState);

const tenantSlug = computed(() => getTenantSlugFromRoute(route));
const isTenantContext = computed(() => route.meta.isTenantRoute && Boolean(tenantSlug.value));
const isLoggedIn = computed(() => Boolean(currentUser.value));
const workspacePath = computed(() => getWorkspacePath(route));
const marketplacePath = computed(() => getMarketplacePath(route));
const sellerWorkspaceVisible = computed(() => currentUser.value?.role === 'seller' && Boolean(tenantSlug.value));
const sellerWorkspacePath = computed(() => getWorkspacePathForUser({ role: 'seller' }, tenantSlug.value));
const primaryActionLabel = computed(() => (getOrganizationContext(route).hasOrganization ? 'Open Workspace' : 'Create Organization'));
const primaryActionPath = computed(() => (getOrganizationContext(route).hasOrganization ? workspacePath.value : '/signup'));

const tenantDisplayName = computed(() =>
  tenantSlug.value
    .split('-')
    .filter(Boolean)
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join(' ')
);

const tenantPrimaryLabel = computed(() => {
  if (!isLoggedIn.value) {
    return 'Sign In to Organization';
  }

  return getRoleWorkspaceLabel(currentUser.value);
});

const tenantPrimaryPath = computed(() => {
  if (!isLoggedIn.value) {
    return `/${tenantSlug.value}/login/user`;
  }

  return getWorkspacePathForUser(currentUser.value, tenantSlug.value);
});

const tenantSecondaryLabel = computed(() => {
  if (!isLoggedIn.value) {
    return 'Create Member Account';
  }

  return 'Browse Listings';
});

const tenantSecondaryPath = computed(() => {
  if (!isLoggedIn.value) {
    return `/${tenantSlug.value}/signup/user`;
  }

  return marketplacePath.value;
});

const platformProof = [
  { value: '1', label: 'central landing page' },
  { value: 'Up to 10', label: 'organizations per owner' },
  { value: '3', label: 'tenant user role flows' },
];

const heroSteps = [
  {
    index: '01',
    title: 'Create the organization',
    description: 'Start from signup and provision a branded tenant with its own workspace.',
  },
  {
    index: '02',
    title: 'Verify and onboard',
    description: 'Confirm the owner account, then open the organization dashboard.',
  },
  {
    index: '03',
    title: 'Activate the marketplace',
    description: 'Invite members and unlock properties, services, and tenant access paths.',
  },
];

const operatingPrinciples = [
  {
    title: 'Tenant-first navigation',
    description: 'Public navigation stays locked until the organization exists.',
  },
  {
    title: 'Role-based entry',
    description: 'Owners, sellers, vendors, and buyers land in the right workspace.',
  },
  {
    title: 'Professional launch flow',
    description: 'The homepage now acts as a product landing page instead of a raw listing screen.',
  },
];

const audienceCards = [
  {
    title: 'Organization Admins',
    description: 'Stand up a tenant, manage packages, and control the workspace from a central admin flow.',
    tag: 'Central owner journey',
    icon: BusinessOutline,
    color: '#0f766e',
    background: 'linear-gradient(135deg, rgba(15,118,110,0.14), rgba(45,212,191,0.08))',
  },
  {
    title: 'Vendors and Sellers',
    description: 'Operate services and property inventory inside a tenant-specific marketplace experience.',
    tag: 'Tenant operations',
    icon: StorefrontOutline,
    color: '#2563eb',
    background: 'linear-gradient(135deg, rgba(37,99,235,0.14), rgba(96,165,250,0.08))',
  },
  {
    title: 'Marketplace Buyers',
    description: 'Browse only after the organization is active, so the public shell never points to incomplete flows.',
    tag: 'Controlled activation',
    icon: PeopleOutline,
    color: '#7c3aed',
    background: 'linear-gradient(135deg, rgba(124,58,237,0.14), rgba(196,181,253,0.08))',
  },
];

const launchSequence = [
  {
    step: 'Step 1',
    title: 'Create an owner account',
    description: 'The root landing page now funnels the first action directly into organization creation.',
  },
  {
    step: 'Step 2',
    title: 'Provision the tenant',
    description: 'Tenant records, packages, and branded access routes are created during signup.',
  },
  {
    step: 'Step 3',
    title: 'Unlock the product shell',
    description: 'Navbar actions become live only when the organization context is available.',
  },
];

const capabilityCards = [
  {
    title: 'Workspace routing that matches user role',
    description: 'Admins open organization dashboards, while seller and vendor users land in their own operational areas.',
    icon: GridOutline,
    color: '#0f766e',
  },
  {
    title: 'Tenant-specific marketplace paths',
    description: 'Property browsing routes follow the active tenant so listings stay tied to the correct organization.',
    icon: HomeOutline,
    color: '#2563eb',
  },
  {
    title: 'Safer public navigation',
    description: 'Guests do not hit unfinished product routes from the navbar before a real organization has been created.',
    icon: ShieldCheckmarkOutline,
    color: '#7c3aed',
  },
  {
    title: 'Single launch narrative',
    description: 'The application now opens with a clearer story: create, verify, onboard, then operate.',
    icon: BarChartOutline,
    color: '#d97706',
  },
];

const tenantStats = [
  { value: 'Buyer', label: 'discovery flow' },
  { value: 'Seller', label: 'listing flow' },
  { value: 'Vendor', label: 'service flow' },
];

const tenantRoleCards = [
  {
    title: 'Member login',
    description: 'Secure entry for tenant users with role-based redirects after authentication.',
    icon: LogInOutline,
    color: '#0f766e',
    background: 'linear-gradient(135deg, rgba(15,118,110,0.14), rgba(45,212,191,0.08))',
  },
  {
    title: 'New member signup',
    description: 'Onboard marketplace users directly into the organization once the tenant exists.',
    icon: PersonAddOutline,
    color: '#2563eb',
    background: 'linear-gradient(135deg, rgba(37,99,235,0.14), rgba(96,165,250,0.08))',
  },
  {
    title: 'Live marketplace browsing',
    description: 'Listings and service discovery stay connected to this tenant route.',
    icon: ArrowForwardOutline,
    color: '#7c3aed',
    background: 'linear-gradient(135deg, rgba(124,58,237,0.14), rgba(196,181,253,0.08))',
  },
];

const tenantExperienceCards = [
  {
    title: 'Buyers discover faster',
    description: 'Browse the tenant catalog with a route structure that already knows the active organization.',
    icon: LayersOutline,
    color: '#2563eb',
    background: 'linear-gradient(135deg, rgba(37,99,235,0.14), rgba(96,165,250,0.08))',
  },
  {
    title: 'Sellers manage inventory',
    description: 'Property workflows stay close to the tenant marketplace instead of floating in a disconnected public shell.',
    icon: HomeOutline,
    color: '#0f766e',
    background: 'linear-gradient(135deg, rgba(15,118,110,0.14), rgba(45,212,191,0.08))',
  },
  {
    title: 'Vendors operate services',
    description: 'Service teams can move from tenant access into their own execution workspace without friction.',
    icon: BriefcaseOutline,
    color: '#7c3aed',
    background: 'linear-gradient(135deg, rgba(124,58,237,0.14), rgba(196,181,253,0.08))',
  },
];

const sellerManagementCards = [
  {
    title: 'Add Properties',
    description: 'Create new listings with pricing, location, details, and images from the seller workspace.',
    icon: CreateOutline,
    color: '#0f766e',
    background: 'linear-gradient(135deg, rgba(15,118,110,0.14), rgba(45,212,191,0.08))',
  },
  {
    title: 'Edit Listings',
    description: 'Update property descriptions, pricing, and listing details whenever inventory changes.',
    icon: PencilOutline,
    color: '#2563eb',
    background: 'linear-gradient(135deg, rgba(37,99,235,0.14), rgba(96,165,250,0.08))',
  },
  {
    title: 'View Portfolio',
    description: 'Review all your active and inactive properties in one management table built for sellers.',
    icon: ReaderOutline,
    color: '#7c3aed',
    background: 'linear-gradient(135deg, rgba(124,58,237,0.14), rgba(196,181,253,0.08))',
  },
];

const handleTenantPrimaryAction = () => {
  navigateToWorkspacePath(tenantPrimaryPath.value, router);
};

const handleLogout = async () => {
  try {
    await axios.post('/api/logout');
  } catch (error) {
    console.error('Logout error:', error);
  }

  localStorage.removeItem('user');
  localStorage.removeItem('token');
  currentUser.value = null;
  message.success('Logged out successfully.');
  router.push('/');
};
</script>

<style scoped>
.landing-shell {
  background:
    radial-gradient(circle at top, rgba(37, 99, 235, 0.08), transparent 30%),
    linear-gradient(180deg, #f8fafc 0%, #ffffff 28%, #f8fafc 100%);
  color: #0f172a;
}

.landing-container {
  width: min(1180px, calc(100% - 40px));
  margin: 0 auto;
}

.landing-eyebrow,
.section-heading__eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 999px;
  border: 1px solid rgba(15, 118, 110, 0.16);
  background: rgba(255, 255, 255, 0.7);
  color: #0f766e;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.landing-hero,
.portal-hero {
  position: relative;
  overflow: hidden;
  padding: 72px 0 88px;
}

.landing-hero__grid,
.portal-hero__content {
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr);
  gap: 32px;
  align-items: center;
}

.landing-hero__copy h1,
.portal-hero__copy h1 {
  margin: 18px 0 16px;
  font-size: clamp(2.65rem, 5vw, 4.8rem);
  line-height: 0.98;
  letter-spacing: -0.05em;
}

.landing-hero__copy p,
.portal-hero__copy p {
  max-width: 660px;
  margin: 0;
  color: #475569;
  font-size: 1.08rem;
  line-height: 1.8;
}

.landing-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  margin-top: 30px;
}

.landing-actions--compact {
  margin-top: 0;
  justify-content: flex-end;
}

.landing-button {
  min-width: 180px;
  height: 50px;
  border-radius: 999px;
  font-weight: 700;
}

.landing-button--primary {
  border: 0;
  background: linear-gradient(135deg, #0f766e 0%, #2563eb 100%);
  box-shadow: 0 18px 38px rgba(37, 99, 235, 0.2);
}

.landing-button--secondary {
  border-color: rgba(37, 99, 235, 0.14);
}

.landing-proof,
.landing-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin-top: 34px;
}

.landing-proof__item,
.landing-stat {
  padding: 16px 18px;
  border-radius: 22px;
  background: rgba(255, 255, 255, 0.78);
  border: 1px solid rgba(148, 163, 184, 0.16);
  box-shadow: 0 14px 36px rgba(15, 23, 42, 0.05);
}

.landing-proof__item strong,
.landing-stat strong {
  display: block;
  font-size: 1.35rem;
  color: #0f172a;
}

.landing-proof__item span,
.landing-stat span {
  color: #64748b;
  font-size: 0.9rem;
}

.hero-panel,
.portal-panel {
  position: relative;
  padding: 28px;
  border-radius: 30px;
  background: linear-gradient(180deg, rgba(15, 23, 42, 0.96), rgba(15, 23, 42, 0.88));
  color: #e2e8f0;
  box-shadow: 0 30px 70px rgba(15, 23, 42, 0.24);
  overflow: hidden;
}

.hero-panel::before,
.portal-panel::before {
  content: '';
  position: absolute;
  inset: auto -10% 60% auto;
  width: 220px;
  height: 220px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(45, 212, 191, 0.22), transparent 70%);
}

.hero-panel__rail,
.portal-panel__header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 24px;
}

.hero-panel__status {
  padding: 7px 10px;
  border-radius: 999px;
  background: rgba(45, 212, 191, 0.14);
  color: #5eead4;
  font-size: 0.78rem;
  font-weight: 700;
}

.hero-panel__stack,
.portal-panel__stack {
  display: grid;
  gap: 14px;
}

.hero-step,
.portal-card {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 14px;
  align-items: flex-start;
  padding: 16px;
  border-radius: 20px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.08);
}

.hero-step__index {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #5eead4;
  background: rgba(45, 212, 191, 0.12);
  font-weight: 800;
  letter-spacing: 0.08em;
}

.hero-step__copy strong,
.portal-card__copy strong {
  display: block;
  margin-bottom: 6px;
  color: #f8fafc;
}

.hero-step__copy p,
.portal-card__copy p {
  margin: 0;
  color: rgba(226, 232, 240, 0.76);
  line-height: 1.6;
}

.hero-panel__summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-top: 20px;
}

.hero-panel__metric {
  padding: 14px;
  border-radius: 18px;
  background: rgba(255, 255, 255, 0.05);
}

.hero-panel__metric strong {
  display: block;
  color: #ffffff;
}

.hero-panel__metric span {
  color: rgba(226, 232, 240, 0.72);
  font-size: 0.82rem;
}

.landing-strip {
  padding: 0 0 34px;
}

.landing-strip__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.landing-strip__item {
  padding: 22px 24px;
  border-radius: 24px;
  background: linear-gradient(180deg, #ffffff, #f8fafc);
  border: 1px solid rgba(148, 163, 184, 0.14);
}

.landing-strip__item strong {
  display: block;
  margin-bottom: 8px;
}

.landing-strip__item span {
  color: #64748b;
  line-height: 1.7;
}

.landing-section {
  padding: 84px 0;
}

.landing-section--muted {
  background: linear-gradient(180deg, rgba(241, 245, 249, 0.72), rgba(248, 250, 252, 0.16));
}

.landing-section--plain {
  padding-top: 72px;
}

.seller-management__actions {
  margin-top: 28px;
}

.section-heading {
  max-width: 760px;
  margin: 0 auto 42px;
  text-align: center;
}

.section-heading--left {
  margin: 0;
  text-align: left;
}

.section-heading--compact {
  margin-bottom: 34px;
}

.section-heading h2 {
  margin: 18px 0 14px;
  font-size: clamp(2rem, 3.8vw, 3rem);
  line-height: 1.08;
  letter-spacing: -0.04em;
}

.section-heading p {
  margin: 0;
  color: #64748b;
  line-height: 1.8;
  font-size: 1rem;
}

.feature-grid {
  display: grid;
  gap: 22px;
}

.feature-grid--three {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.feature-grid--two {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.feature-card,
.timeline-card,
.capability-card {
  border-radius: 28px;
  background: rgba(255, 255, 255, 0.88);
  border: 1px solid rgba(148, 163, 184, 0.16);
  box-shadow: 0 18px 40px rgba(15, 23, 42, 0.06);
}

.feature-card {
  padding: 28px;
}

.feature-card--elevated {
  background: linear-gradient(180deg, #ffffff, #f8fafc);
}

.feature-card__icon {
  width: 54px;
  height: 54px;
  border-radius: 18px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 18px;
}

.feature-card h3,
.timeline-card h3,
.capability-card h3 {
  margin: 0 0 10px;
  font-size: 1.18rem;
}

.feature-card p,
.timeline-card p,
.capability-card p {
  margin: 0;
  color: #64748b;
  line-height: 1.8;
}

.feature-card__tag {
  display: inline-flex;
  margin-top: 16px;
  padding: 7px 10px;
  border-radius: 999px;
  background: rgba(37, 99, 235, 0.08);
  color: #1d4ed8;
  font-size: 0.78rem;
  font-weight: 700;
}

.timeline-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 22px;
}

.timeline-card {
  padding: 26px;
}

.timeline-card__step {
  display: inline-flex;
  margin-bottom: 16px;
  padding: 7px 10px;
  border-radius: 999px;
  background: rgba(15, 118, 110, 0.1);
  color: #0f766e;
  font-size: 0.78rem;
  font-weight: 700;
}

.capabilities-layout {
  display: grid;
  grid-template-columns: minmax(0, 0.92fr) minmax(0, 1.08fr);
  gap: 32px;
  align-items: start;
}

.capability-card {
  padding: 24px;
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 16px;
  align-items: start;
}

.capability-card__icon,
.portal-card__icon {
  width: 50px;
  height: 50px;
  border-radius: 16px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.landing-cta {
  padding: 0 0 90px;
}

.landing-cta__panel {
  padding: 34px;
  border-radius: 32px;
  background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
  color: #e2e8f0;
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) auto;
  gap: 24px;
  align-items: center;
}

.landing-cta__panel h2 {
  margin: 16px 0 12px;
  color: #ffffff;
  font-size: clamp(1.9rem, 3.2vw, 2.8rem);
}

.landing-cta__panel p {
  margin: 0;
  color: rgba(226, 232, 240, 0.78);
  line-height: 1.8;
}

.portal-hero {
  background:
    radial-gradient(circle at left top, rgba(15, 118, 110, 0.16), transparent 28%),
    radial-gradient(circle at right bottom, rgba(37, 99, 235, 0.16), transparent 30%),
    linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
}

.portal-hero__glow {
  position: absolute;
  width: 320px;
  height: 320px;
  border-radius: 50%;
  filter: blur(24px);
  opacity: 0.4;
}

.portal-hero__glow--left {
  top: -120px;
  left: -120px;
  background: rgba(45, 212, 191, 0.24);
}

.portal-hero__glow--right {
  right: -100px;
  bottom: -120px;
  background: rgba(96, 165, 250, 0.24);
}

.portal-panel__dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #22c55e;
  box-shadow: 0 0 0 8px rgba(34, 197, 94, 0.16);
}

.portal-panel__footer {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  color: rgba(226, 232, 240, 0.78);
}

.portal-panel__footer span {
  font-weight: 700;
  color: #ffffff;
}

@media (max-width: 1080px) {
  .landing-hero__grid,
  .portal-hero__content,
  .capabilities-layout,
  .landing-cta__panel {
    grid-template-columns: 1fr;
  }

  .landing-actions--compact {
    justify-content: flex-start;
  }
}

@media (max-width: 820px) {
  .landing-proof,
  .landing-stats,
  .landing-strip__grid,
  .feature-grid--three,
  .feature-grid--two,
  .timeline-grid,
  .hero-panel__summary {
    grid-template-columns: 1fr;
  }

  .landing-hero,
  .portal-hero,
  .landing-section {
    padding: 68px 0;
  }
}

@media (max-width: 640px) {
  .landing-container {
    width: min(1180px, calc(100% - 28px));
  }

  .landing-hero__copy h1,
  .portal-hero__copy h1 {
    font-size: 2.45rem;
  }

  .hero-panel,
  .portal-panel,
  .feature-card,
  .timeline-card,
  .capability-card,
  .landing-cta__panel {
    padding: 22px;
    border-radius: 24px;
  }

  .landing-button {
    width: 100%;
  }

  .landing-actions {
    flex-direction: column;
  }
}
</style>
