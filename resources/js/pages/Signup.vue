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
          <h1 class="auth-title">Create your organization in minutes</h1>
          <p class="auth-subtitle">
            Start with one free organization and scale up to multiple workspaces as your marketplace grows.
          </p>
          <ul class="auth-highlights">
            <li>1 free organization included</li>
            <li>Dedicated admin panel per organization</li>
            <li>Manage vendors, sellers & buyers</li>
          </ul>
          <div class="auth-meta">
            <span class="pill">Free to get started • No card required</span>
          </div>
        </div>

        <div class="auth-card-right">
          <div class="auth-form-header">
            <h2>Create your account</h2>
            <p>Sign up and create your first organization</p>
          </div>

          <n-form
            ref="formRef"
            :model="formValue"
            :rules="rules"
            size="large"
          >
            <n-form-item v-if="!otpRequired" path="email" label="Email">
              <n-input v-model:value="formValue.email" placeholder="you@example.com" />
            </n-form-item>

            <n-form-item v-if="!otpRequired" path="name" label="Full Name">
              <n-input v-model:value="formValue.name" placeholder="John Doe" :disabled="isExistingUser" />
            </n-form-item>

            <n-form-item v-if="!otpRequired" path="password" label="Password">
              <n-input
                v-model:value="formValue.password"
                type="password"
                show-password-on="click"
                placeholder="********"
              />
            </n-form-item>

            <div v-if="isExistingUser && !otpRequired" class="existing-user-note">
              <p>Recognized: You already have an account. Enter your password to add another organization to your account.</p>
            </div>

            <n-form-item v-if="!otpRequired" path="org_name" label="Organization Name">
              <n-input v-model:value="formValue.org_name" placeholder="Your Company LLC" />
            </n-form-item>

            <n-form-item v-if="otpRequired" path="otp" label="One-Time Password (OTP)">
              <n-input v-model:value="formValue.otp" placeholder="Enter 6-digit OTP" />
            </n-form-item>

            <div class="form-actions">
              <n-button type="primary" block size="large" :loading="loading" @click="handleSignup">
                {{ otpRequired ? 'Verify OTP & Login' : (isExistingUser ? 'Create Organization' : 'Create Account & Organization') }}
              </n-button>
            </div>
          </n-form>

          <div class="auth-footer">
            <p>
              Already have an account?
              <router-link to="/login">Sign in</router-link>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useMessage } from 'naive-ui';
import axios from 'axios';

const router = useRouter();
const message = useMessage();
const formRef = ref(null);
const loading = ref(false);
const otpRequired = ref(false);
const isExistingUser = ref(false);

const formValue = ref({
  name: '',
  email: '',
  password: '',
  org_name: '',
  otp: ''
});

let checkTimeout = null;
watch(() => formValue.value.email, (newEmail) => {
  if (checkTimeout) clearTimeout(checkTimeout);
  
  if (!newEmail || !newEmail.includes('@') || newEmail.length < 5) {
    isExistingUser.value = false;
    return;
  }

  checkTimeout = setTimeout(async () => {
    try {
      const response = await axios.post('/api/user/check-email', {
        email: newEmail
      });
      isExistingUser.value = response.data.exists;
      if (isExistingUser.value && response.data.name) {
          formValue.value.name = response.data.name;
      }
    } catch (error) {
      console.error('Email check failed', error);
      isExistingUser.value = false;
    }
  }, 500);
});

const rules = {
  name: [
    { required: true, message: 'Please input your name', trigger: 'blur' }
  ],
  email: [
    { required: true, message: 'Please input your email', trigger: 'blur' },
    { type: 'email', message: 'Please enter a valid email', trigger: 'blur' }
  ],
  password: [
    { required: true, message: 'Please input your password', trigger: 'blur' },
    { min: 6, message: 'Password length should be at least 6 characters', trigger: 'blur' }
  ],
  org_name: [
    { required: true, message: 'Please input your organization name', trigger: 'blur' }
  ],
  otp: [
    { required: true, message: 'Please input the OTP', trigger: 'blur' },
    { min: 6, max: 6, message: 'OTP must be 6 digits', trigger: 'blur' }
  ]
};

const handleSignup = (e) => {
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
              .then(response => {
                  const user = response.data.user;
                  localStorage.setItem('user', JSON.stringify(user));
                  message.success('Login successful!');
                  const slug = response.data.tenant_id || user.tenant_id || localStorage.getItem('tenant_id');
                  window.location.assign(slug ? `/${slug}/org/dashboard` : '/');
              })
              .catch(error => {
                  console.error(error);
                  message.error(error.response?.data?.message || 'OTP Verification failed');
              })
              .finally(() => {
                  loading.value = false;
              });
          });
      } else {
          // Signup - get CSRF cookie first
          axios.get('/sanctum/csrf-cookie').then(() => {
              axios.post('/api/signup', {
                ...formValue.value,
                portal: 'org_admin'
              })
                .then(response => {
                  if (response.data.otp_required) {
                      otpRequired.value = true;
                      message.info('Organization creation initiated. Please enter the OTP sent to your email.');
                  } else {
                      // Fallback for unexpected success without OTP
                      localStorage.setItem('user', JSON.stringify(response.data.user));
                      message.success('Organization created successfully!');
                      const slug = response.data.tenant_id || localStorage.getItem('tenant_id');
                      window.location.assign(slug ? `/${slug}/org/dashboard` : '/');
                  }
                })
                .catch(error => {
                  console.error(error);
                  message.error(error.response?.data?.message || 'Signup failed');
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
.existing-user-note {
  background: rgba(16, 185, 129, 0.1);
  border: 1px solid rgba(16, 185, 129, 0.2);
  padding: 12px;
  border-radius: 8px;
  margin-bottom: 24px;
}

.existing-user-note p {
  color: #047857;
  font-size: 0.9rem;
  margin: 0;
  line-height: 1.4;
}
</style>
