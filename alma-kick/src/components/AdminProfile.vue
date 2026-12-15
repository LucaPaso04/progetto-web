<script setup>
/*
Credenziali per login:

Mail admin@admin.com
Password admin

*/
import { ref, onMounted, watch } from 'vue';
import Popup from './Popup.vue';

// Prefisso configurato nel proxy di vite.config.js per le chiamate API
const API_BASE = '/progetto-web/alma-kick/backend/api';

// --- Stato statistiche principali ---
const stats = ref({
  total_users: 0,
  banned_users: 0,
  total_matches: 0,
  active_matches: 0,
  finished_matches: 0,
  cancelled_matches: 0,
  pending_reports: 0,
  resolved_reports: 0,
  dismissed_reports: 0
});

// --- Stato reattivo del Popup (sostituisce la notifica a banner alert) ---
const popup = ref({
  show: false,
  title: '',
  message: '',
  type: 'info'
});
const caricamento = ref(false);

// --- Utenti: filtri, ordinamento, paginazione e lista ---
const users = ref([]);
const userFilters = ref({
  search: '',
  role: '',
  status: '',
  problematic: '',
  sort: 'username',
  page: 1
});
const totalPagesUsers = ref(1);

// --- Segnalazioni: filtri, paginazione e lista ---
const reports = ref([]);
const reportFilters = ref({
  search_report: '',
  status_report: 'pending',
  reports_page: 1
});
const totalPagesReports = ref(1);
const adminNotes = ref({});

// --- Partite: filtri, paginazione e lista ---
const matches = ref([]);
const matchFilters = ref({
  search_match: '',
  status_match: '',
  date_match: '',
  format_match: '',
  matches_page: 1
});
const totalPagesMatches = ref(1);

// Mostra il popup con messaggio, tipo visivo e titolo opzionale
function showAlert(msg, type = 'success', title = '') {
  const defaultTitles = {
    success: 'Operazione completata',
    danger: 'Errore',
    warning: 'Attenzione',
    info: 'Notifica'
  };

  popup.value = {
    show: true,
    title: title || defaultTitles[type] || 'Notifica',
    message: msg,
    type
  };
}

// Nasconde il popup
function closePopup() {
  popup.value.show = false;
}

// Carica i dati completi della dashboard dal backend PHP
async function loadDashboard() {
  caricamento.value = true;
  try {
    const params = new URLSearchParams({
      ...userFilters.value,
      ...reportFilters.value,
      ...matchFilters.value
    });

    const res = await fetch(`${API_BASE}/admin/data?${params.toString()}`, {
      credentials: 'include'
    });

    const data = await res.json();
    if (!res.ok) {
      showAlert(data.errore || 'Errore nel caricamento dei dati admin.', 'danger');
      return;
    }

    if (data.stats) stats.value = data.stats;

    users.value = data.users ?? [];
    totalPagesUsers.value = Math.max(1, Number(data.totalPagesUsers ?? 1));

    reports.value = data.reports ?? [];
    totalPagesReports.value = Math.max(1, Number(data.totalPagesReports ?? 1));

    // Precompila le note admin già salvate nel database senza sovrascrivere quelle modificate
    reports.value.forEach((rep) => {
      if (adminNotes.value[rep.id_report] === undefined) {
        adminNotes.value[rep.id_report] = rep.admin_notes || '';
      }
    });

    matches.value = data.matches ?? [];
    totalPagesMatches.value = Math.max(1, Number(data.totalPagesMatches ?? 1));
  } catch (err) {
    showAlert('Errore di connessione con il server.', 'danger');
  } finally {
    caricamento.value = false;
  }
}

// Invia una richiesta POST in JSON e mostra il popup con l'esito
async function postAction(endpoint, payload, options = {}) {
  try {
    const res = await fetch(`${API_BASE}${endpoint}`, {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(payload)
    });

    const result = await res.json().catch(() => ({}));
    if (res.ok) {
      showAlert(
        result.messaggio || options.successMessage || 'Operazione completata.',
        options.type || 'success',
        options.title || ''
      );
      await loadDashboard();
    } else {
      showAlert(result.errore || 'Operazione non riuscita.', 'danger');
    }
  } catch (err) {
    showAlert("Errore di rete durante l'operazione.", 'danger');
  }
}

// Banna un utente tramite username e apre il popup di conferma
const banUser = (username) =>
  postAction(
    '/admin/ban',
    { username },
    {
      title: 'Utente bannato',
      type: 'warning',
      successMessage: `L'utente @${username} è stato bannato.`
    }
  );

// Riabilita un utente precedentemente bannato e apre il popup di conferma
const unbanUser = (username) =>
  postAction(
    '/admin/unban',
    { username },
    {
      title: 'Utente riabilitato',
      type: 'success',
      successMessage: `L'utente @${username} è stato riabilitato.`
    }
  );

// Risolve o archivia una segnalazione includendo le note dell'admin
const resolveReport = (idReport) =>
  postAction('/admin/reports/resolve', {
    id_report: idReport,
    admin_notes: adminNotes.value[idReport] || ''
  });

const dismissReport = (idReport) =>
  postAction('/admin/reports/dismiss', {
    id_report: idReport,
    admin_notes: adminNotes.value[idReport] || ''
  });

// Annulla o elimina una partita
const cancelMatch = (idMatch) => postAction('/admin/matches/cancel', { id_match: idMatch });
const deleteMatch = (idMatch) => postAction('/admin/matches/delete', { id_match: idMatch });

// Ricarica la dashboard al variare di filtri, ordinamento o pagina
watch([userFilters, reportFilters, matchFilters], loadDashboard, { deep: true });

// Carica i dati iniziali all'avvio
onMounted(loadDashboard);
</script>

<template>
  <div class="container py-4">
    <!-- Intestazione -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h1 class="h3 mb-1">Profilo &amp; Statistiche Admin</h1>
        <p class="text-muted mb-0">Panoramica utenti, partite e segnalazioni</p>
      </div>
      <button
        type="button"
        class="btn btn-outline-primary btn-sm"
        :disabled="caricamento"
        @click="loadDashboard"
      >
        {{ caricamento ? 'Aggiornamento...' : 'Aggiorna dati' }}
      </button>
    </div>

    <!-- Popup modale al posto del vecchio banner alert -->
    <Popup
      :show="popup.show"
      :title="popup.title"
      :message="popup.message"
      :type="popup.type"
      confirm-text="Chiudi"
      @close="closePopup"
    />

    <!-- 1. KPI Principali -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card h-100 border">
          <div class="card-body">
            <div class="text-muted small">Utenti totali</div>
            <div class="fs-3 fw-bold">{{ stats.total_users }}</div>
            <span class="badge text-bg-danger mt-1">Bannati: {{ stats.banned_users }}</span>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card h-100 border">
          <div class="card-body">
            <div class="text-muted small">Partite totali</div>
            <div class="fs-3 fw-bold">{{ stats.total_matches }}</div>
            <div class="mt-1 d-flex flex-wrap gap-1">
              <span class="badge text-bg-success">Attive: {{ stats.active_matches }}</span>
              <span class="badge text-bg-secondary">Finite: {{ stats.finished_matches }}</span>
              <span class="badge text-bg-warning">Annullate: {{ stats.cancelled_matches }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card h-100 border">
          <div class="card-body">
            <div class="text-muted small">Segnalazioni in attesa</div>
            <div class="fs-3 fw-bold text-warning">{{ stats.pending_reports }}</div>
            <div class="small text-muted mt-1">
              Risolte: {{ stats.resolved_reports }} · Archiviate: {{ stats.dismissed_reports }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Gestione Utenti -->
    <div id="users-section" class="card border mb-4">
      <div class="card-header bg-body-tertiary fw-semibold">Gestione Utenti</div>
      <div class="card-body">
        <div class="row g-2 mb-3">
          <div class="col-md-3">
            <input
              v-model="userFilters.search"
              type="text"
              class="form-control form-control-sm"
              placeholder="Cerca username, nome, email..."
            />
          </div>
          <div class="col-md-2">
            <select v-model="userFilters.role" class="form-select form-select-sm">
              <option value="">Tutti i ruoli</option>
              <option value="user">user</option>
              <option value="admin">admin</option>
            </select>
          </div>
          <div class="col-md-2">
            <select v-model="userFilters.status" class="form-select form-select-sm">
              <option value="">Tutti gli stati</option>
              <option value="active">Attivi</option>
              <option value="banned">Bannati</option>
            </select>
          </div>
          <div class="col-md-3">
            <select v-model="userFilters.problematic" class="form-select form-select-sm">
              <option value="">Tutti i profili</option>
              <option value="suspicious_weather">Annullamenti meteo &ge; 3</option>
            </select>
          </div>
          <div class="col-md-2">
            <select v-model="userFilters.sort" class="form-select form-select-sm">
              <option value="username">Ordina: Username</option>
              <option value="weather_cancels">Ordina: Annullamenti meteo</option>
            </select>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-3">
            <thead class="table-light">
              <tr>
                <th>Username</th>
                <th>Nome / Email</th>
                <th>Ruolo</th>
                <th>Meteo</th>
                <th>Stato</th>
                <th class="text-end">Azioni</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!users.length">
                <td colspan="6" class="text-center text-muted py-3">Nessun utente trovato.</td>
              </tr>
              <tr v-for="u in users" :key="u.id_user">
                <td class="fw-semibold">@{{ u.username }}</td>
                <td>
                  <div>{{ u.name }} {{ u.surname }}</div>
                  <div class="small text-muted">{{ u.mail }}</div>
                </td>
                <td><span class="badge text-bg-light border text-dark">{{ u.role }}</span></td>
                <td>{{ u.weather_cancels ?? 0 }}</td>
                <td>
                  <span v-if="Number(u.is_banned) === 1" class="badge text-bg-danger">Bannato</span>
                  <span v-else class="badge text-bg-success">Attivo</span>
                </td>
                <td class="text-end">
                  <div class="btn-group btn-group-sm">
                    <button
                      v-if="Number(u.is_banned) === 0"
                      type="button"
                      class="btn btn-outline-danger"
                      @click="banUser(u.username)"
                    >
                      Ban
                    </button>
                    <button
                      v-else
                      type="button"
                      class="btn btn-outline-success"
                      @click="unbanUser(u.username)"
                    >
                      Riabilita
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Paginazione utenti -->
        <div class="d-flex justify-content-between align-items-center">
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="userFilters.page <= 1"
            @click="userFilters.page--"
          >
            Precedente
          </button>
          <span class="small text-muted">Pagina {{ userFilters.page }} di {{ totalPagesUsers }}</span>
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="userFilters.page >= totalPagesUsers"
            @click="userFilters.page++"
          >
            Successiva
          </button>
        </div>
      </div>
    </div>

    <!-- 3. Segnalazioni -->
    <div id="reports-section" class="card border mb-4">
      <div class="card-header bg-body-tertiary fw-semibold">Segnalazioni</div>
      <div class="card-body">
        <div class="row g-2 mb-3">
          <div class="col-md-6">
            <input
              v-model="reportFilters.search_report"
              type="text"
              class="form-control form-control-sm"
              placeholder="Cerca motivo, descrizione, utenti..."
            />
          </div>
          <div class="col-md-3">
            <select v-model="reportFilters.status_report" class="form-select form-select-sm">
              <option value="pending">In attesa (pending)</option>
              <option value="resolved">Risolte (resolved)</option>
              <option value="dismissed">Archiviate (dismissed)</option>
              <option value="">Tutti gli stati</option>
            </select>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-3">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Motivo &amp; Descrizione</th>
                <th>Segnalato</th>
                <th>Stato</th>
                <th>Note admin / Azioni</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!reports.length">
                <td colspan="5" class="text-center text-muted py-3">Nessuna segnalazione.</td>
              </tr>
              <tr v-for="rep in reports" :key="rep.id_report">
                <td>#{{ rep.id_report }}</td>
                <td>
                  <div class="fw-semibold">{{ rep.reason }}</div>
                  <div class="small text-muted">{{ rep.description }}</div>
                </td>
                <td>@{{ rep.reported_username || '-' }}</td>
                <td><span class="badge text-bg-secondary">{{ rep.status }}</span></td>
                <td>
                  <div class="d-flex flex-column flex-md-row gap-2">
                    <input
                      v-model="adminNotes[rep.id_report]"
                      type="text"
                      class="form-control form-control-sm"
                      placeholder="Note admin..."
                    />
                    <div class="btn-group btn-group-sm">
                      <button
                        type="button"
                        class="btn btn-success"
                        @click="resolveReport(rep.id_report)"
                      >
                        Risolvi
                      </button>
                      <button
                        type="button"
                        class="btn btn-outline-secondary"
                        @click="dismissReport(rep.id_report)"
                      >
                        Ignora
                      </button>
                    </div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-between align-items-center">
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="reportFilters.reports_page <= 1"
            @click="reportFilters.reports_page--"
          >
            Precedente
          </button>
          <span class="small text-muted">
            Pagina {{ reportFilters.reports_page }} di {{ totalPagesReports }}
          </span>
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="reportFilters.reports_page >= totalPagesReports"
            @click="reportFilters.reports_page++"
          >
            Successiva
          </button>
        </div>
      </div>
    </div>

    <!-- 4. Partite -->
    <div id="matches-section" class="card border">
      <div class="card-header bg-body-tertiary fw-semibold">Partite</div>
      <div class="card-body">
        <div class="row g-2 mb-3">
          <div class="col-md-4">
            <input
              v-model="matchFilters.search_match"
              type="text"
              class="form-control form-control-sm"
              placeholder="Cerca luogo o host..."
            />
          </div>
          <div class="col-md-3">
            <select v-model="matchFilters.status_match" class="form-select form-select-sm">
              <option value="">Tutti gli stati</option>
              <option value="programmed">Programmate</option>
              <option value="playing">In corso</option>
              <option value="ended">Finite</option>
              <option value="canceled">Annullate</option>
            </select>
          </div>
          <div class="col-md-3">
            <input
              v-model="matchFilters.date_match"
              type="date"
              class="form-control form-control-sm"
            />
          </div>
          <div class="col-md-2">
            <select v-model="matchFilters.format_match" class="form-select form-select-sm">
              <option value="">Tutti i formati</option>
              <option value="5v5">5v5</option>
              <option value="7v7">7v7</option>
              <option value="11v11">11v11</option>
            </select>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-3">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Luogo / Data</th>
                <th>Host</th>
                <th>Stato</th>
                <th class="text-end">Azioni</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!matches.length">
                <td colspan="5" class="text-center text-muted py-3">Nessuna partita trovata.</td>
              </tr>
              <tr v-for="m in matches" :key="m.id_match">
                <td>#{{ m.id_match }}</td>
                <td>
                  <div>{{ m.place }}</div>
                  <div class="small text-muted">{{ m.date }} · {{ m.format }}</div>
                </td>
                <td>@{{ m.host_username }}</td>
                <td><span class="badge text-bg-info">{{ m.status }}</span></td>
                <td class="text-end">
                  <div class="btn-group btn-group-sm">
                    <button
                      v-if="m.status !== 'canceled'"
                      type="button"
                      class="btn btn-outline-warning"
                      @click="cancelMatch(m.id_match)"
                    >
                      Annulla
                    </button>
                    <button
                      type="button"
                      class="btn btn-outline-danger"
                      @click="deleteMatch(m.id_match)"
                    >
                      Elimina
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-between align-items-center">
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="matchFilters.matches_page <= 1"
            @click="matchFilters.matches_page--"
          >
            Precedente
          </button>
          <span class="small text-muted">
            Pagina {{ matchFilters.matches_page }} di {{ totalPagesMatches }}
          </span>
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="matchFilters.matches_page >= totalPagesMatches"
            @click="matchFilters.matches_page++"
          >
            Successiva
          </button>
        </div>
      </div>
    </div>
  </div>
</template>