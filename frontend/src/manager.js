import { createApp } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import 'bootstrap/dist/css/bootstrap.min.css'
import './style.scss'
import ManagerApp from './components/ManagerApp.vue'
import ManagerPresets from './components/ManagerPresets.vue'
import ManagerProducts from './components/ManagerProducts.vue'
import PresetView from './components/PresetView.vue'

const router = createRouter({
  history: createWebHistory('/manager'),
  routes: [
    {
      path: '/',
      name: 'manager-presets',
      component: ManagerPresets,
      props: { tab: 'presets' },
    },
    {
      path: '/presets/:id(\\d+)',
      name: 'client-preset',
      component: PresetView,
      props: (route) => ({
        presetId: Number(route.params.id),
        backTo: route.query.from === 'products' ? 'manager-products' : 'manager-presets',
      }),
    },
    {
      path: '/products',
      name: 'manager-products',
      component: ManagerProducts,
      props: { tab: 'products' },
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/',
    },
  ],
})

createApp(ManagerApp).use(router).mount('#app')
