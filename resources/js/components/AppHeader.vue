<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

import { CHeader, CContainer } from '@coreui/vue';

import { CIcon } from '@coreui/icons-vue';

import { cilMenu, cilSearch, cilEnvelopeClosed, cilBell } from '@coreui/icons';

import AppHeaderDropdownAccnt from '@/components/AppHeaderDropdownAccnt.vue';
import { useSidebarStore } from '@/stores/sidebar.js';

const sidebar = useSidebarStore();

const searchQuery = ref('');
const isScrolled = ref(false);

const handleScroll = () => {
  isScrolled.value = window.scrollY > 0;
};

const handleSearch = () => {
  if (!searchQuery.value.trim()) return;

  console.log('Search:', searchQuery.value);

  // Connect your search API here.
};

const openMessages = () => {
  // Add messages navigation here.
};

const openNotifications = () => {
  // Add notifications navigation here.
};

onMounted(() => {
  window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
  <CHeader position="sticky" class="pori-header-wrapper" :class="{ 'pori-header-scrolled': isScrolled }">
    <CContainer fluid class="pori-topbar">
      <!-- =====================================
           LEFT SECTION
      ====================================== -->

      <div class="pori-topbar-left">
        <!-- Hamburger -->
        <button type="button" class="pori-mobile-toggle" aria-label="Toggle sidebar" @click="sidebar.toggleVisible()">
          <CIcon :icon="cilMenu" />
        </button>

        <!-- Page Heading -->
        <div class="pori-page-heading">
          <h1 class="pori-page-title">Dashboard</h1>

          <div class="pori-breadcrumb">Dashboard</div>
        </div>
      </div>

      <!-- =====================================
           RIGHT SECTION
      ====================================== -->

      <div class="pori-topbar-right">
        <!-- Search -->
        <div class="pori-search">
          <CIcon :icon="cilSearch" class="pori-search-icon" />

          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search anything..."
            aria-label="Search anything"
            @keyup.enter="handleSearch" />
        </div>

        <!-- Email -->
        <button type="button" class="pori-header-icon" title="Messages" aria-label="Messages" @click="openMessages">
          <CIcon :icon="cilEnvelopeClosed" />
        </button>

        <!-- Notifications -->
        <button
          type="button"
          class="pori-header-icon pori-notification"
          title="Notifications"
          aria-label="Notifications"
          @click="openNotifications">
          <CIcon :icon="cilBell" />

          <span class="pori-notification-dot"></span>
        </button>

        <!-- Account Dropdown -->
        <div class="pori-profile">
          <AppHeaderDropdownAccnt />
        </div>
      </div>
    </CContainer>
  </CHeader>
</template>
