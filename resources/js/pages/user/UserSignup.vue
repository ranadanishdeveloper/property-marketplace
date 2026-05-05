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
          <h1 class="auth-title">Join as a {{ roleLabel }}</h1>
          <p class="auth-subtitle">
            Create your {{ roleType }} account to access your dashboard and connect with others.
          </p>
          <ul class="auth-highlights">
            <li>Create your {{ roleType }} profile</li>
            <li>Access your dashboard</li>
            <li>Connect with buyers, sellers & vendors</li>
          </ul>
          <div class="auth-meta">
            <span class="pill user-pill">{{ roleLabel }} Registration</span>
          </div>
        </div>

        <div class="auth-card-right">
          <div class="auth-form-header">
            <h2 class="user-heading">Create {{ roleLabel }} Account</h2>
            <p>Sign up as a {{ roleType }}</p>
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

            <n-form-item v-if="!otpRequired && !isExistingUser" path="name" label="Full Name">
              <n-input v-model:value="formValue.name" placeholder="John Doe" />
            </n-form-item>

            <n-form-item v-if="!otpRequired && !hasAllRoles" path="password" label="Password">
              <n-input
                v-model:value="formValue.password"
                type="password"
                show-password-on="click"
                placeholder="********"
              />
            </n-form-item>

            <div v-if="isExistingUser && !otpRequired" class="existing-user-note">
              <p>Recognized: You already have an account. We'll add this role to your existing profile.</p>
            </div>

            <n-form-item v-if="!otpRequired && !hasAllRoles" path="role" label="Account Type">
              <n-select
                v-model:value="formValue.role"
                :options="filteredRoleOptions"
                placeholder="Select your role"
              />
            </n-form-item>

            <div v-if="hasAllRoles && !otpRequired" class="existing-user-note role-warning">
              <p>Maximum Roles Reached: This account already has Buyer, Seller, and Vendor roles in this organization.</p>
            </div>

            <div v-if="otpRequired" path="otp" label="One-Time Password (OTP)">
              <n-input v-model:value="formValue.otp" placeholder="Enter 6-digit OTP" />
            </div>

            <div class="form-actions">
              <n-button v-if="!hasAllRoles" type="primary" class="user-submit-btn" block size="large" :loading="loading" @click="handleSignup">
                {{ otpRequired ? 'Verify OTP & Login' : 'Create Account' }}
              </n-button>
              
              <n-button v-if="hasAllRoles" type="primary" ghost block size="large" @click="router.push(`/${tenant}/login/user`)">
                Go to Login
              </n-button>
            </div>
          </n-form>

          <div class="auth-footer">
            <p>
              Already have an account?
              <router-link :to="`/${tenant}/login/user`" class="user-link">Sign in</router-link>
            </p>
            <p style="margin-top: 8px; font-size: 0.9em;">
              <router-link to="/signup" class="admin-link">Create an Organization</router-link>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useMessage } from 'naive-ui';
import axios from 'axios';
import { getWorkspacePathForUser, navigateToWorkspacePath } from '../../utils/organizationContext';

const router = useRouter();
const route = useRoute();
const message = useMessage();
const formRef = ref(null);
const loading = ref(false);
const otpRequired = ref(false);
const isExistingUser = ref(false);
const existingRoles = ref([]);
const tenant = ref('');

const formValue = ref({
  name: '',
  email: '',
  password: '',
  role: 'buyer',
  otp: ''
});

const roleOptions = [
  { label: 'Buyer', value: 'buyer' },
  { label: 'Seller', value: 'seller' },
  { label: 'Vendor', value: 'vendor' }
];

onMounted(() => {
  if (route.params.tenant) {
    tenant.value = route.params.tenant;
  }
  if (route.query.role) {
    formValue.value.role = route.query.role;
  }
});

let checkTimeout = null;
watch(() => formValue.value.email, (newEmail) => {
  // Clear previous timeout
  if (checkTimeout) clearTimeout(checkTimeout);
  
  // Reset existing user state if email is too short or invalid
  if (!newEmail || !newEmail.includes('@') || newEmail.length < 5) {
    isExistingUser.value = false;
    return;
  }

  // Debounce API call
  checkTimeout = setTimeout(async () => {
    try {
      const response = await axios.post('/api/user/check-email', {
        email: newEmail,
        tenant: tenant.value
      });
      isExistingUser.value = response.data.exists;
      existingRoles.value = response.data.roles || [];

      // If existing user already has the current selected role, try to switch to an available one
      if (isExistingUser.value && existingRoles.value.includes(formValue.value.role)) {
        const available = roleOptions.find(opt => !existingRoles.value.includes(opt.value));
        if (available) {
          formValue.value.role = available.value;
        }
      }
    } catch (error) {
      console.error('Email check failed', error);
      isExistingUser.value = false;
    }
  }, 500); // 500ms delay
});

const filteredRoleOptions = computed(() => {
  if (!isExistingUser.value) return roleOptions;
  return roleOptions.filter(opt => !existingRoles.value.includes(opt.value));
});

const hasAllRoles = computed(() => {
  return isExistingUser.value && filteredRoleOptions.value.length === 0;
});

const roleLabel = computed(() => {
  const labels = {
    vendor: 'Vendor',
    seller: 'Seller',
    buyer: 'Buyer'
  };
  return labels[formValue.value.role] || 'User';
});

const roleType = computed(() => {
  return formValue.value.role;
});

const rules = computed(() => {
  const baseRules = {
    email: [
      { required: true, message: 'Please input your email', trigger: 'blur' },
      { type: 'email', message: 'Please enter a valid email', trigger: 'blur' }
    ],
    role: [
      { required: true, message: 'Please select your account type', trigger: 'change' }
    ],
    otp: [
      { required: true, message: 'Please input the OTP', trigger: 'blur' },
      { min: 6, max: 6, message: 'OTP must be 6 digits', trigger: 'blur' }
    ]
  };

    baseRules.password = [
      { required: true, message: 'Please input your password', trigger: 'blur' },
      { min: 6, message: 'Password length should be at least 6 characters', trigger: 'blur' }
    ];

    if (!isExistingUser.value) {
      baseRules.name = [
        { required: true, message: 'Please input your name', trigger: 'blur' }
      ];
    }

  return baseRules;
});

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
                  portal: 'tenant_user'
              })
              .then(response => {
                  const user = response.data.user;
                  const token = response.data.token;
                  localStorage.setItem('user', JSON.stringify(user));
                  localStorage.setItem('token', token);
                  message.success('Login successful!');
                  router.push(`/${tenant.value}/`);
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
              axios.post('/api/user/signup', {
                  name: formValue.value.name,
                  email: formValue.value.email,
                   password: formValue.value.password,
                  existing_user: isExistingUser.value,
                  role: formValue.value.role,
                  tenant: tenant.value,
                  portal: 'tenant_user'
              })
                .then(response => {
                  if (response.data.otp_required) {
                      otpRequired.value = true;
                      message.info('Account created. Please enter the OTP sent to your email.');
                  } else {
                      const userData = response.data.user;
                      userData.role = formValue.value.role;
                      userData.tenant_id = response.data.tenant_id;
                      localStorage.setItem('user', JSON.stringify(userData));
                      localStorage.setItem('token', response.data.token);
                      message.success('Account created successfully!');
                      navigateToWorkspacePath(getWorkspacePathForUser(userData, tenant.value), router);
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
.existing-user-note.role-warning {
  background: rgba(239, 68, 68, 0.1);
  border-color: rgba(239, 68, 68, 0.2);
}

.existing-user-note.role-warning p {
  color: #991b1b;
}
</style>
