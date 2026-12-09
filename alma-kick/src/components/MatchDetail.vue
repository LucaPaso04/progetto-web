<script setup>
import { computed, onMounted, ref, watch } from 'vue'

const props = defineProps({
  matchId: { type: [String, Number], required: true },
})

const match = ref(null)
const loading = ref(true)
const error = ref('')

// Filtra i partecipanti in base alla squadra (A o B)
const teamA = computed(() =>
  (match.value?.participants || []).filter((p) => p.team === 'A')
)
const teamB = computed(() =>
  (match.value?.participants || []).filter((p) => p.team === 'B')
)

async function loadMatch() {
  loading.value = true
  error.value = ''
  try {
    const response = await fetch(`/alma-kick/backend/api/match?id=${props.matchId}`)
    const data = await response.json()

    if (!response.ok) {
      throw new Error(data.errore || 'Errore nel caricamento della partita')
    }

    match.value = data
  } catch (err) {
    error.value = err.message || 'Errore nel caricamento della partita'
  } finally {
    loading.value = false
  }
}

onMounted(loadMatch)
watch(() => props.matchId, loadMatch)
</script>

<template>
  <div class="container py-4">
    <a href="#/" class="btn btn-outline-secondary btn-sm mb-3">
      &larr; Torna alle partite
    </a>

    <p v-if="loading">Caricamento dettaglio partita...</p>

    <div v-else-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <div v-else-if="match">
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <span
              class="badge me-2"
              :class="match.visibility === 'private' ? 'text-bg-warning' : 'text-bg-success'"
            >
              {{ match.visibility === 'private' ? 'Privata' : 'Pubblica' }}
            </span>
            <span class="badge text-bg-secondary">{{ match.status }}</span>
          </div>
          <span class="small text-body-secondary">
            Organizzata da @{{ match.host_username }}
          </span>
        </div>

        <div class="card-body">
          <h2 class="card-title mb-3">{{ match.place }}</h2>

          <div class="row g-2">
            <div class="col-sm-6 col-md-4"><strong>Data:</strong> {{ match.date }}</div>
            <div class="col-sm-6 col-md-4"><strong>Ora:</strong> {{ match.hour.slice(0, 5) }}</div>
            <div class="col-sm-6 col-md-4"><strong>Formato:</strong> {{ match.format }}</div>
            <div class="col-sm-6 col-md-4"><strong>Giocatori max:</strong> {{ match.max_players }}</div>
            <div class="col-sm-6 col-md-4"><strong>Costo totale:</strong> &euro;{{ match.total_cost }}</div>
            <div
              v-if="match.result_team_a !== null && match.result_team_b !== null"
              class="col-sm-6 col-md-4"
            >
              <strong>Risultato:</strong> {{ match.result_team_a }} - {{ match.result_team_b }}
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <div class="card">
            <div class="card-header">Squadra A ({{ teamA.length }})</div>
            <ul class="list-group list-group-flush">
              <li v-if="teamA.length === 0" class="list-group-item text-body-secondary">
                Nessun giocatore
              </li>
              <li
                v-for="p in teamA"
                :key="p.id_user"
                class="list-group-item d-flex justify-content-between align-items-center"
              >
                <span>@{{ p.username }}</span>
                <span class="badge text-bg-light">{{ p.status }}</span>
              </li>
            </ul>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card">
            <div class="card-header">Squadra B ({{ teamB.length }})</div>
            <ul class="list-group list-group-flush">
              <li v-if="teamB.length === 0" class="list-group-item text-body-secondary">
                Nessun giocatore
              </li>
              <li
                v-for="p in teamB"
                :key="p.id_user"
                class="list-group-item d-flex justify-content-between align-items-center"
              >
                <span>@{{ p.username }}</span>
                <span class="badge text-bg-light">{{ p.status }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>