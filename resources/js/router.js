import { createRouter, createWebHistory } from "vue-router";

import Home from "./pages/Home.vue";
import ListProperties from "./pages/ListProperties.vue";
import PropertyDetails from "./pages/PropertyDetails.vue";
import Login from "./pages/Login.vue";
import Signup from "./pages/Signup.vue";
import VendorServices from "./pages/vendor/Services.vue";

// import AdminLogin from "./pages/admin/Login.vue";
// import AdminDashboardLayout from "./pages/admin/DashboardLayout.vue";
// import AdminDashboard from "./pages/admin/Dashboard.vue";
// import AdminOrganizations from "./pages/admin/Organizations.vue";

import OrgDashboardLayout from "./pages/org/DashboardLayout.vue";
import OrgDashboard from "./pages/org/Dashboard.vue";
import OrgUsers from "./pages/org/Users.vue";

// Tenant Home Component (reuse Home but with tenant context)
const TenantHome = Home;

import UserLogin from "./pages/user/UserLogin.vue";
import UserSignup from "./pages/user/UserSignup.vue";
import NotFound from "./pages/NotFound.vue";

const redirectToBladeDashboard = (pathBuilder) => (to) => {
  window.location.assign(pathBuilder(to));
  return false;
};

const routes = [
  { path: "/", component: Home },
  { path: "/login", component: Login, meta: { isAuth: true } },
  { path: "/signup", component: Signup, meta: { isAuth: true } },
  { path: "/properties", component: ListProperties },
  { path: "/property/:id", component: PropertyDetails },
  
  // Tenant-specific routes (/:tenant)
  { path: "/:tenant", component: TenantHome, meta: { isTenantRoute: true } },
  { path: "/:tenant/login/user", component: UserLogin, meta: { isAuth: true, isTenantRoute: true } },
  { path: "/:tenant/signup/user", component: UserSignup, meta: { isAuth: true, isTenantRoute: true } },
  { path: "/:tenant/properties", component: ListProperties, meta: { isTenantRoute: true } },
  { path: "/:tenant/property/:id", component: PropertyDetails, meta: { isTenantRoute: true } },
  {
    path: "/:tenant/seller/dashboard",
    beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/seller/dashboard`),
    meta: { isTenantRoute: true, requiresTenantAuth: true, requiredRole: 'seller' }
  },
  {
    path: "/:tenant/vendor/dashboard",
    beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/vendor/dashboard`),
    meta: { isTenantRoute: true, requiresTenantAuth: true, requiredRole: 'vendor' }
  },
  {
    path: "/:tenant/buyer/dashboard",
    beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/buyer/dashboard`),
    meta: { isTenantRoute: true, requiresTenantAuth: true, requiredRole: 'buyer' }
  },
  { path: "/:tenant/vendor/services", component: VendorServices, meta: { isTenantRoute: true, requiresTenantAuth: true, requiredRole: 'vendor' } },

  // Vendor Routes
  { path: "/vendor/services", component: VendorServices, meta: { requiresTenantAuth: true, requiredRole: 'vendor' } },

  // Admin Login
  {
    path: "/admin/login",
    beforeEnter: redirectToBladeDashboard(() => '/admin/login'),
    meta: { isAdmin: true }
  },

  // Super Admin Routes
  {
    path: "/admin",
    meta: { isAdmin: true },
    children: [
      { path: "", beforeEnter: redirectToBladeDashboard(() => '/admin/dashboard') },
      { path: "dashboard", beforeEnter: redirectToBladeDashboard(() => '/admin/dashboard') },
      { path: "organizations", beforeEnter: redirectToBladeDashboard(() => '/admin/dashboard') },
      { path: "users", beforeEnter: redirectToBladeDashboard(() => '/admin/dashboard') },
      { path: "packages", beforeEnter: redirectToBladeDashboard(() => '/admin/dashboard') },
      { path: "settings", beforeEnter: redirectToBladeDashboard(() => '/admin/dashboard') }
    ]
  },

  // Organization Admin Routes
  {
    path: "/:tenant/org",
    meta: { isAdmin: true },
    children: [
      { path: "", beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/org/dashboard`) },
      { path: "dashboard", beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/org/dashboard`) },
      { path: "services", beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/org/services`) },
      { path: "properties", beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/org/properties`) },
      { path: "users", beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/org/users`) },
      { path: "settings", beforeEnter: redirectToBladeDashboard((to) => `/${to.params.tenant}/org/dashboard`) }
    ]
  },

  // User Dashboard (for vendor, seller, buyer)
  {
    path: "/user",
    component: OrgDashboardLayout,
    meta: { isAuth: true },
    children: [
      { path: "", redirect: "/user/dashboard" },
      { path: "dashboard", component: OrgDashboard }
    ]
  },
  
  // Catch-all 404
  { path: "/404-not-found", component: NotFound },
  { path: "/:pathMatch(.*)*", component: NotFound }
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

async function syncTenantUser(tenantSlug, storedToken) {
  if (!tenantSlug || !storedToken) {
    return null;
  }

  try {
    const response = await fetch(`/${tenantSlug}/api/user`, {
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${storedToken}`,
        'X-Tenant-Slug': tenantSlug,
      },
      credentials: 'include',
    });

    if (!response.ok) {
      return null;
    }

    const data = await response.json();
    const user = data?.user || null;

    if (user) {
      user.tenant_id = user.tenant_id || tenantSlug;
      localStorage.setItem('user', JSON.stringify(user));
    }

    return user;
  } catch (error) {
    console.error('Failed to sync tenant user', error);
    return null;
  }
}

// Global navigation guard:
// - If an org admin/user is logged in, force them to /org/dashboard for any non-/org route.
// - If a super admin is logged in, keep them under /admin and away from public/auth routes.
router.beforeEach(async (to, from, next) => {
  if (to.meta.isTenantRoute && to.params.tenant) {
    try {
      const resp = await fetch(`/api/check-tenant/${to.params.tenant}`);
      const data = await resp.json();
      if (!resp.ok || !data.valid) {
        return next('/404-not-found');
      }
    } catch (e) {
      console.error('Failed to validate tenant', e);
    }
  }
  let storedUser = null;
  const storedToken = localStorage.getItem('token');
  try {
    const raw = localStorage.getItem('user');
    if (raw) storedUser = JSON.parse(raw);
  } catch (e) {
    storedUser = null;
  }

  const isOrgArea = to.path.startsWith('/org');
  const isUserArea = to.path.startsWith('/user');
  const isAdminArea = to.path.startsWith('/admin');
  const isTenantRoute = to.meta.isTenantRoute || (to.params.tenant && to.path.startsWith('/' + to.params.tenant));
  const isAuthPage = to.path === '/login' || to.path === '/signup' || to.path === '/admin/login' || (to.path.includes('/login/user')) || (to.path.includes('/signup/user'));
  const isSellerPage = to.path.includes('/seller/dashboard');
  const isVendorPage = to.path.includes('/vendor/services') || to.path.includes('/vendor/dashboard');
  const isBuyerPage = to.path.includes('/buyer/dashboard');
  const tenantSlug = to.params.tenant || storedUser?.tenant_id || null;
  const effectiveUser = to.meta.requiresTenantAuth
    ? (await syncTenantUser(tenantSlug, storedToken)) || storedUser
    : storedUser;
  const effectiveRole = effectiveUser?.tenant_role || effectiveUser?.role || null;

  if (to.meta.requiresTenantAuth && (!effectiveUser || !storedToken)) {
    if (tenantSlug) {
      const role = to.meta.requiredRole || 'buyer';
      return next(`/${tenantSlug}/login/user?role=${role}`);
    }

    return next('/login');
  }

  if (effectiveUser) {
    if (to.meta.requiredRole && effectiveRole !== to.meta.requiredRole) {
      if (tenantSlug) {
        return next(`/${tenantSlug}/`);
      }
      return next('/');
    }

    // Super admin: keep inside /admin
    if (effectiveUser.is_super_admin || effectiveRole === 'super_admin') {
      if (!isAdminArea) {
        return next('/admin/dashboard');
      }
      return next();
    }

    // Check user role for tenant users
    const userRole = effectiveRole;

    if (userRole === 'owner') {
      const slug = tenantSlug || storedUser?.tenant_id;
      // Organization owner pages are rendered by Laravel Blade, not the SPA.
      if (isOrgArea) {
        window.location.assign(to.fullPath || (slug ? `/${slug}/org/dashboard` : '/'));
        return;
      }
      if (slug) {
          window.location.assign(`/${slug}/org/dashboard`);
          return;
      }
      return next('/');
    }
 else if ((userRole === 'vendor' || userRole === 'seller' || userRole === 'buyer') && !isSellerPage && !isVendorPage && !isBuyerPage) {
      // Tenant users: force to tenant home page except their dedicated seller/vendor workspace pages
      const tenantSlug = effectiveUser.tenant_id || 'home';
      if (!isTenantRoute) {
        return next(`/${tenantSlug}/`);
      }
      return next();
    }

    // Org user (has at least one organization)
    if (effectiveUser.organization_users && effectiveUser.organization_users.length > 0) {
      const orgUser = effectiveUser.organization_users[0];
      const role = effectiveRole || (orgUser ? orgUser.role : null);

      if (role === 'admin' || role === 'owner') {
        const slug = tenantSlug || storedUser?.tenant_id;
        // Organization admin pages are rendered by Laravel Blade, not the SPA.
        if (isOrgArea) {
          window.location.assign(to.fullPath || (slug ? `/${slug}/org/dashboard` : '/'));
          return;
        }
        if (slug) {
            window.location.assign(`/${slug}/org/dashboard`);
            return;
        }
        return next('/');
      }
 else {
        // Buyers, Sellers, Vendors: go to tenant home
        const tenantSlug = effectiveUser.tenant_id || 'home';
        if (!isTenantRoute) {
          return next(`/${tenantSlug}/`);
        }
        return next();
      }
    }

    // Logged-in user with no org, but trying to go to auth page – allow
    if (isAuthPage) {
      return next();
    }
  }

  return next();
});

export default router;
