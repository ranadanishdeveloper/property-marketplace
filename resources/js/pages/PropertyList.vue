<template>
  <div class="property-list-page">
    <div class="page-header">
      <div class="header-decoration">
        <div class="circle circle-1"></div>
        <div class="circle circle-2"></div>
      </div>
      <div class="header-overlay">
        <div class="header-content">
          <div class="results-badge" v-if="!loading">
            <n-icon class="badge-icon"><home-outline /></n-icon>
            <span>{{ properties.length }} Properties Found</span>
          </div>
          <div class="header-text">
            <h1>Expertly Curated <span>Properties</span></h1>
            <p>Discover hand-picked residences and premium investments tailored to your lifestyle.</p>
          </div>
        </div>
      </div>
    </div>

    <div class="page-body">
      <div class="filters-card">
        <div class="filters-container">
          <div class="filter-item search-field">
            <div class="filter-label">Keyword</div>
            <div class="filter-input-wrapper">
              <n-icon class="field-icon"><search-outline /></n-icon>
              <n-input 
                v-model:value="filters.search" 
                placeholder="Search properties..." 
                :bordered="false"
                class="field-input"
                @keyup.enter="fetchProperties"
              />
            </div>
          </div>
          
          <div class="filter-divider"></div>

          <div class="filter-item type-field">
            <div class="filter-label">Property Type</div>
            <div class="filter-input-wrapper">
              <n-icon class="field-icon"><home-outline /></n-icon>
              <n-select 
                v-model:value="filters.type" 
                :options="typeOptions" 
                placeholder="Any Type" 
                :show-checkmark="false"
                :bordered="false" 
                class="field-select"
                @update:value="fetchProperties"
              />
            </div>
          </div>

          <div class="filter-divider"></div>

          <div class="filter-item location-field">
            <div class="filter-label">Location</div>
            <div class="filter-input-wrapper">
              <n-icon class="field-icon"><location-outline /></n-icon>
              <n-input 
                v-model:value="filters.location" 
                placeholder="All Locations" 
                :bordered="false"
                class="field-input"
                @keyup.enter="fetchProperties"
              />
            </div>
          </div>

          <div class="search-action">
            <n-button type="primary" class="search-btn" @click="fetchProperties">
              <template #icon><n-icon><search-outline /></n-icon></template>
              Search
            </n-button>
          </div>
        </div>
      </div>

      <div v-if="loading" class="loading-state">
        <n-spin size="large" />
      </div>

      <div v-else-if="properties.length === 0" class="empty-state">
        <div class="empty-state__icon">
          <n-icon size="48"><home-outline /></n-icon>
        </div>
        <h3>No Properties Found</h3>
        <p>Try adjusting your search criteria</p>
      </div>

      <div v-else class="properties-grid">
        <div v-for="property in properties" :key="property.id" class="property-card-wrapper">
          <PropertyCard :property="property" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import { SearchOutline, HomeOutline, LocationOutline } from '@vicons/ionicons5';
import PropertyCard from "../components/PropertyCard.vue";
import axios from 'axios';

const route = useRoute();
const loading = ref(false);
const properties = ref([]);

const filters = ref({
  search: '',
  type: null,
  location: ''
});

const tenantSlug = computed(() => {
  const segments = route.path.split('/').filter(s => s);
  return segments[0] || '';
});

const typeOptions = [
  { label: 'Residential', value: 'residential' },
  { label: 'Commercial', value: 'commercial' },
  { label: 'Land', value: 'land' }
];

const fetchProperties = async () => {
  loading.value = true;
  try {
    const params = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.type) params.type = filters.value.type;
    if (filters.value.location) params.location = filters.value.location;

    const baseUrl = tenantSlug.value ? `/${tenantSlug.value}` : '';
    const config = { params };
    if (tenantSlug.value) {
      config.headers = { 'X-Tenant-Slug': tenantSlug.value };
    }

    const response = await axios.get(`${baseUrl}/api/buyer/properties`, config);
    
    properties.value = response.data.map(prop => {
      let image = 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=800&q=80';
      
      if (prop.primary_image_url) {
        image = prop.primary_image_url;
      } else if (prop.images && prop.images.length > 0) {
        image = prop.images[0].image_url || `/storage/${prop.images[0].image_path}`;
      }
      
      return {
        ...prop,
        images: prop.images || [],
        image: image,
        purpose: prop.purpose || 'sale'
      };
    });
  } catch (error) {
    console.error("Failed to fetch properties:", error);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  if (route.query.search) filters.value.search = route.query.search;
  if (route.query.type) filters.value.type = route.query.type;
  if (route.query.location) filters.value.location = route.query.location;
  
  fetchProperties();
});

watch(() => route.query, (newQuery) => {
  if (newQuery.search !== undefined) filters.value.search = newQuery.search;
  if (newQuery.type !== undefined) filters.value.type = newQuery.type;
  if (newQuery.location !== undefined) filters.value.location = newQuery.location;
  fetchProperties();
});
</script>
