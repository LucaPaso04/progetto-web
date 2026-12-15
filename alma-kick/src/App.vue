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
  import MatchDetail from './components/MatchDetail.vue';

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

  if(!window.location.hash){
    window.location.hash = '#/';
  }

  //Route base a pagina welcome
  const currentPath = ref(window.location.hash || '#/');

  function updatePath(){
    currentPath.value = window.location.hash || '#/';
  }

  //Eseguito ogni volta che il componente viene montato nel DOM
  onMounted(() => {
    window.addEventListener('hashchange', updatePath);
  });

  //Eseguito quando un componente viene rimosso dal DOM
  onUnmounted(() => {
    window.removeEventListener('hashchange', updatePath);
  });

  /*
  window.addEventListener('hashchange', () => {
    currentPath.value = window.location.hash
  })
  */

  // Computed property per ottenere l'ID della partita dalla route corrente
  const matchId = computed(() => {
    const path = currentPath.value.slice(1) || '/'
    const match = path.match(/^\/Match\/(\d+)$/)
    return match ? match[1] : null
  })

  // Computed property per determinare quale componente visualizzare in base alla route corrente
  const currentView = computed(() => {
    if (matchId.value) return MatchDetail
    return routes[currentPath.value.slice(1) || '/'] || NotFound
  })

</script>

<template>
  <div id = app class="min-vh-100 d-flex flex-column">
    <Header />
      <main class="flex-grow-1 d-flex flex-column main-content">
        <component :is="currentView" v-bind="matchId ? { matchId } : {}" />
      </main>
    <Footer />
  </div>
</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
