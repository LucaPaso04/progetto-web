<script setup>
    import ThemeToggle from './ThemeToggle.vue';

    // Definizione delle proprietà del componente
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
                <a class="navbar-brand" href="#/">Almakick</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link active" aria-current="page" href="#/">Home</a>
                        </li>
                    </ul>
                    <div class="ms-auto">
                        <a class="btn btn-outline-secondary btn-sm m-1" id="btn-profile" type="button" :href="user ? (user.role === 'admin' ? '#/Admin' : '#/User') : '#/Login'">
                            <i class="bi bi-person-square"></i>
                        </a>
                        <ThemeToggle />
                    </div>
                </div>
            </div>
        </nav>
    </header>
</template>