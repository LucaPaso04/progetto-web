<script setup>
  import { ref } from 'vue'
  import Popup from './Popup.vue'
  import { useRouter } from 'vue-router'

  const router = useRouter()

  const place = ref('')
  const date = ref('')
  const hour = ref('')
  const format = ref('5v5')
  const visibility = ref('public')
  const totalCost = ref(0)

  const loading = ref(false)

  const defaultPlayers = {
    '5v5': 10,
    '7v7': 14,
    '11v11': 22,
  }

  const popup = ref({ show: false, title: '', message: '', type: 'info' })
  const createdMatchId = ref(null)

  function showPopup(message, type = 'info', title = '') {
      popup.value = { show: true, title, message, type }
  }

  //Funzione per gestire la chiusura del popup e reindirizzare alla pagina della partita appena creata
  function handlePopupClose() {
    popup.value.show = false
    if (createdMatchId.value) {
      router.push(`/Match/${createdMatchId.value}`)
    }
  }

  // Funzione per creare una nuova partita
  async function createMatch() {
    loading.value = true

    try {
      const response = await fetch('/progetto-web/alma-kick/backend/api/matches/create', {
        method: 'POST',
        credentials: 'include',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          place: place.value.trim(),
          date: date.value,
          hour: hour.value,
          format: format.value,
          visibility: visibility.value,
          total_cost: Number(totalCost.value),
        }),
      })

      const data = await response.json()

      if (!response.ok) {
        throw new Error(data.errore || 'Errore nella creazione della partita')
      }
      
      // Salva l'ID della partita appena creata per il reindirizzamento
      createdMatchId.value = data.id_match
      showPopup('La partita è stata creata con successo.', 'success', 'Partita creata')
    } catch (err) {
      showPopup(err.message || 'Errore nella creazione della partita', 'danger', 'Errore')
    } finally {
      loading.value = false
    }
  }
</script>

<template>
  <div class="container py-4">
    <RouterLink to="/Matches" class="btn btn-outline-secondary btn-sm mb-3">
      &larr; Torna alle partite
    </RouterLink>

    <div class="card">
      <div class="card-body">
        <h1 class="h3 mb-4">Nuova partita</h1>

        <form @submit.prevent="createMatch">
          <div class="mb-3">
            <label class="form-label">Luogo / Campo</label>
            <input
              type="text"
              class="form-control"
              maxlength="100"
              v-model="place"
              required
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Data</label>
              <input type="date" class="form-control" v-model="date" required />
            </div>
            <div class="col-md-6">
              <label class="form-label">Ora</label>
              <input type="time" class="form-control" v-model="hour" required />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Formato</label>
              <select class="form-select" v-model="format">
                <option value="5v5">5v5</option>
                <option value="7v7">7v7</option>
                <option value="11v11">11v11</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Visibilità</label>
              <select class="form-select" v-model="visibility">
                <option value="public">Pubblica</option>
                <option value="private">Privata</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Costo totale (&euro;)</label>
              <input
                type="number"
                class="form-control"
                min="0"
                v-model="totalCost"
                required
              />
            </div>
          </div>

          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? 'Creazione...' : 'Crea partita' }}
          </button>
        </form>
      </div>
    </div>

      <Popup
      :show="popup.show"
      :title="popup.title"
      :message="popup.message"
      :type="popup.type"
      @close="handlePopupClose"
    />
  </div>
</template>