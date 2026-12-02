<script setup>
  import Header from './components/Header.vue'
  import Footer from './components/Footer.vue'
  import UserProfile from './user_profile.vue'
</script>

<template>
  <div id = app>
    <Header />

    <!--<UserProfile />-->

    <Footer />
  </div>

</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
