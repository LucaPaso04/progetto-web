<script setup>

</script>

<template>
  <!--Template W3 School https://www.w3schools.com/htmlcss/htmlcss_project_landing_page.asp-->
  <div class="hero">
    <h1>Alma Kick</h1>
    <!--Da sistemare cosa c'è scritto-->
    <p class="subhead">Trova la tua partita di calcetto</p>
    <div class="buttons">
      <RouterLink class="btn btn-primary" to="/Register">Iscriviti</RouterLink>
      <RouterLink class="btn btn-primary" to="/Login">Accedi</RouterLink>
    </div>
  </div>
</template>

<style scoped>
  @import '../assets/welcome.css';
</style>