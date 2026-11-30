import { createApp } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import 'bootstrap/dist/css/bootstrap.min.css'
import './style.scss'
import ClientApp from './components/ClientApp.vue'
import ClientCatalog from './components/ClientCatalog.vue'
import PresetView from './components/PresetView.vue'

const router = createRouter({
  history: createWebHistory('/client'),
  routes: [
    {
      path: '/',
      name: 'client-catalog',
      component: ClientCatalog,
    },
    {
      path: '/presets/:id(\\d+)',
      name: 'client-preset',
      component: PresetView,
      props: (route) => ({
        presetId: Number(route.params.id),
        backTo: 'client-catalog',
      }),
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/',
    },
  ],
})

createApp(ClientApp).use(router).mount('#app')
