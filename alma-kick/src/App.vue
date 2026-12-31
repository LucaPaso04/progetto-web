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
  import Home from './components/Home.vue';
  import CreateMatch from './components/CreateMatch.vue';
  import Matches from './components/Matches.vue';
  import Friends from './components/Friends.vue';

  const currentUser = ref(null);

  function handleLogin(userData) {
    currentUser.value = userData;
  }

  // Funzione per verificare la sessione dell'utente
  async function checkSession() {
    try {
      const response = await fetch('/progetto-web/alma-kick/backend/api/user/profile', {
        credentials: 'include',
      });
      if (response.ok) {
        const data = await response.json();
        currentUser.value = data.user;
      }
    } catch {
      currentUser.value = null;
    }
  }

  const routes = {
    '/': Welcome,
    '/Login' : Login,
    '/Register' : Register,
    '/User': UserProfile,
    '/Admin' : AdminProfile,
    '/CreateMatch' : CreateMatch,
    '/Matches' : Matches,
    '/Friends' : Friends,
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
    checkSession();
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
    const path = currentPath.value.slice(1) || '/'
    if (path === '/') {
      return currentUser.value ? Home : Welcome
    }
    return routes[path] || NotFound
  })

</script>

<template>
  <div id = app class="min-vh-100 d-flex flex-column">
    <Header :user="currentUser" />
      <main class="flex-grow-1 d-flex flex-column main-content">
          <component
            :is="currentView"
            v-bind="matchId ? { matchId } : {}"
            @login-effettuato="handleLogin"
          />
      </main>
    <Footer />
  </div>
</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
