<script setup>
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <div>
    <h1 class="h3 mb-3">Manager dashboard</h1>

    <ul class="nav nav-tabs mb-4">
      <li class="nav-item">
        <RouterLink
          :to="{ name: 'manager-presets' }"
          class="nav-link"
          exact-active-class="active"
        >
          Presets
        </RouterLink>
      </li>
      <li class="nav-item">
        <RouterLink
          :to="{ name: 'manager-products' }"
          class="nav-link"
          exact-active-class="active"
        >
          Products
        </RouterLink>
      </li>
    </ul>

    <RouterView />
  </div>
</template>
