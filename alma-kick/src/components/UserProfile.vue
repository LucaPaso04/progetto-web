<script setup>
import { ref, reactive } from 'vue'

const stats = ref([
  { label: 'Presenze', value: 42, cardClass: 'text-bg-primary', textClass: '' },
  { label: 'Partite Organizzate', value: 15, cardClass: 'text-bg-success', textClass: '' },
  { label: 'Gol Totali', value: 28, cardClass: 'text-bg-warning', textClass: 'text-dark' },
])

const userInfo = ref({
  name: 'Mario Rossi',
  role: 'Attaccante',
  phone: '+39 333 1234567',
})

const credentialsForm = reactive({
  email: 'mario.rossi@email.it',
  password: '',
})

const feedbackMessage = ref('')
const feedbackType = ref('success')

const matches = ref([
  {
    id: 1,
    date: '24/08/2026',
    field: 'Campetto San Siro',
    outcome: 'Vittoria (5-3)',
    badgeClass: 'text-bg-success',
    goals: 2,
  },
  {
    id: 2,
    date: '18/08/2026',
    field: 'Polisportiva Lame',
    outcome: 'Sconfitta (1-2)',
    badgeClass: 'text-bg-danger',
    goals: 0,
  },
])

function handleSaveCredentials() {
  // Qui potrai sostituire la logica mock con una chiamata fetch/axios verso il tuo endpoint
  if (!credentialsForm.email.trim()) {
    feedbackType.value = 'danger'
    feedbackMessage.value = "L'email è obbligatoria."
    return
  }

  feedbackType.value = 'success'
  feedbackMessage.value = credentialsForm.password
    ? 'Email e password aggiornate.'
    : 'Email aggiornata (password invariata).'

  credentialsForm.password = ''
}
</script>

<template>
  <div class="container my-5">
    <div class="row mb-4">
      <div class="col-12">
        <h2 class="fw-bold">Profilo Utente</h2>
      </div>
    </div>

    <!-- Sezione Statistiche -->
    <div class="row text-center mb-5">
      <div
        v-for="stat in stats"
        :key="stat.label"
        class="col-md-4 mb-3 mb-md-0"
      >
        <div class="card shadow-sm h-100" :class="stat.cardClass">
          <div class="card-body" :class="stat.textClass">
            <h5 class="card-title">{{ stat.label }}</h5>
            <p class="card-text display-4 fw-bold">{{ stat.value }}</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <!-- Sezione Informazioni e Impostazioni -->
      <div class="col-lg-4 mb-4">
        <div class="card shadow-sm h-100">
          <div class="card-header text-bg-dark text-white fw-semibold">
            Dettagli e Impostazioni
          </div>
          <div class="card-body">
            <!-- Dati Anagrafici -->
            <h6 class="text-muted mb-3">Le tue informazioni</h6>
            <ul class="list-group list-group-flush mb-4">
              <li class="list-group-item px-0">
                <strong>Nome:</strong> {{ userInfo.name }}
              </li>
              <li class="list-group-item px-0">
                <strong>Ruolo:</strong> {{ userInfo.role }}
              </li>
              <li class="list-group-item px-0">
                <strong>Telefono:</strong> {{ userInfo.phone }}
              </li>
            </ul>

            <!-- Form Cambio Dati -->
            <h6 class="text-muted mb-3">Aggiorna Credenziali</h6>

            <div
              v-if="feedbackMessage"
              class="alert"
              :class="`alert-${feedbackType}`"
              role="alert"
            >
              {{ feedbackMessage }}
            </div>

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

              <button type="submit" class="btn btn-primary w-100">
                Salva Modifiche
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Sezione Storico Partite -->
      <div class="col-lg-8 mb-4">
        <div class="card shadow-sm h-100">
          <div class="card-header text-bg-dark text-white fw-semibold">
            Storico Partite Giocate
          </div>
          <div class="card-body table-responsive">
            <table class="table table-hover table-striped align-middle">
              <thead class="table-light">
                <tr>
                  <th scope="col">Data</th>
                  <th scope="col">Campo</th>
                  <th scope="col">Risultato</th>
                  <th scope="col">Gol Fatti</th>
                  <th scope="col">Dettagli</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="match in matches" :key="match.id">
                  <td>{{ match.date }}</td>
                  <td>{{ match.field }}</td>
                  <td>
                    <span class="badge" :class="match.badgeClass">
                      {{ match.outcome }}
                    </span>
                  </td>
                  <td>{{ match.goals }}</td>
                  <td>
                    <a
                      :href="`match_details.php?id=${match.id}`"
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