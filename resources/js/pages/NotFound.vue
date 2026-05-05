<template>
  <div class="not-found">
    <div class="container text-center py-20">
      <h1 class="text-6xl font-bold text-gray-800 mb-4">404</h1>
      <h2 class="text-2xl font-semibold mb-6">Page Not Found</h2>
      <p class="text-gray-600 mb-8">
        The organization or page you are looking for does not exist or has been removed.
      </p>
      <button @click="$router.push('/')" class="btn-primary">
        Go Back Home
      </button>
    </div>
  </div>
</template>

<style scoped>
.not-found {
  min-height: calc(100vh - 200px);
  display: flex;
  align-items: center;
  justify-content: center;
}
.btn-primary {
  background-color: #2563eb;
  color: white;
  padding: 10px 20px;
  border-radius: 6px;
  border: none;
  cursor: pointer;
}
.btn-primary:hover {
  background-color: #1d4ed8;
}
</style>
