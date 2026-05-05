<template>
  <div class="auth-page user-auth">
    <div class="user-gradient"></div>
    <div class="auth-container">
      <div class="auth-card">
        <div class="auth-card-left user-side">
          <div class="brand-badge">
            <span class="brand-logo">W</span>
            <span class="brand-text">WesilaConnect</span>
          </div>
          <h1 class="auth-title">Welcome back</h1>
          <p class="auth-subtitle">
            Sign in to access your dashboard and manage your activities.
          </p>
          <ul class="auth-highlights">
            <li>View dashboard</li>
            <li>Manage your profile</li>
            <li>Secure, role-based access</li>
          </ul>
          <div class="auth-meta">
            <span class="pill user-pill">User Portal</span>
          </div>
        </div>

        <div class="auth-card-right">
          <div class="auth-form-header">
            <h2 class="user-heading">Login</h2>
            <p>Sign in to your account</p>
          </div>

          <n-form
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
              <n-button type="primary" class="user-submit-btn" block size="large" :loading="loading" @click="handleLogin">
                {{ otpRequired ? 'Verify OTP' : 'Sign In' }}
              </n-button>
            </div>
          </n-form>

          <div class="auth-footer">
            <p>
              Don't have an account?
              <router-link :to="`/${tenant}/signup/user`" class="user-link">Create account</router-link>
            </p>
            <p style="margin-top: 8px; font-size: 0.9em;">
              <router-link to="/login" class="admin-link">Sign in as Organization Admin</router-link>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useMessage } from 'naive-ui';
import axios from 'axios';
import { getWorkspacePathForUser, navigateToWorkspacePath } from '../../utils/organizationContext';

const router = useRouter();
const route = useRoute();
const message = useMessage();
const formRef = ref(null);
const loading = ref(false);

const formValue = ref({
  email: '',
  password: '',
  otp: ''
});

const otpRequired = ref(false);
const tenant = ref('');

onMounted(() => {
  if (route.params.tenant) {
    tenant.value = route.params.tenant;
  }
  if (route.query.role) {
    role.value = route.query.role;
  }
});

const role = ref('buyer');

const roleLabel = computed(() => {
  const labels = {
    vendor: 'Vendor',
    seller: 'Seller',
    buyer: 'Buyer'
  };
  return labels[role.value] || 'User';
});

const roleType = computed(() => {
  return role.value;
});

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
    const user = response.data.user;
    const token = response.data.token;
    const tenantId = response.data.tenant_id;
    
    // Add tenant_id to user object
    if (tenantId) {
        user.tenant_id = tenantId;
    }
    
    localStorage.setItem('user', JSON.stringify(user));
    localStorage.setItem('token', token);

    message.success('Login successful!');
    navigateToWorkspacePath(getWorkspacePathForUser(user, tenant.value), router);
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
                  portal: 'tenant_user'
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
                  role: role.value,
                  tenant: tenant.value,
                  portal: 'tenant_user'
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
