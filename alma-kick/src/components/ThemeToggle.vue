<script setup>
    import { ref } from 'vue'
    
    const isDark = ref(false)
    const htmlElement = document.documentElement;

    function toggleTheme(){
        if(isDark.value){
            htmlElement.setAttribute('data-bs-theme', 'light');
            isDark.value = false;
        }
        else{
            htmlElement.setAttribute('data-bs-theme', 'dark');
            isDark.value = true;
        }
    }
</script>

<template>
    <button @click="toggleTheme" class="btn btn-outline-secondary btn-sm" id="btn-theme-toggle" type="button">
        <i :class="isDark ? 'bi bi-sun-fill' : 'bi bi-moon-fill'" id="theme-icon"></i>
    </button>
</template>