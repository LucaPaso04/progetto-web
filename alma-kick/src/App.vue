<script setup>
  import { ref, onMounted } from 'vue';
  import Header from './components/Header.vue';
  import Footer from './components/Footer.vue';
  import Home from './components/Home.vue';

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

  onMounted(checkSession);
</script>

<template>
  <div id="app" class="min-vh-100 d-flex flex-column">
    <Header :user="currentUser" />
    <main class="flex-grow-1 d-flex flex-column main-content">
      <RouterView v-slot="{ Component, route }">
        <component
          :is="route.path === '/' && currentUser ? Home : Component"
          @login-effettuato="handleLogin"
        />
      </RouterView>
    </main>
    <Footer />
  </div>
</template>

<style scoped>
  @import './assets/common.css';
</style>