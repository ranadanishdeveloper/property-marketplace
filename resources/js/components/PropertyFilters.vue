<template>

<n-card>

<n-grid :cols="4" :x-gap="10">

<n-grid-item>
<n-input
v-model:value="search"
placeholder="Search location"
/>
</n-grid-item>

<n-grid-item>
<n-select
v-model:value="type"
:options="types"
placeholder="Property Type"
/>
</n-grid-item>

<n-grid-item>
<n-select
v-model:value="purpose"
:options="purposes"
placeholder="Purpose"
/>
</n-grid-item>

<n-grid-item>
<n-button type="primary" block @click="apply">
Search
</n-button>
</n-grid-item>

</n-grid>

</n-card>

</template>

<script>

export default{

emits:["search"],

data(){

return{

search:"",
type:"",
purpose:"",

types:[
{label:"Apartment",value:"apartment"},
{label:"Villa",value:"villa"},
{label:"House",value:"house"}
],

purposes:[
{label:"Sale",value:"sale"},
{label:"Rent",value:"rent"}
]

}

},

methods:{

apply(){

this.$emit("search",{
search:this.search,
type:this.type,
purpose:this.purpose
})

}

}

}
</script>