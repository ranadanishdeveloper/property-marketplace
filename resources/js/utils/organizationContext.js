export function getStoredUser() {
  if (typeof window === 'undefined') {
    return null;
  }

  try {
    const rawUser = window.localStorage.getItem('user');
    return rawUser ? JSON.parse(rawUser) : null;
  } catch (error) {
    return null;
  }
}

export function getTenantSlugFromRoute(route) {
  if (!route?.meta?.isTenantRoute) {
    return '';
  }

  const slug = route?.params?.tenant;
  return typeof slug === 'string' ? slug : '';
}

export function getOrganizationContext(route) {
  const user = getStoredUser();
  const tenantSlug = getTenantSlugFromRoute(route) || user?.tenant_id || '';
  const hasOrganization = Boolean(
    tenantSlug ||
      user?.role === 'owner' ||
      user?.role === 'admin' ||
      user?.role === 'super_admin' ||
      user?.is_super_admin
  );

  return {
    user,
    tenantSlug,
    hasOrganization,
  };
}

export function getHomePath(route) {
  const { tenantSlug, user } = getOrganizationContext(route);

  if (
    tenantSlug &&
    user?.role !== 'owner' &&
    user?.role !== 'admin' &&
    user?.role !== 'super_admin' &&
    !user?.is_super_admin
  ) {
    return `/${tenantSlug}`;
  }

  return '/';
}

export function getMarketplacePath(route) {
  const { tenantSlug } = getOrganizationContext(route);
  return tenantSlug ? `/${tenantSlug}/properties` : '/properties';
}

export function getWorkspacePath(route) {
  const { user, tenantSlug, hasOrganization } = getOrganizationContext(route);

  if (!hasOrganization) {
    return '/signup';
  }

  if (user?.is_super_admin || user?.role === 'super_admin') {
    return '/admin/dashboard';
  }

  const slug = tenantSlug || user?.tenant_id || '';

  if (user?.role === 'owner' || user?.role === 'admin') {
    return slug ? `/${slug}/org/dashboard` : '/';
  }

  if (user?.role === 'seller') {
    return tenantSlug ? `/${tenantSlug}/seller/dashboard` : '/';
  }

  if (user?.role === 'vendor') {
    return tenantSlug ? `/${tenantSlug}/vendor/dashboard` : '/';
  }

  if (user?.role === 'buyer') {
    return tenantSlug ? `/${tenantSlug}/buyer/dashboard` : '/';
  }

  if (tenantSlug) {
    return `/${tenantSlug}/buyer/dashboard`;
  }

  return slug ? `/${slug}/org/dashboard` : '/';
}

export function getRoleWorkspaceLabel(user) {
  if (user?.is_super_admin || user?.role === 'super_admin') {
    return 'Admin Dashboard';
  }

  if (user?.role === 'seller') {
    return 'Seller Dashboard';
  }

  if (user?.role === 'vendor') {
    return 'Vendor Dashboard';
  }

  if (user?.role === 'buyer') {
    return 'Buyer Dashboard';
  }

  return 'Open Workspace';
}

export function getWorkspacePathForUser(user, tenantSlug = '') {
  if (user?.is_super_admin || user?.role === 'super_admin') {
    return '/admin/dashboard';
  }

  const slug = tenantSlug || user?.tenant_id || '';

  if (user?.role === 'owner' || user?.role === 'admin') {
    return slug ? `/${slug}/org/dashboard` : '/';
  }

  if (user?.role === 'seller') {
    return tenantSlug ? `/${tenantSlug}/seller/dashboard` : '/';
  }

  if (user?.role === 'vendor') {
    return tenantSlug ? `/${tenantSlug}/vendor/dashboard` : '/';
  }

  if (user?.role === 'buyer') {
    return tenantSlug ? `/${tenantSlug}/buyer/dashboard` : '/';
  }

  if (tenantSlug) {
    return `/${tenantSlug}/buyer/dashboard`;
  }

  return '/';
}

export function navigateToWorkspacePath(path, router) {
  if (!path) {
    return;
  }

  if (
    path.includes('/seller/dashboard') ||
    path.includes('/vendor/dashboard') ||
    path.includes('/buyer/dashboard')
  ) {
    window.location.assign(path);
    return;
  }

  router.push(path);
}
