<script setup>
    import ThemeToggle from './ThemeToggle.vue';
    defineProps({
        user: {
            type: Object,
            default: null
        }
    })
</script>

<template>
    <header>
        <nav class="navbar navbar-expand-lg bg-body-tertiary">
            <div class="container-fluid">
                <RouterLink class="navbar-brand" to="/">Almakick</RouterLink>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <RouterLink class="nav-link" active-class="active" aria-current="page" to="/">Home</RouterLink>
                        </li>
                        <li class="nav-item">
                            <RouterLink class="nav-link" active-class="active" aria-current="page" to="/Matches">Partite</RouterLink>
                        </li>
                        <li class="nav-item">
                            <RouterLink class="nav-link" active-class="active" aria-current="page" to="/Friends">Amici</RouterLink>
                        </li>
                    </ul>
                    <div class="ms-auto">
                        <!-- Rimosso reindirizzamento in base al ruolo -->
                        <RouterLink class="btn btn-outline-secondary btn-sm m-1" id="btn-profile" type="button" :to="user ? '/User' : '/Login'">
                            <i class="bi bi-person-square"></i>
                        </RouterLink>
                        <ThemeToggle />
                    </div>
                </div>
            </div>
        </nav>
    </header>
</template>