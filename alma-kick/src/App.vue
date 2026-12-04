<script setup>
  import Header from './components/Header.vue'
  import Footer from './components/Footer.vue'
  import UserProfile from './components/UserProfile.vue'
  import AdminProfile from './components/AdminProfile.vue';
</script>

<template>
  <div id = app>
    <Header />

    <Footer />
  </div>

</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
