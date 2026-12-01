<script setup>
import { RouterLink } from 'vue-router';
import logo from '@/assets/images/poriseba-logo-transparent.png';
import { sygnet } from '@/assets/brand/sygnet';
import { AppSidebarNav } from '@/components/AppSidebarNav.js';
import { useSidebarStore } from '@/stores/sidebar.js';

import { CIcon  } from '@coreui/icons-vue';
import { cilAccountLogout, cilHeadphones } from '@coreui/icons';

const sidebar = useSidebarStore();
</script>

<template>
  <CSidebar
    class="pori-sidebar"
    colorScheme="light"
    position="fixed"
    :unfoldable="sidebar.unfoldable"
    :visible="sidebar.visible"
    @visible-change="(value) => sidebar.toggleVisible(value)">
    <!-- Logo -->
    <CSidebarHeader class="pori-sidebar-header">
      <RouterLink to="/" class="pori-logo">
        <img :src="logo" alt="Poriseba Logo" />
      </RouterLink>

      <CCloseButton class="d-lg-none" @click="sidebar.toggleVisible()" />
    </CSidebarHeader>

    <!-- Dynamic Navigation -->
    <div class="pori-sidebar-body">
      <AppSidebarNav />

      <!-- Support Card -->
      <div class="pori-sidebar-bottom">
        <div class="pori-support-icon">
          <CIcon :icon="cilHeadphones" />
        </div>

        <h6>Need assistance?</h6>

        <p>Our support team is ready to help you with any questions.</p>

        <RouterLink to="/help-support" class="pori-support-btn"> Contact Support </RouterLink>
      </div>
    </div>

    <!-- Logout -->
    <CSidebarFooter class="pori-sidebar-footer d-none d-lg-flex">
      <a href="/" class="pori-logout-link">
        <CIcon :icon="cilAccountLogout" />
        <span>Logout</span>
      </a>
    </CSidebarFooter>
  </CSidebar>
</template>
