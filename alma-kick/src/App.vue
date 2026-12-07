<script setup>
  import { ref , computed, onMounted, onUnmounted } from 'vue';
  import Header from './components/Header.vue'
  import Footer from './components/Footer.vue'
  import Welcome from './components/Welcome.vue'
  import Login from './components/Login.vue'
  import Register from './components/Register.vue'
  import UserProfile from './components/UserProfile.vue'
  import AdminProfile from './components/AdminProfile.vue';
  import NotFound from './components/NotFound.vue';

  const isLogged = ref('logged');
  const user_type = ref('user');
  localStorage.setItem('user_type', 'admin');
  if(localStorage.getItem('user_type') === 'admin'){
    user_type.value = "admin";
  }
  else{
    user_type.value = "user";
  }

  const routes = {
    '/': Welcome,
    '/Login' : Login,
    '/Register' : Register,
    '/User': UserProfile,
    '/Admin' : AdminProfile
  }

  const currentPath = ref(window.location.hash)

  function updatePath(){
    currentPath.value = window.location.hash;
  }

  //Eseguito ogni volta che il componente viene montato nel DOM
  onMounted(() => {
    window.addEventListener('hashchange', updatePath);
  });

  //Eseguito quando un componente viene rimosso dal DOM
  onUnmounted(() => {
    window.removeEventListener('hashchange', updatePath);
  });

  window.addEventListener('hashchange', () => {
    currentPath.value = window.location.hash
  })

  const currentView = computed(() => {
    return routes[currentPath.value.slice(1) || '/'] || NotFound
  })

</script>

<template>
  <div id = app class="min-vh-100 d-flex flex-column">
    <Header />
      <main class="flex-grow-1 d-flex flex-column">
        <component :is="currentView" />
      </main>
    <Footer />
  </div>
</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
