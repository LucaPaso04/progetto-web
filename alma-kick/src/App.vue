<script setup>
  import Header from './components/Header.vue'
  import Footer from './components/Footer.vue'
  import UserProfile from './components/user_profile.vue/index.js'
  import AdminProfile from './components/admin_profile.vue/index.js';
</script>

<template>
  <div id = app>
    <Header />

    <!--<UserProfile />-->
    <AdminProfile/>

    <Footer />
  </div>

</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
