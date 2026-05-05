<template>
  <n-card class="market-property-card" :bordered="false" hoverable>
    <div class="market-property-card__media">
      <img
        v-if="showImage"
        :src="property.image"
        :alt="property.title"
        class="market-property-card__image"
        @error="handleImageError"
      />
      <div v-else class="market-property-card__placeholder">
        <n-icon size="34"><image-outline /></n-icon>
        <span>Image unavailable</span>
      </div>

      <div class="market-property-card__overlay"></div>

      <div class="market-property-card__top">
        <n-tag type="success" size="small" round>{{ displayType }}</n-tag>
        <n-button quaternary circle class="market-property-card__share" @click.stop="shareProperty">
          <template #icon>
            <n-icon><share-outline /></n-icon>
          </template>
        </n-button>
      </div>

      <div class="market-property-card__purpose">
        For {{ purposeLabel }}
      </div>
    </div>

    <div class="market-property-card__body">
      <div class="market-property-card__price-row">
        <div>
          <div class="market-property-card__price">{{ formattedPrice }}</div>
          <div class="market-property-card__subline">
            {{ purposeSuffix }}
          </div>
        </div>
        <button class="market-property-card__save" type="button" @click.stop="saveProperty">
          <n-icon size="18"><heart-outline /></n-icon>
        </button>
      </div>

      <h3 class="market-property-card__title">{{ property.title }}</h3>

      <div class="market-property-card__location">
        <n-icon size="16"><location-outline /></n-icon>
        <span>{{ property.location || 'Location on request' }}</span>
      </div>

      <p class="market-property-card__description">
        {{ descriptionPreview }}
      </p>

      <div class="market-property-card__specs">
        <div class="market-property-card__spec">
          <n-icon size="16"><bed-outline /></n-icon>
          <span>{{ bedroomLabel }}</span>
        </div>
        <div class="market-property-card__spec">
          <n-icon size="16"><water-outline /></n-icon>
          <span>{{ bathroomLabel }}</span>
        </div>
        <div class="market-property-card__spec">
          <n-icon size="16"><resize-outline /></n-icon>
          <span>{{ areaLabel }}</span>
        </div>
      </div>

      <div class="market-property-card__footer">
        <div class="market-property-card__listed">
          <n-icon size="14"><time-outline /></n-icon>
          <span>{{ listedLabel }}</span>
        </div>
        <n-button type="primary" @click="viewDetails">View Details</n-button>
      </div>
    </div>
  </n-card>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useMessage } from 'naive-ui';
import { useRoute, useRouter } from 'vue-router';
import {
  BedOutline,
  HeartOutline,
  ImageOutline,
  LocationOutline,
  ResizeOutline,
  ShareOutline,
  TimeOutline,
  WaterOutline,
} from '@vicons/ionicons5';

const props = defineProps({
  property: {
    type: Object,
    required: true,
  },
});

const router = useRouter();
const route = useRoute();
const message = useMessage();
const showImage = ref(Boolean(props.property?.image));

watch(
  () => props.property?.image,
  (value) => {
    showImage.value = Boolean(value);
  },
  { immediate: true }
);

const detailsPath = computed(() => {
  const tenant = route.params.tenant;
  return tenant ? `/${tenant}/property/${props.property.id}` : `/property/${props.property.id}`;
});

const displayType = computed(() => {
  const rawType = props.property.property_type || 'property';

  return String(rawType)
    .replace(/[-_]+/g, ' ')
    .replace(/\b\w/g, (char) => char.toUpperCase());
});

const formattedPrice = computed(() => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
  }).format(Number(props.property.price || 0));
});

const purposeLabel = computed(() => {
  return props.property.purpose === 'rent' ? 'Rent' : 'Sale';
});

const purposeSuffix = computed(() => {
  return props.property.purpose === 'rent' ? 'Monthly listing' : 'Asking price';
});

const bedroomLabel = computed(() => {
  const count = Number(props.property.bedrooms || 0);
  return count ? `${count} Bed${count === 1 ? '' : 's'}` : 'Studio layout';
});

const bathroomLabel = computed(() => {
  const count = Number(props.property.bathrooms || 0);
  return count ? `${count} Bath${count === 1 ? '' : 's'}` : 'Bath info soon';
});

const areaLabel = computed(() => {
  const area = Number(props.property.area || 0);
  return area ? `${new Intl.NumberFormat('en-US').format(area)} sq ft` : 'Area on request';
});

const descriptionPreview = computed(() => {
  const description = String(props.property.description || '').trim();

  if (!description) {
    return 'A professionally listed property with clear location and layout details ready for review.';
  }

  return description.length > 118 ? `${description.slice(0, 115)}...` : description;
});

const listedLabel = computed(() => {
  if (!props.property.created_at) {
    return 'Recently listed';
  }

  const createdAt = new Date(props.property.created_at);
  const diffInDays = Math.max(0, Math.floor((Date.now() - createdAt.getTime()) / 86400000));

  if (diffInDays === 0) {
    return 'Listed today';
  }

  if (diffInDays === 1) {
    return 'Listed 1 day ago';
  }

  if (diffInDays < 30) {
    return `Listed ${diffInDays} days ago`;
  }

  return `Listed ${createdAt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}`;
});

const handleImageError = () => {
  showImage.value = false;
};

const viewDetails = () => {
  router.push(detailsPath.value);
};

const saveProperty = () => {
  message.success('Saved for later review.');
};

const shareProperty = async () => {
  const url = new URL(detailsPath.value, window.location.origin).href;

  try {
    await navigator.clipboard.writeText(url);
    message.success('Property link copied.');
  } catch (error) {
    message.info(url);
  }
};
</script>

<style scoped>
.market-property-card {
  overflow: hidden;
  border-radius: 28px;
  background: rgba(255, 255, 255, 0.94);
  box-shadow: 0 22px 50px rgba(15, 23, 42, 0.08);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.market-property-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 30px 60px rgba(15, 23, 42, 0.12);
}

.market-property-card__media {
  position: relative;
  height: 250px;
  overflow: hidden;
  background: linear-gradient(135deg, #cbd5e1 0%, #94a3b8 100%);
}

.market-property-card__image,
.market-property-card__placeholder {
  width: 100%;
  height: 100%;
}

.market-property-card__image {
  object-fit: cover;
  transition: transform 0.4s ease;
}

.market-property-card:hover .market-property-card__image {
  transform: scale(1.04);
}

.market-property-card__placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: rgba(255, 255, 255, 0.92);
  font-weight: 600;
  letter-spacing: 0.01em;
}

.market-property-card__overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(15, 23, 42, 0.08) 0%, rgba(15, 23, 42, 0.6) 100%);
}

.market-property-card__top,
.market-property-card__purpose {
  position: absolute;
  z-index: 1;
}

.market-property-card__top {
  top: 16px;
  left: 16px;
  right: 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.market-property-card__share {
  color: #f8fafc;
  background: rgba(15, 23, 42, 0.28) !important;
}

.market-property-card__purpose {
  left: 16px;
  bottom: 16px;
  padding: 10px 14px;
  border-radius: 999px;
  background: rgba(15, 23, 42, 0.52);
  color: #f8fafc;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.market-property-card__body {
  padding: 22px;
}

.market-property-card__price-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.market-property-card__price {
  font-size: 1.7rem;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: #102a43;
}

.market-property-card__subline {
  margin-top: 4px;
  color: #486581;
  font-size: 0.88rem;
}

.market-property-card__save {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border: none;
  border-radius: 50%;
  background: #f0fdf4;
  color: #0f766e;
  cursor: pointer;
}

.market-property-card__title {
  margin: 16px 0 8px;
  font-size: 1.3rem;
  line-height: 1.2;
  color: #102a43;
}

.market-property-card__location {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #486581;
  font-size: 0.94rem;
}

.market-property-card__description {
  margin: 16px 0 18px;
  color: #52606d;
  line-height: 1.7;
  min-height: 72px;
}

.market-property-card__specs {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  padding: 16px 0;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
}

.market-property-card__spec {
  display: flex;
  flex-direction: column;
  gap: 6px;
  color: #334e68;
  font-size: 0.9rem;
}

.market-property-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-top: 18px;
}

.market-property-card__listed {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #52606d;
  font-size: 0.88rem;
}

@media (max-width: 640px) {
  .market-property-card__media {
    height: 220px;
  }

  .market-property-card__body {
    padding: 18px;
  }

  .market-property-card__specs {
    grid-template-columns: 1fr;
  }

  .market-property-card__footer {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
