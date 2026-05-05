<template>
  <section class="property-marketplace">
    <div class="property-marketplace__hero">
      <div class="property-marketplace__hero-content">
        <div class="property-marketplace__eyebrow">
          <n-icon size="16"><sparkles-outline /></n-icon>
          <span>{{ collectionLabel }}</span>
        </div>
        <h1>{{ heading }}</h1>
        <p>
          Explore professionally presented listings with clear pricing, strong location context,
          and quick access to the right space for your next move.
        </p>

        <div class="property-marketplace__stats">
          <div class="property-marketplace__stat">
            <n-icon size="20"><home-outline /></n-icon>
            <div>
              <strong>{{ properties.length }}</strong>
              <span>Available listings</span>
            </div>
          </div>
          <div class="property-marketplace__stat">
            <n-icon size="20"><location-outline /></n-icon>
            <div>
              <strong>{{ locationCount }}</strong>
              <span>Active locations</span>
            </div>
          </div>
          <div class="property-marketplace__stat">
            <n-icon size="20"><cash-outline /></n-icon>
            <div>
              <strong>{{ averagePriceLabel }}</strong>
              <span>Average asking price</span>
            </div>
          </div>
        </div>
      </div>

      <div class="property-marketplace__hero-panel">
        <div class="property-marketplace__panel-card">
          <span class="property-marketplace__panel-label">Search smarter</span>
          <h2>Refine by keyword, type, and location</h2>
          <p>Keep the shortlist tight and jump straight to the strongest matches in this collection.</p>
          <div class="property-marketplace__panel-tags">
            <span>Residential</span>
            <span>Commercial</span>
            <span>Land</span>
          </div>
        </div>
      </div>
    </div>

    <div class="property-marketplace__body">
      <div class="property-marketplace__filters">
        <div class="property-marketplace__filter-grid">
          <div class="property-marketplace__field">
            <label>Keyword</label>
            <div class="property-marketplace__input-wrap">
              <n-icon size="18"><search-outline /></n-icon>
              <n-input
                v-model:value="filters.search"
                placeholder="Search by title, description, or area"
                :bordered="false"
                @keyup.enter="fetchProperties"
              />
            </div>
          </div>

          <div class="property-marketplace__field">
            <label>Property type</label>
            <div class="property-marketplace__input-wrap">
              <n-icon size="18"><business-outline /></n-icon>
              <n-select
                v-model:value="filters.type"
                :options="typeOptions"
                placeholder="All property types"
                :bordered="false"
                :show-checkmark="false"
                @update:value="fetchProperties"
              />
            </div>
          </div>

          <div class="property-marketplace__field">
            <label>Location</label>
            <div class="property-marketplace__input-wrap">
              <n-icon size="18"><location-outline /></n-icon>
              <n-input
                v-model:value="filters.location"
                placeholder="City, neighborhood, or district"
                :bordered="false"
                @keyup.enter="fetchProperties"
              />
            </div>
          </div>
        </div>

        <div class="property-marketplace__actions">
          <div class="property-marketplace__results">
            <strong>{{ properties.length }}</strong>
            <span>{{ properties.length === 1 ? 'listing' : 'listings' }} in view</span>
            <span v-if="activeFilterCount > 0" class="property-marketplace__filters-count">
              {{ activeFilterCount }} filter{{ activeFilterCount === 1 ? '' : 's' }} active
            </span>
          </div>

          <div class="property-marketplace__buttons">
            <n-button secondary @click="clearFilters">Clear</n-button>
            <n-button type="primary" @click="fetchProperties">
              <template #icon>
                <n-icon><search-outline /></n-icon>
              </template>
              Search Listings
            </n-button>
          </div>
        </div>
      </div>

      <div v-if="loading" class="property-marketplace__loading">
        <n-spin size="large" />
      </div>

      <div v-else-if="properties.length === 0" class="property-marketplace__empty">
        <div class="property-marketplace__empty-icon">
          <n-icon size="42"><swap-horizontal-outline /></n-icon>
        </div>
        <h3>No properties matched your filters</h3>
        <p>Try widening the location or property type to bring more listings back into view.</p>
      </div>

      <div v-else class="property-marketplace__grid">
        <PropertyCard
          v-for="property in properties"
          :key="property.id"
          :property="property"
        />
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import {
  BusinessOutline,
  CashOutline,
  HomeOutline,
  LocationOutline,
  SearchOutline,
  SparklesOutline,
  SwapHorizontalOutline,
} from '@vicons/ionicons5';
import axios from 'axios';
import PropertyCard from '../components/PropertyCard.vue';

const route = useRoute();
const loading = ref(false);
const properties = ref([]);

const filters = ref({
  search: '',
  type: null,
  location: '',
});

const typeOptions = [
  { label: 'Residential', value: 'residential' },
  { label: 'Commercial', value: 'commercial' },
  { label: 'Land', value: 'land' },
];

const tenantSlug = computed(() => (typeof route.params.tenant === 'string' ? route.params.tenant : ''));

const heading = computed(() => {
  if (!tenantSlug.value) {
    return 'Professional Property Listings';
  }

  return `${formatTenantName(tenantSlug.value)} Property Collection`;
});

const collectionLabel = computed(() => {
  if (!tenantSlug.value) {
    return 'Curated marketplace';
  }

  return `${formatTenantName(tenantSlug.value)} collection`;
});

const activeFilterCount = computed(() => {
  return [filters.value.search, filters.value.type, filters.value.location].filter(Boolean).length;
});

const locationCount = computed(() => {
  return new Set(
    properties.value
      .map((property) => property.location)
      .filter(Boolean)
  ).size;
});

const averagePriceLabel = computed(() => {
  if (!properties.value.length) {
    return '$0';
  }

  const total = properties.value.reduce((sum, property) => {
    return sum + Number(property.price || 0);
  }, 0);

  return formatCurrency(total / properties.value.length);
});

const formatTenantName = (slug) => {
  return slug
    .replace(/[-_]+/g, ' ')
    .replace(/\b\w/g, (char) => char.toUpperCase());
};

const formatCurrency = (value) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
};

const resolveImageUrl = (image) => {
  if (!image) {
    return null;
  }

  if (image.image_url) {
    return image.image_url;
  }

  if (!image.image_path) {
    return null;
  }

  if (/^https?:\/\//i.test(image.image_path)) {
    return image.image_path;
  }

  return `/storage/${String(image.image_path).replace(/^\/+/, '')}`;
};

const normalizeProperty = (property) => {
  const orderedImages = [...(property.images || [])].sort((left, right) => {
    return Number(right.is_primary) - Number(left.is_primary);
  });

  const primaryImage = property.primary_image_url || orderedImages
    .map((image) => resolveImageUrl(image))
    .find(Boolean);

  return {
    ...property,
    images: orderedImages,
    image: primaryImage,
    purpose: property.purpose || 'sale',
  };
};

const fetchProperties = async () => {
  loading.value = true;

  try {
    const params = {};

    if (filters.value.search) {
      params.search = filters.value.search;
    }

    if (filters.value.type) {
      params.type = filters.value.type;
    }

    if (filters.value.location) {
      params.location = filters.value.location;
    }

    const config = { params };

    if (tenantSlug.value) {
      config.headers = { 'X-Tenant-Slug': tenantSlug.value };
    }

    const response = await axios.get('/api/buyer/properties', config);
    const payload = Array.isArray(response.data) ? response.data : response.data?.data || [];

    properties.value = payload.map((property) => normalizeProperty(property));
  } catch (error) {
    console.error('Failed to fetch properties:', error);
    properties.value = [];
  } finally {
    loading.value = false;
  }
};

const clearFilters = () => {
  filters.value = {
    search: '',
    type: null,
    location: '',
  };

  fetchProperties();
};

const syncFiltersFromRoute = () => {
  filters.value.search = typeof route.query.search === 'string' ? route.query.search : '';
  filters.value.type = typeof route.query.type === 'string' ? route.query.type : null;
  filters.value.location = typeof route.query.location === 'string' ? route.query.location : '';
};

onMounted(() => {
  syncFiltersFromRoute();
  fetchProperties();
});

watch(
  () => route.query,
  () => {
    syncFiltersFromRoute();
    fetchProperties();
  }
);

watch(
  () => route.params.tenant,
  () => {
    fetchProperties();
  }
);
</script>

<style scoped>
.property-marketplace {
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(191, 219, 254, 0.55), transparent 32%),
    radial-gradient(circle at top right, rgba(254, 249, 195, 0.6), transparent 28%),
    linear-gradient(180deg, #f5f7fb 0%, #eef2f7 100%);
  color: #112031;
}

.property-marketplace__hero {
  max-width: 1280px;
  margin: 0 auto;
  padding: 52px 24px 32px;
  display: grid;
  grid-template-columns: minmax(0, 1.6fr) minmax(320px, 0.9fr);
  gap: 28px;
}

.property-marketplace__hero-content {
  padding: 40px;
  border-radius: 32px;
  background: linear-gradient(145deg, #0f172a 0%, #16324f 58%, #1f6f78 100%);
  color: #f8fafc;
  box-shadow: 0 30px 80px rgba(15, 23, 42, 0.18);
}

.property-marketplace__eyebrow {
  width: fit-content;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 999px;
  background: rgba(248, 250, 252, 0.14);
  border: 1px solid rgba(248, 250, 252, 0.14);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.property-marketplace__hero-content h1 {
  margin: 18px 0 14px;
  font-size: clamp(2.2rem, 4vw, 4rem);
  line-height: 1.02;
  letter-spacing: -0.04em;
}

.property-marketplace__hero-content p {
  max-width: 640px;
  margin: 0;
  color: rgba(226, 232, 240, 0.86);
  font-size: 1.04rem;
  line-height: 1.7;
}

.property-marketplace__stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-top: 28px;
}

.property-marketplace__stat {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 18px;
  border-radius: 22px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.08);
}

.property-marketplace__stat strong {
  display: block;
  font-size: 1.2rem;
  font-weight: 700;
}

.property-marketplace__stat span {
  color: rgba(226, 232, 240, 0.8);
  font-size: 0.9rem;
}

.property-marketplace__hero-panel {
  display: flex;
  align-items: stretch;
}

.property-marketplace__panel-card {
  width: 100%;
  padding: 32px;
  border-radius: 32px;
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.92), rgba(255, 255, 255, 0.78));
  border: 1px solid rgba(148, 163, 184, 0.16);
  box-shadow: 0 24px 64px rgba(15, 23, 42, 0.08);
}

.property-marketplace__panel-label {
  display: inline-block;
  margin-bottom: 14px;
  font-size: 0.76rem;
  font-weight: 700;
  color: #0f766e;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.property-marketplace__panel-card h2 {
  margin: 0 0 12px;
  font-size: 1.8rem;
  line-height: 1.1;
  color: #102a43;
}

.property-marketplace__panel-card p {
  margin: 0;
  color: #486581;
  line-height: 1.7;
}

.property-marketplace__panel-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 24px;
}

.property-marketplace__panel-tags span {
  padding: 10px 14px;
  border-radius: 999px;
  background: #f8fafc;
  border: 1px solid #d9e2ec;
  color: #334e68;
  font-size: 0.88rem;
  font-weight: 600;
}

.property-marketplace__body {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0 24px 56px;
}

.property-marketplace__filters {
  margin-top: -20px;
  padding: 24px;
  border-radius: 28px;
  background: rgba(255, 255, 255, 0.88);
  border: 1px solid rgba(148, 163, 184, 0.16);
  box-shadow: 0 26px 64px rgba(15, 23, 42, 0.08);
  backdrop-filter: blur(18px);
}

.property-marketplace__filter-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.property-marketplace__field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.property-marketplace__field label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #52606d;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.property-marketplace__input-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 58px;
  padding: 0 16px;
  border-radius: 18px;
  background: #f8fafc;
  border: 1px solid #d9e2ec;
  color: #486581;
}

.property-marketplace__actions {
  margin-top: 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.property-marketplace__results {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  color: #52606d;
}

.property-marketplace__results strong {
  font-size: 1rem;
  color: #102a43;
}

.property-marketplace__filters-count {
  padding: 6px 10px;
  border-radius: 999px;
  background: #ecfeff;
  color: #0f766e;
  font-size: 0.82rem;
  font-weight: 700;
}

.property-marketplace__buttons {
  display: flex;
  gap: 12px;
}

.property-marketplace__grid {
  margin-top: 28px;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
  gap: 24px;
}

.property-marketplace__loading,
.property-marketplace__empty {
  margin-top: 28px;
  min-height: 280px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  border-radius: 28px;
  background: rgba(255, 255, 255, 0.88);
  border: 1px solid rgba(148, 163, 184, 0.16);
  box-shadow: 0 26px 64px rgba(15, 23, 42, 0.08);
}

.property-marketplace__empty-icon {
  width: 72px;
  height: 72px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: #f0fdf4;
  color: #0f766e;
  margin-bottom: 18px;
}

.property-marketplace__empty h3 {
  margin: 0 0 10px;
  font-size: 1.3rem;
  color: #102a43;
}

.property-marketplace__empty p {
  max-width: 440px;
  margin: 0;
  color: #52606d;
  line-height: 1.7;
}

@media (max-width: 1080px) {
  .property-marketplace__hero {
    grid-template-columns: 1fr;
  }

  .property-marketplace__stats,
  .property-marketplace__filter-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 720px) {
  .property-marketplace__hero {
    padding: 28px 16px 24px;
  }

  .property-marketplace__hero-content,
  .property-marketplace__panel-card,
  .property-marketplace__filters {
    padding: 22px;
    border-radius: 24px;
  }

  .property-marketplace__body {
    padding: 0 16px 40px;
  }

  .property-marketplace__actions {
    flex-direction: column;
    align-items: stretch;
  }

  .property-marketplace__buttons {
    flex-direction: column-reverse;
  }

  .property-marketplace__buttons :deep(.n-button) {
    width: 100%;
  }
}
</style>
