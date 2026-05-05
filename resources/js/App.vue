<template>
  <n-config-provider :theme="theme" :theme-overrides="themeOverrides">
    <n-message-provider>
      <n-dialog-provider>
        <n-loading-bar-provider>
          <!-- Public site layout with navbar & footer -->
          <div
            class="app-wrapper"
            v-if="!$route.meta.isAdmin && !$route.meta.isAuth && !$route.path.includes('404')"
          >
            <nav-header />
            <main class="main-content">
              <router-view v-slot="{ Component }">
                <transition name="fade" mode="out-in">
                  <component :is="Component" />
                </transition>
              </router-view>
            </main>
            <app-footer />
          </div>

          <!-- Standalone layouts (admin + auth pages) -->
          <router-view v-else />
        </n-loading-bar-provider>
      </n-dialog-provider>
    </n-message-provider>
  </n-config-provider>
</template>

<script setup>
import { ref } from 'vue'
import { darkTheme, useThemeVars } from 'naive-ui'
import NavHeader from './components/Navbar.vue'
import AppFooter from './components/Footer.vue'

const theme = ref(null)

const themeOverrides = {
  common: {
    primaryColor: '#18a058',
    primaryColorHover: '#1eb76b',
    primaryColorPressed: '#13854a',
    primaryColorSuppl: '#1eb76b'
  }
}
</script>

