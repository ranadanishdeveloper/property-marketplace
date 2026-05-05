<a class="sidebar-link {{ request()->routeIs('org.dashboard') ? 'sidebar-link--active' : '' }}" href="{{ route('org.dashboard', ['tenant' => $tenantId]) }}">
    <i data-lucide="layout-dashboard" class="org-partials-sidebar__inline-1"></i>
    <span>Dashboard</span>
</a>
<a class="sidebar-link {{ request()->routeIs('org.properties') ? 'sidebar-link--active' : '' }}" href="{{ route('org.properties', ['tenant' => $tenantId]) }}">
    <i data-lucide="building" class="org-partials-sidebar__inline-2"></i>
    <span>Properties</span>
</a>
<a class="sidebar-link {{ request()->routeIs('org.services') ? 'sidebar-link--active' : '' }}" href="{{ route('org.services', ['tenant' => $tenantId]) }}">
    <i data-lucide="briefcase" class="org-partials-sidebar__inline-3"></i>
    <span>Services</span>
</a>
<a class="sidebar-link {{ request()->routeIs('org.users') ? 'sidebar-link--active' : '' }}" href="{{ route('org.users', ['tenant' => $tenantId]) }}">
    <i data-lucide="users" class="org-partials-sidebar__inline-4"></i>
    <span>Users & Roles</span>
</a>
<a class="sidebar-link {{ request()->routeIs('org.billing') || request()->routeIs('org.subscription') ? 'sidebar-link--active' : '' }}" href="{{ route('org.billing', ['tenant' => $tenantId]) }}">
    <i data-lucide="credit-card" class="org-partials-sidebar__inline-5"></i>
    <span>Billing & Plans</span>
</a>
<a class="sidebar-link" href="{{ url('/' . $tenantId) }}">
    <i data-lucide="home" class="org-partials-sidebar__inline-6"></i>
    <span>Organization Home</span>
</a>
