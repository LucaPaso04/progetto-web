<script setup>
  import { ref } from 'vue';
  import Header from './components/Header.vue'
  import Footer from './components/Footer.vue'
  import UserProfile from './components/UserProfile.vue'
  import AdminProfile from './components/AdminProfile.vue';


  const user_type = ref('user');
  localStorage.setItem('user_type', 'admin');
  if(localStorage.getItem('user_type') === 'admin'){
    user_type.value = "admin";
  }
  else{
    user_type.value = "user";
  }

</script>

<template>
  <div id = app>
    <Header />
        <AdminProfile v-if="user_type === 'admin'"/>
        <UserProfile v-else/>
    <Footer />
  </div>

</template>

<!-- DA SISTEMARE IN BASE ALLA PAGINA CARICATA, COMMON PER TUTTE-->
<style scoped>
  @import './assets/common.css';
</style>
