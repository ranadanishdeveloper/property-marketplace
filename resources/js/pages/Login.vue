<template>
  <div class="auth-page">
    <div class="auth-gradient-bg"></div>
    <div class="auth-container">
      <div class="auth-card">
        <div class="auth-card-left">
          <div class="brand-badge">
            <span class="brand-logo">W</span>
            <span class="brand-text">WesilaConnect</span>
          </div>
          <h1 class="auth-title">Sign in to your workspace</h1>
          <p class="auth-subtitle">
            Access your organization dashboard, manage vendors, sellers, and buyers from a single panel.
          </p>
          <ul class="auth-highlights">
            <li>Centralized organization management</li>
            <li>Track properties and services</li>
            <li>Secure, role-based access</li>
          </ul>
          <div class="auth-meta">
            <span class="pill">Organization Admin Portal</span>
          </div>
        </div>

        <div class="auth-card-right">
          <div class="auth-form-header">
            <h2>{{ showTenantSelection ? 'Select Organization' : 'Organization Admin Login' }}</h2>
            <p>{{ showTenantSelection ? 'Choose which organization dashboard to access' : 'Sign in to manage your organization workspace' }}</p>
          </div>

          <n-form
            v-if="!showTenantSelection"
            ref="formRef"
            :model="formValue"
            :rules="rules"
            size="large"
          >
            <n-form-item path="email" label="Email">
              <n-input v-model:value="formValue.email" placeholder="you@example.com" />
            </n-form-item>
            
            <n-form-item v-if="!otpRequired" path="password" label="Password">
              <n-input
                v-model:value="formValue.password"
                type="password"
                show-password-on="click"
                placeholder="********"
              />
            </n-form-item>

            <n-form-item v-if="otpRequired" path="otp" label="One-Time Password (OTP)">
              <n-input
                v-model:value="formValue.otp"
                placeholder="Enter 6-digit OTP"
              />
            </n-form-item>
            
            <div class="form-actions">
              <n-button type="primary" block size="large" :loading="loading" @click="handleLogin">
                {{ otpRequired ? 'Verify OTP' : 'Sign In' }}
              </n-button>
            </div>
          </n-form>

          <div v-else class="tenant-selection-container">
            <div class="tenant-list">
              <div 
                v-for="tenantItem in tenants" 
                :key="tenantItem.id" 
                class="tenant-item"
                @click="selectTenant(tenantItem)"
              >
                <div class="tenant-info">
                  <div class="tenant-name">{{ tenantItem.name }}</div>
                  <div class="tenant-domain">{{ tenantItem.domain }}</div>
                </div>
                <n-button type="primary" quaternary circle>
                  <template #icon>
                    <span>→</span>
                  </template>
                </n-button>
              </div>
            </div>
            
            <n-button quaternary block @click="showTenantSelection = false" style="margin-top: 16px;">
              Back to Login
            </n-button>
          </div>

          <div class="auth-footer" v-if="!showTenantSelection">
            <p>
              Don't have an organization yet?
              <router-link to="/signup">Create an organization</router-link>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useMessage } from 'naive-ui';
import axios from 'axios';

const router = useRouter();
const message = useMessage();
const formRef = ref(null);
const loading = ref(false);
const showTenantSelection = ref(false);
const tenants = ref([]);

const formValue = ref({
  email: '',
  password: '',
  otp: ''
});

const otpRequired = ref(false);

const rules = {
  email: [
    { required: true, message: 'Please input your email', trigger: 'blur' },
    { type: 'email', message: 'Please enter a valid email', trigger: 'blur' }
  ],
  password: [
    { required: true, message: 'Please input your password', trigger: 'blur' },
    { min: 6, message: 'Password length should be at least 6 characters', trigger: 'blur' }
  ],
  otp: [
    { required: true, message: 'Please input the OTP', trigger: 'blur' },
    { min: 6, max: 6, message: 'OTP must be 6 digits', trigger: 'blur' }
  ]
};

const handleAuthResponse = (response) => {
    const data = response.data;
    const user = data.user;

    // If user has multiple tenants, show selection screen
    if (data.has_multiple_tenants && data.owned_tenants) {
        tenants.value = data.owned_tenants;
        showTenantSelection.value = true;
        // We still save the token and user but don't redirect yet
        localStorage.setItem('user', JSON.stringify(user));
        localStorage.setItem('token', data.token);
        return;
    }

    localStorage.setItem('user', JSON.stringify(user));
    localStorage.setItem('token', data.token);

    // Redirect based on user type
    if (user.role === 'super_admin') {
      message.success('Login successful!');
      router.push('/admin/dashboard');
    } else if (user.role === 'owner') {
      message.success('Login successful!');
      // If single tenant, store it and redirect
      if (data.tenant_id) {
          localStorage.setItem('tenant_id', data.tenant_id);
          window.location.assign(`/${data.tenant_id}/org/dashboard`);
      } else {
          // This case should be handled by showTenantSelection
          console.warn('No tenant ID provided for org owner');
      }
    } else {
      // For vendor, seller, buyer - redirect to organization portal
      message.success('Login successful!');
      router.push('/user/dashboard');
    }
};

const selectTenant = (tenantItem) => {
    loading.value = true;
    axios.post('/api/select-organization', {
        tenant_id: tenantItem.id
    })
    .then(response => {
        localStorage.setItem('tenant_id', tenantItem.id);
        message.success(`Entering ${tenantItem.name}...`);
        const redirectUrl = response.data.redirect_url;
        if (redirectUrl) {
          window.location.assign(redirectUrl);
        } else {
          // Fallback construction
          const slug = response.data.tenant_id || data.tenant_id;
          window.location.assign(slug ? `/${slug}/org/dashboard` : '/');
        }
    })
    .catch(error => {
        console.error(error);
        message.error(error.response?.data?.message || 'Failed to select organization');
    })
    .finally(() => {
        loading.value = false;
    });
};

const handleLogin = (e) => {
  e.preventDefault();
  formRef.value?.validate((errors) => {
    if (!errors) {
      loading.value = true;
      
      if (otpRequired.value) {
          // Verify OTP - get CSRF cookie first
          axios.get('/sanctum/csrf-cookie').then(() => {
              axios.post('/api/verify-otp', {
                  email: formValue.value.email,
                  otp: formValue.value.otp,
                  portal: 'org_admin'
              })
              .then(handleAuthResponse)
              .catch(error => {
                  console.error(error);
                  message.error(error.response?.data?.message || 'OTP Verification failed');
              })
              .finally(() => {
                  loading.value = false;
              });
          });
      } else {
          // Initial Login - get CSRF cookie first
          axios.get('/sanctum/csrf-cookie').then(() => {
              axios.post('/api/login', {
                  email: formValue.value.email,
                  password: formValue.value.password,
                  portal: 'org_admin'
              })
                .then(response => {
                    if (response.data.otp_required) {
                        otpRequired.value = true;
                        message.info('Please enter the OTP sent to your email.');
                    } else {
                        handleAuthResponse(response);
                    }
                })
                .catch(error => {
                  console.error(error);
                  message.error(error.response?.data?.message || 'Login failed');
                })
                .finally(() => {
                  loading.value = false;
                });
          });
      }
    }
  });
};
</script>

<style scoped>
.tenant-selection-container {
  margin-top: 20px;
}

.tenant-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.tenant-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.tenant-item:hover {
  background: rgba(255, 255, 255, 0.1);
  border-color: var(--primary-color);
  transform: translateY(-2px);
}

.tenant-name {
  font-weight: 600;
  font-size: 1.1rem;
  color: var(--n-text-color);
}

.tenant-domain {
  font-size: 0.85rem;
  color: rgba(255, 255, 255, 0.5);
}
</style>
