<script setup>
  import { computed, onMounted, ref, watch, reactive } from 'vue'
  import Popup from './Popup.vue'

  const props = defineProps({
    matchId: { type: [String, Number], required: true },
  })

  const match = ref(null)
  const loading = ref(true)
  
  // Stato per la gestione del risultato della partita
  const resultA = ref(0)
  const resultB = ref(0)
  const actionLoading = ref(false)

  const playerGoals = ref({})

  // Filtra i partecipanti in base alla squadra (A o B)
  const teamA = computed(() =>
    (match.value?.participants || []).filter((p) => p.team === 'A')
  )
  const teamB = computed(() =>
    (match.value?.participants || []).filter((p) => p.team === 'B')
  )

  const popup = ref({ show: false, title: '', message: '', type: 'info' })
  
  const confirmCancelOpen = ref(false)
  const confirmLeaveOpen = ref(false)

  // Stato per la gestione della segnalazione
  const reportModal = reactive({
    show: false,
    user: null,
    reason: '',
    description: '',
    loading: false,
  })

  function showPopup(message, type = 'info', title = '') {
    popup.value = { show: true, title, message, type }
  }

  // Funzione per aprire il modal di segnalazione
  function openReportModal(player) {
    reportModal.user = player
    reportModal.reason = ''
    reportModal.description = ''
    reportModal.show = true
  }

  // Funzione per inviare la segnalazione
  async function submitReport() {
    reportModal.loading = true
    try {
      const response = await fetch('/progetto-web/alma-kick/backend/api/reports', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_reported_user: reportModal.user.id_user,
          reason: reportModal.reason.trim(),
          description: reportModal.description.trim(),
        }),
      })
      const data = await response.json()
      if (!response.ok) throw new Error(data.errore || "Errore nell'invio della segnalazione")
      reportModal.show = false
      showPopup('Segnalazione inviata agli admin.', 'success')
    } catch (err) {
      showPopup(err.message || "Errore nell'invio della segnalazione", 'danger')
    } finally {
      reportModal.loading = false
    }
  }

  async function loadMatch() {
    loading.value = true
    try {
      const response = await fetch(`/progetto-web/alma-kick/backend/api/match?id=${props.matchId}`, {
        credentials: 'include',
      })
      const data = await response.json()

      if (!response.ok) {
        throw new Error(data.errore || 'Errore nel caricamento della partita')
      }

      match.value = data

      // Imposta i valori iniziali del risultato della partita
      resultA.value = data.result_team_a ?? 0
      resultB.value = data.result_team_b ?? 0
      // Mappa dei gol per ogni giocatore
      const goalsMap = {}
      for (const p of data.participants || []) {
        goalsMap[p.id_user] = p.goals ?? 0
      }
      playerGoals.value = goalsMap

    } catch (err) {
      showPopup(err.message || 'Errore nel caricamento della partita', 'danger')
    } finally {
      loading.value = false
    }
  }

  // Funzione per salvare il risultato della partita
  async function saveResult() {
    actionLoading.value = true
    try {
      const response = await fetch('/progetto-web/alma-kick/backend/api/matches/finish', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_match: match.value.id_match,
          result_team_a: Number(resultA.value),
          result_team_b: Number(resultB.value),
          goals:playerGoals.value,
        }),
      })
      const data = await response.json()
      if (!response.ok) throw new Error(data.errore || 'Errore nel salvataggio')
      await loadMatch()
      showPopup('Tabellino salvato!', 'success')
    } catch (err) {
      showPopup(err.message || 'Errore nel salvataggio', 'danger')
    } finally {
      actionLoading.value = false
    }
  } 

  // Funzione per annullare la partita
  async function cancelMatch() {
    confirmCancelOpen.value = false
    actionLoading.value = true
    try {
      const response = await fetch('/progetto-web/alma-kick/backend/api/matches/cancel', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_match: match.value.id_match }),
      })
      const data = await response.json()
      if (!response.ok) throw new Error(data.errore || "Errore nell'annullamento")
      await loadMatch()
      showPopup('Partita annullata.', 'info', 'Partita annullata')
    } catch (err) {
      showPopup(err.message || "Errore nell'annullamento", 'danger')
    } finally {
      actionLoading.value = false
    }
  }

  // Funzione per lasciare la partita
  async function leaveMatch() {
    confirmLeaveOpen.value = false
    actionLoading.value = true
    try {
      const response = await fetch('/progetto-web/alma-kick/backend/api/matches/leave', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_match: match.value.id_match }),
      })
      const data = await response.json()
      if (!response.ok) throw new Error(data.errore || "Errore durante l'uscita")
      await loadMatch()
      showPopup('Sei uscito dalla partita.', 'info')
    } catch (err) {
      showPopup(err.message || "Errore durante l'uscita", 'danger')
    } finally {
      actionLoading.value = false
    }
  }

  onMounted(loadMatch)
  watch(() => props.matchId, loadMatch)
</script>

<template>
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <RouterLink to="/Matches" class="btn btn-secondary btn-sm mb-3">
      &larr; Torna alle partite
      </RouterLink>

      <div v-if="match?.can_leave" class="mb-4">
        <button
          type="button"
          class="btn btn-danger btn-sm"
          :disabled="actionLoading"
          @click="confirmLeaveOpen = true"
        >
          Esci dalla partita
        </button>
      </div>
    </div>

    <p v-if="loading">Caricamento dettaglio partita...</p>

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

      <div v-if="match.is_host && match.status === 'programmed'" class="card mb-4">
        <button
          type="button"
          class="btn btn-danger btn-sm"
          :disabled="actionLoading"
          @click="confirmCancelOpen = true"
        >
          Annulla partita
        </button>
      </div>

      <div v-if="match.can_edit_result" class="card mb-4">
        <div class="card-header">Tabellino e marcatori (modificabile entro 24h dalla chiusura)</div>
        <div class="card-body">
          <form @submit.prevent="saveResult">
            <div class="row g-2 mb-3">
              <div class="col-6 col-sm-3">
                <label class="form-label small mb-1">Gol Squadra A</label>
                <input type="number" min="0" class="form-control" v-model="resultA" required />
              </div>
              <div class="col-6 col-sm-3">
                <label class="form-label small mb-1">Gol Squadra B</label>
                <input type="number" min="0" class="form-control" v-model="resultB" required />
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="small fw-semibold mb-2">Marcatori Squadra A</div>
                <div v-for="p in teamA" :key="p.id_user" class="input-group input-group-sm mb-2">
                  <span class="input-group-text flex-grow-1">@{{ p.username }}</span>
                  <input type="number" min="0" class="form-control" v-model.number="playerGoals[p.id_user]" />
                </div>
              </div>
              <div class="col-md-6">
                <div class="small fw-semibold mb-2">Marcatori Squadra B</div>
                <div v-for="p in teamB" :key="p.id_user" class="input-group input-group-sm mb-2">
                  <span class="input-group-text flex-grow-1">@{{ p.username }}</span>
                  <input type="number" min="0" class="form-control" v-model.number="playerGoals[p.id_user]" />
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-success" :disabled="actionLoading">
              Salva tabellino
            </button>
          </form>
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
                <div class="d-flex align-items-center gap-2">
                  <span v-if="p.goals > 0" class="badge text-bg-success me-1">{{ p.goals }} gol</span>
                  <span class="badge text-bg-light">{{ p.status }}</span>
                  <button v-if="match.current_user_id > 0 && p.id_user !== match.current_user_id"
                    type="button"
                    class="btn btn-report border-0 p-0"
                    title="Segnala giocatore"
                    aria-label="Segnala giocatore"
                    @click="openReportModal(p)"
                  >
                    <i class="bi bi-flag"></i>
                  </button>
                  <i v-else class="bi bi-flag invisible" aria-hidden="true"></i>
                </div>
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
                <div class="d-flex align-items-center gap-2">
                  <span v-if="p.goals > 0" class="badge text-bg-success me-1">{{ p.goals }} gol</span>
                  <span class="badge text-bg-light">{{ p.status }}</span>
                  <button v-if="match.current_user_id > 0 && p.id_user !== match.current_user_id"
                    type="button"
                    class="btn btn-report border-0 p-0"
                    title="Segnala giocatore"
                    aria-label="Segnala giocatore"
                    @click="openReportModal(p)"
                  >
                    <i class="bi bi-flag"></i>
                  </button>
                  <i v-else class="bi bi-flag invisible" aria-hidden="true"></i>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Popup notifiche -->
    <Popup
      :show="popup.show"
      :title="popup.title"
      :message="popup.message"
      :type="popup.type"
      @close="popup.show = false"
    />

    <!-- Popup conferma annullamento -->
    <Popup
      :show="confirmCancelOpen"
      type="warning"
      title="Conferma annullamento"
      message="Sei sicuro di voler annullare la partita?"
      @close="confirmCancelOpen = false"
    >
      <template #actions>
        <button type="button" class="btn btn-sm btn-secondary" @click="confirmCancelOpen = false">
          Indietro
        </button>
        <button type="button" class="btn btn-sm btn-danger" @click="cancelMatch">
          Annulla partita
        </button>
      </template>
    </Popup>

    <!-- Popup conferma uscita -->
    <Popup
      :show="confirmLeaveOpen"
      type="warning"
      title="Conferma uscita"
      message="Sei sicuro di voler uscire da questa partita?"
      @close="confirmLeaveOpen = false"
    >
      <template #actions>
        <button type="button" class="btn btn-sm btn-secondary" @click="confirmLeaveOpen = false">
          Indietro
        </button>
        <button type="button" class="btn btn-sm btn-danger" :disabled="actionLoading" @click="leaveMatch">
          Esci dalla partita
        </button>
      </template>
    </Popup>

    <!-- Popup segnalazione giocatore -->
    <Popup
      :show="reportModal.show"
      type="danger"
      :title="`Segnala @${reportModal.user?.username || ''}`"
      @close="reportModal.show = false"
    >
      <form id="report-form" @submit.prevent="submitReport">
        <div class="mb-3">
          <label class="form-label">Motivo</label>
          <input
            type="text"
            class="form-control"
            maxlength="100"
            placeholder="Es. Comportamento scorretto"
            v-model="reportModal.reason"
            required
          />
        </div>
        <div class="mb-0">
          <label class="form-label">Descrizione (opzionale)</label>
          <textarea
            class="form-control"
            rows="3"
            v-model="reportModal.description"
          ></textarea>
        </div>
      </form>

      <template #actions>
        <button type="button" class="btn btn-sm btn-secondary" @click="reportModal.show = false">
          Annulla
        </button>
        <button
          type="submit"
          form="report-form"
          class="btn btn-sm btn-danger"
          :disabled="reportModal.loading"
        >
          {{ reportModal.loading ? 'Invio...' : 'Invia segnalazione' }}
        </button>
      </template>
    </Popup>
  </div>
</template>

<style scoped>
  @import '../assets/match_detail.css';
</style>