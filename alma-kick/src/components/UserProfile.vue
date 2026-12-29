<script setup>
import { ref, reactive, onMounted, computed} from 'vue'
import Popup from './Popup.vue'

//Controllo admin
const isAdmin = computed(() => userInfo.value.role?.toLowerCase() === 'admin');

const API_BASE = '/progetto-web/alma-kick/backend/api'

const loading = ref(false)
const saving = ref(false)

const popup = ref({
  show: false,
  title: '',
  message: '',
  type: 'info',
})

const stats = ref({
  appearances: 0,
  organized_matches: 0,
  total_goals: 0,
})

const userInfo = ref({
  username: '',
  name: '',
  surname: '',
  phone: '',
  role: '',
  friend_code: '',
})

const credentialsForm = reactive({
  email: '',
  password: '',
})

const matches = ref([])

function showPopup(msg, type = 'success', title = '') {
  const defaultTitles = {
    success: 'Operazione completata',
    danger: 'Errore',
    warning: 'Attenzione',
    info: 'Notifica',
  }

  popup.value = {
    show: true,
    title: title || defaultTitles[type] || 'Notifica',
    message: msg,
    type,
  }
}

function closePopup() {
  popup.value.show = false
}

function getOutcomeBadge(match) {
  if (match.match_status === 'canceled') {
    return { label: 'Annullata', badgeClass: 'text-bg-warning' }
  }
  if (match.result_team_a === null || match.result_team_b === null) {
    return { label: match.match_status, badgeClass: 'text-bg-secondary' }
  }

  const scoreText = `${match.result_team_a}-${match.result_team_b}`
  const isTeamA = match.team === 'A'
  const myGoals = isTeamA ? Number(match.result_team_a) : Number(match.result_team_b)
  const oppGoals = isTeamA ? Number(match.result_team_b) : Number(match.result_team_a)

  if (myGoals > oppGoals) {
    return { label: `Vittoria (${scoreText})`, badgeClass: 'text-bg-success' }
  }
  if (myGoals < oppGoals) {
    return { label: `Sconfitta (${scoreText})`, badgeClass: 'text-bg-danger' }
  }
  return { label: `Pareggio (${scoreText})`, badgeClass: 'text-bg-info' }
}

async function loadProfile() {
  loading.value = true

  try {
    const res = await fetch(`${API_BASE}/user/profile`, {
      credentials: 'include',
    })
    const data = await res.json()

    if (!res.ok) {
      if (res.status === 401) {
      window.location.hash = '#/Login'
      return
      }else{
        showPopup(data.errore || 'Errore nel caricamento del profilo.', 'danger')
        return
      }
    }
      

    if (data.user) {
      userInfo.value = {
        username: data.user.username || '',
        name: data.user.name || '',
        surname: data.user.surname || '',
        phone: data.user.phone || '',
        role: data.user.role || '',
        friend_code: data.user.friend_code || '',
      }
      credentialsForm.email = data.user.mail || ''
    }

    if (data.stats) {
      stats.value = {
        appearances: Number(data.stats.appearances ?? 0),
        organized_matches: Number(data.stats.organized_matches ?? 0),
        total_goals: Number(data.stats.total_goals ?? 0),
      }
    }

    matches.value = data.matches ?? []
  } catch (err) {
    showPopup('Errore di connessione con il server.', 'danger')
  } finally {
    loading.value = false
  }
}

async function handleSaveCredentials() {
  if (!credentialsForm.email.trim()) {
    showPopup("L'email è obbligatoria.", 'danger')
    return
  }

  saving.value = true
  try {
    const res = await fetch(`${API_BASE}/user/credentials`, {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        mail: credentialsForm.email.trim(),
        password: credentialsForm.password,
      }),
    })

    const data = await res.json().catch(() => ({}))
    if (!res.ok) {
      showPopup(data.errore || 'Errore durante il salvataggio.', 'danger')
      return
    }

    showPopup(
      data.messaggio || 'Credenziali aggiornate.',
      'success',
      'Credenziali aggiornate'
    )
    credentialsForm.password = ''
  } catch (err) {
    showPopup('Errore di rete durante il salvataggio.', 'danger')
  } finally {
    saving.value = false
  }
}

//Sezione Logout

const loggingOut = ref(false);

async function logout(){
  loggingOut.value = true;
  try{
    const res = await fetch(`${API_BASE}/logout`, {
      method: 'POST',
      credentials: 'include',
    })

    if(!res.ok){
      const data = await res.json().catch(() => ({}))
      showPopup(data.errore || 'Errore durante il logout', 'danger')
      return
    }

    window.location.hash = "#/Login"
  }
  catch (err){
    showPopup('Errore di connessione', 'danger')
  }finally{
    loggingOut.value = false;
  }
}
//End sezione logout

onMounted(loadProfile)
</script>

<template>
  <div class="container my-5">
    <div class="row mb-4 align-items-center">
      <div class="col">
        <h2 class="fw-bold mb-0">Profilo Utente</h2>
      </div>
      <div class="col-auto">
        <a
          v-if="isAdmin"
          href="#/Admin"
          class="btn btn-outline-primary btn-sm m-2"
        >
          Gestione Admin
        </a>
          <button
          type="button"
          class="btn btn-outline-danger btn-sm m-2"
          :disabled="loggingOut"
          @click="logout"
        >
          {{ loggingOut ? 'Uscita...' : 'Logout' }}
        </button>
      </div>
    </div>

    <Popup
      :show="popup.show"
      :title="popup.title"
      :message="popup.message"
      :type="popup.type"
      confirm-text="Chiudi"
      @close="closePopup"
    />

    <!-- Sezione Statistiche -->
    <div class="row text-center mb-5">
      <div class="col-md-4 mb-3 mb-md-0">
        <div class="card shadow-sm h-100 text-bg-primary">
          <div class="card-body">
            <h5 class="card-title">Presenze</h5>
            <p class="card-text display-4 fw-bold">{{ stats.appearances }}</p>
          </div>
        </div>
      </div>

      <div class="col-md-4 mb-3 mb-md-0">
        <div class="card shadow-sm h-100 text-bg-success">
          <div class="card-body">
            <h5 class="card-title">Partite Organizzate</h5>
            <p class="card-text display-4 fw-bold">{{ stats.organized_matches }}</p>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card shadow-sm h-100 text-bg-warning">
          <div class="card-body text-dark">
            <h5 class="card-title">Gol Totali</h5>
            <p class="card-text display-4 fw-bold">{{ stats.total_goals }}</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <!-- Sezione Informazioni e Impostazioni -->
      <div class="col-lg-4 mb-4">
        <div class="card shadow-sm h-100">
          <div class="card-header fw-semibold">
            Dettagli e Impostazioni
          </div>
          <div class="card-body">
            <h6 class="text-muted mb-3">Le tue informazioni</h6>
            <ul class="list-group list-group-flush mb-4">
              <li class="list-group-item px-0">
                <strong>Nome:</strong> {{ userInfo.name }} {{ userInfo.surname }}
              </li>
              <li class="list-group-item px-0">
                <strong>Username:</strong> @{{ userInfo.username }}
              </li>
              <li class="list-group-item px-0">
                <strong>Telefono:</strong> {{ userInfo.phone }}
              </li>
              <li v-if="userInfo.friend_code" class="list-group-item px-0">
                <strong>Codice Amico:</strong> {{ userInfo.friend_code }}
              </li>
            </ul>

            <h6 class="text-muted mb-3">Aggiorna Credenziali</h6>

            <form @submit.prevent="handleSaveCredentials">
              <div class="mb-3">
                <label for="userEmail" class="form-label">Email</label>
                <input
                  id="userEmail"
                  v-model="credentialsForm.email"
                  type="email"
                  class="form-control"
                  name="email"
                  required
                />
              </div>

              <div class="mb-3">
                <label for="userPassword" class="form-label">Nuova Password</label>
                <input
                  id="userPassword"
                  v-model="credentialsForm.password"
                  type="password"
                  class="form-control"
                  name="password"
                  placeholder="Inserisci per modificare"
                />
                <div class="form-text">
                  Lascia vuoto se non vuoi cambiare password.
                </div>
              </div>

              <button type="submit" class="btn btn-primary w-100" :disabled="saving">
                {{ saving ? 'Salvataggio...' : 'Salva Modifiche' }}
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Sezione Storico Partite -->
      <div class="col-lg-8 mb-4">
        <div class="card shadow-sm h-100">
          <div class="card-header fw-semibold">
            Storico Partite Giocate
          </div>
          <div class="card-body table-responsive">
            <table class="table table-hover table-striped align-middle">
              <thead>
                <tr>
                  <th scope="col">Data</th>
                  <th scope="col">Campo</th>
                  <th scope="col">Risultato</th>
                  <th scope="col">Gol Fatti</th>
                  <th scope="col">Dettagli</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!matches.length">
                  <td colspan="5" class="text-center text-muted py-3">
                    Nessuna partita trovata.
                  </td>
                </tr>
                <tr v-for="match in matches" :key="match.id_match">
                  <td>{{ match.date }}</td>
                  <td>{{ match.place }}</td>
                  <td>
                    <span class="badge" :class="getOutcomeBadge(match).badgeClass">
                      {{ getOutcomeBadge(match).label }}
                    </span>
                  </td>
                  <td>{{ match.goals }}</td>
                  <td>
                    <a
                      :href="`#/Match/${match.id_match}`"
                      class="btn btn-sm btn-outline-secondary"
                    >
                      Vedi
                    </a>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>