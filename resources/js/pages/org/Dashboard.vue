<template>
  <div class="org-dashboard-wrapper">
    <div class="welcome-section">
      <h1 class="welcome-text">Organization Overview</h1>
      <p class="welcome-subtext">Manage your specific vendors, sellers, buyers, and subscriptions.</p>
    </div>

    <div class="stats-grid">
      <n-card class="stat-card" hoverable :bordered="false">
        <div class="stat-content">
          <div class="stat-info">
            <h3>Registered Vendors</h3>
            <div class="value">42</div>
            <div class="trend positive">
                <n-icon><trending-up-outline /></n-icon> <span>+3 this week</span>
            </div>
          </div>
          <div class="icon-wrap vendor">
            <n-icon size="28"><storefront-outline /></n-icon>
          </div>
        </div>
      </n-card>
      <n-card class="stat-card" hoverable :bordered="false">
        <div class="stat-content">
          <div class="stat-info">
            <h3>Registered Sellers</h3>
            <div class="value">16</div>
            <div class="trend positive">
                <n-icon><trending-up-outline /></n-icon> <span>+1 this week</span>
            </div>
          </div>
          <div class="icon-wrap seller">
            <n-icon size="28"><home-outline /></n-icon>
          </div>
        </div>
      </n-card>
      <n-card class="stat-card" hoverable :bordered="false">
        <div class="stat-content">
          <div class="stat-info">
            <h3>Active Listings</h3>
            <div class="value">284</div>
            <div class="trend positive">
                <n-icon><trending-up-outline /></n-icon> <span>+12 today</span>
            </div>
          </div>
          <div class="icon-wrap listing">
            <n-icon size="28"><list-outline /></n-icon>
          </div>
        </div>
      </n-card>
      <n-card class="stat-card" hoverable :bordered="false">
        <div class="stat-content">
          <div class="stat-info">
            <h3>Transactions</h3>
            <div class="value">1,405</div>
            <div class="trend positive">
                <n-icon><trending-up-outline /></n-icon> <span>+24% from last month</span>
            </div>
          </div>
          <div class="icon-wrap tx">
            <n-icon size="28"><swap-horizontal-outline /></n-icon>
          </div>
        </div>
      </n-card>
    </div>

    <div class="main-grid">
      <div class="recent-section">
        <n-card title="Recent Listings" class="content-card" :bordered="false">
          <template #header-extra>
              <n-button text type="primary">View All</n-button>
          </template>
          <n-data-table 
              :bordered="false"
              :single-line="false"
              :columns="columns"
              :data="tableData"
              :pagination="false"
          />
        </n-card>
      </div>
      
      <div class="activity-section">
        <n-card title="Organization Activity" class="content-card" :bordered="false">
          <n-timeline>
              <n-timeline-item type="success" title="New Vendor" content="Bob's Cleaners completed registration" time="30 mins ago" />
              <n-timeline-item type="info" title="Listing Uploaded" content="123 Main St (Property) listed by Jane Real Estate" time="2 hours ago" />
              <n-timeline-item type="warning" title="Subscription Expired" content="Vendor 'Quick Fix Plumbing' package expired" time="5 hours ago" />
              <n-timeline-item type="success" title="New Buyer" content="User test@buyer.com registered" time="1 day ago" />
          </n-timeline>
        </n-card>
      </div>
    </div>
  </div>
</template>

<script setup>
import { NCard, NIcon, NDataTable, NTag, NButton, NTimeline, NTimelineItem } from 'naive-ui';
import { 
    StorefrontOutline, 
    HomeOutline, 
    ListOutline, 
    SwapHorizontalOutline,
    TrendingUpOutline,
    TrendingDownOutline 
} from '@vicons/ionicons5';
import { h } from 'vue';

const columns = [
  { title: 'Listing Title', key: 'title', fontWeight: 'bold' },
  { title: 'Type', key: 'type' },
  { 
    title: 'Status', 
    key: 'status',
    render(row) {
      return h(NTag, {
        type: row.status === 'Active' ? 'success' : 'warning',
        round: true,
        size: 'small'
      }, { default: () => row.status });
    }
  },
  { title: 'Date', key: 'date' },
  {
    title: 'Action',
    key: 'actions',
    render() {
      return h(NButton, { size: 'small', tertiary: true, type: 'primary' }, { default: () => 'Manage' });
    }
  }
];

const tableData = [
  { key: 1, title: 'Deep Home Cleaning', type: 'Service', status: 'Active', date: '2026-03-09' },
  { key: 2, title: '123 Main St Condo', type: 'Property', status: 'Active', date: '2026-03-09' },
  { key: 3, title: 'Lawn Mowing', type: 'Service', status: 'Pending', date: '2026-03-08' },
  { key: 4, title: '45 Lake View Dr.', type: 'Property', status: 'Active', date: '2026-03-08' },
];
</script>


