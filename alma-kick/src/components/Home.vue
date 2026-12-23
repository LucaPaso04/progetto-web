<script setup>
import { onMounted, ref } from 'vue'
import MatchCard from './MatchCard.vue'

const matches = ref([])
const loading = ref(true)
const error = ref('')

// Funzione per caricare le partite disponibili
async function loadMatches() {
    try {
        const response = await fetch('/progetto-web/alma-kick/backend/api/matches', {
        credentials: 'include',
    })
    const data = await response.json()

    if (!response.ok) {
        throw new Error(data.errore || 'Errore nel caricamento delle partite')
    }

        matches.value = data
    } catch (err) {
        error.value = err.message || 'Errore nel caricamento delle partite'
    } finally {
        loading.value = false
    }
}

// TODO: Funzione per gestire l'iscrizione a una partita
function handleJoin(matchId) {
    console.log('Iscrizione richiesta per la partita:', matchId)
}

onMounted(loadMatches)
</script>

<template>
    <div class="container py-4 flex-grow-1 d-flex flex-column">
        <h1 class="mb-4">Partite disponibili</h1>

        <p v-if="loading">Caricamento partite...</p>
        <div v-else-if="error" class="alert alert-danger" role="alert">
            {{ error }}
        </div>
        <p v-else-if="matches.length === 0">Non ci sono partite disponibili.</p>

        <div v-else class="row g-3">
            <MatchCard
                v-for="match in matches"
                :key="match.id_match"
                :match="match"
                :is-enrolled="false"
                @join="handleJoin"
            />
        </div>

        <div class="sticky-bottom d-flex justify-content-end mt-auto pt-3">
            <a
                href="#/CreateMatch"
                class="btn-create-match btn btn-primary btn-lg rounded-circle shadow d-inline-flex
                align-items-center justify-content-center p-0"
                aria-label="Crea nuova partita"
            >
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
    </div>
</template>

<style scoped>
  @import '../assets/home.css';
</style>