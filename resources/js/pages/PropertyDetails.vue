<template>
<div class="container">

<n-button secondary @click="$router.go(-1)">← Back</n-button>

<n-grid :cols="2" :x-gap="30" style="margin-top:20px">

<n-grid-item>
<n-card hoverable>
<n-carousel :autoplay="true" :dot-placement="'bottom'">
<n-carousel-item v-for="img in property.images" :key="img">
<img :src="img" class="img"/>
</n-carousel-item>
</n-carousel>
</n-card>
</n-grid-item>

<n-grid-item>
<n-space vertical size="large">
<h2>{{property.title}}</h2>
<n-text depth="3">📍 {{property.location}}</n-text>
<h2 style="color:#18a058">${{formatPrice(property.price)}}</h2>
<n-space>
<n-tag>{{property.bedrooms}} Beds</n-tag>
<n-tag>{{property.bathrooms}} Baths</n-tag>
<n-tag>{{property.area}} m²</n-tag>
<n-tag :type="property.purpose==='sale'?'error':'success'">For {{property.purpose}}</n-tag>
</n-space>

<h3>Description</h3>
<n-text>{{property.description}}</n-text>

<h3>Amenities</h3>
<n-space>
<n-tag v-for="a in property.amenities" :key="a" type="success">{{a}}</n-tag>
</n-space>

<n-space>
<n-button type="primary" @click="inquire">Inquire Now</n-button>
<n-button @click="visit">Schedule Visit</n-button>
</n-space>

</n-space>
</n-grid-item>

</n-grid>
</div>
</template>

<script>
import { useRoute } from "vue-router";
import { useMessage } from "naive-ui";

export default {
setup(){
const route = useRoute();
const message = useMessage();
const property={
  id:route.params.id,
  title:"Luxury Beachfront Villa",
  location:"Miami Beach, FL",
  price:1250000,
  bedrooms:4,
  bathrooms:3,
  area:350,
  purpose:"sale",
  images:[
    "https://images.unsplash.com/photo-1613977257363-707ba9348227?w=800",
    "https://images.unsplash.com/photo-1505691938895-1758d7feb511?w=800",
    "https://images.unsplash.com/photo-1560185127-6e6e3a3e1eb2?w=800"
  ],
  description:"Beautiful modern property located in a prime area with swimming pool, gym, and parking.",
  amenities:["Swimming Pool","Gym","Parking","Air Conditioning"]
};

const formatPrice=(price)=>price.toString().replace(/\B(?=(\d{3})+(?!\d))/g,",");
const inquire=()=>message.success(`Inquiry sent for ${property.title}`);
const visit=()=>message.info(`Visit scheduled for ${property.title}`);

return { property, formatPrice, inquire, visit };
}
}
</script>

