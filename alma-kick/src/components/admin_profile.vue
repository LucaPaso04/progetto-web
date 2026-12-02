<script setup>
import { ref, onMounted, watch } from 'vue';

// --- Stato statistiche principali (da AdminController::index) ---
const stats = ref({
  total_users: 0,
  banned_users: 0,
  total_matches: 0,
  active_matches: 0,
  finished_matches: 0,
  cancelled_matches: 0,
  pending_reports: 0
});

const rolesDist = ref([]);
const regTrend = ref([]);
const reportSummary = ref({ pending: 0, resolved: 0, dismissed: 0 });

// --- Feedback / Messaggi ---
const alertMessage = ref('');
const alertType = ref('success');

// --- Utenti: filtri, ordinamento, paginazione e lista ---
const users = ref([]);
const userFilters = ref({
  search: '',
  role: '',
  status: '',
  problematic: '',
  sort: 'username',
  order: 'asc',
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

function showAlert(msg, type = 'success') {
  alertMessage.value = msg;
  alertType.value = type;
}

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

// Carica dashboard completa (adatta l'URL al tuo endpoint JSON in AdminController)
async function loadDashboard() {
  try {
    const params = new URLSearchParams({
      ...userFilters.value,
      ...reportFilters.value,
      ...matchFilters.value
    });

    const res = await fetch(`/admin/data?${params.toString()}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    if (!res.ok) return;

    const data = await res.json();
    if (data.stats) stats.value = data.stats;
    if (data.rolesDist) rolesDist.value = data.rolesDist;
    if (data.regTrend) regTrend.value = data.regTrend;

    reportSummary.value = {
      pending: data.stats?.pending_reports ?? 0,
      resolved: data.resolvedReports ?? 0,
      dismissed: data.dismissedReports ?? 0
    };

    users.value = data.users ?? [];
    totalPagesUsers.value = Math.max(1, Number(data.totalPagesUsers ?? 1));

    reports.value = data.reports ?? [];
    totalPagesReports.value = Math.max(1, Number(data.totalPagesReports ?? 1));

    matches.value = data.matches ?? [];
    totalPagesMatches.value = Math.max(1, Number(data.totalPagesMatches ?? 1));
  } catch (err) {
    showAlert('Errore nel caricamento delle statistiche.', 'danger');
  }
}

async function postAction(url, payload) {
  const formData = new FormData();
  Object.entries(payload).forEach(([key, val]) => {
    if (val !== undefined && val !== null) formData.append(key, val);
  });

  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': getCsrfToken()
    },
    body: formData
  });

  const result = await res.json().catch(() => ({}));
  if (result.success) {
    showAlert(result.message || 'Operazione completata.', 'success');
    await loadDashboard();
  } else {
    showAlert(result.message || 'Operazione non riuscita.', 'danger');
  }
}

// Azioni utenti
const banUser = (username) => postAction('/admin/ban', { user_id: username });
const unbanUser = (username) => postAction('/admin/unban', { user_id: username });

// Azioni segnalazioni
const resolveReport = (id) =>
  postAction(`/admin/reports/${id}/resolve`, { admin_notes: adminNotes.value[id] || '' });

const dismissReport = (id) =>
  postAction(`/admin/reports/${id}/dismiss`, { admin_notes: adminNotes.value[id] || '' });

// Azioni partite
const forceCancelMatch = (matchId) =>
  postAction('/admin/matches/force-cancel', { match_id: matchId });

const deleteMatch = (matchId) =>
  postAction('/admin/matches/delete', { match_id: matchId });

watch([userFilters, reportFilters, matchFilters], loadDashboard, { deep: true });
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
      <button type="button" class="btn btn-outline-primary btn-sm" @click="loadDashboard">
        Aggiorna dati
      </button>
    </div>

    <!-- Messaggio esito -->
    <div
      v-if="alertMessage"
      :class="`alert alert-${alertType} alert-dismissible fade show`"
      role="alert"
    >
      {{ alertMessage }}
      <button type="button" class="btn-close" @click="alertMessage = ''"></button>
    </div>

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
              Risolte: {{ reportSummary.resolved }} · Archiviate: {{ reportSummary.dismissed }}
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- 2. Distribuzione Ruoli & Andamento Iscrizioni -->
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="card h-100 border">
          <div class="card-header bg-light fw-semibold">Distribuzione ruoli preferiti</div>
          <div class="card-body">
            <div v-if="!rolesDist.length" class="text-muted small">Nessun dato disponibile.</div>
            <div v-for="item in rolesDist" :key="item.preferred_role" class="mb-2">
              <div class="d-flex justify-content-between small mb-1">
                <span>{{ item.preferred_role }}</span>
                <strong>{{ item.count }}</strong>
              </div>
              <div class="progress" style="height: 8px;">
                <div
                  class="progress-bar"
                  role="progressbar"
                  :style="{
                    width: stats.total_users
                      ? Math.min(100, Math.round((item.count / stats.total_users) * 100)) + '%'
                      : '0%'
                  }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card h-100 border">
          <div class="card-header bg-light fw-semibold">Trend iscrizioni recenti</div>
          <div class="card-body">
            <div v-if="!regTrend.length" class="text-muted small">Nessuna iscrizione registrata.</div>
            <ul class="list-group list-group-flush">
              <li
                v-for="row in regTrend.slice(-6)"
                :key="row.reg_date"
                class="list-group-item d-flex justify-content-between align-items-center px-0"
              >
                <span>{{ row.reg_date }}</span>
                <span class="badge text-bg-primary rounded-pill">{{ row.count }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Gestione Utenti -->
    <div id="users-section" class="card border mb-4">
      <div class="card-header bg-light fw-semibold">Gestione Utenti</div>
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
              <option value="super_admin">super_admin</option>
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
              <tr v-for="u in users" :key="u.username">
                <td class="fw-semibold">@{{ u.username }}</td>
                <td>
                  <div>{{ u.name }}</div>
                  <div class="small text-muted">{{ u.email }}</div>
                </td>
                <td><span class="badge text-bg-light border text-dark">{{ u.role }}</span></td>
                <td>{{ u.weather_cancels ?? 0 }}</td>
                <td>
                  <span v-if="u.is_banned" class="badge text-bg-danger">Bannato</span>
                  <span v-else class="badge text-bg-success">Attivo</span>
                </td>
                <td class="text-end">
                  <div class="btn-group btn-group-sm">
                    <button
                      v-if="!u.is_banned"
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

    <!-- 4. Segnalazioni -->
    <div id="reports-section" class="card border mb-4">
      <div class="card-header bg-light fw-semibold">Segnalazioni</div>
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
              <tr v-for="rep in reports" :key="rep.id">
                <td>#{{ rep.id }}</td>
                <td>
                  <div class="fw-semibold">{{ rep.reason }}</div>
                  <div class="small text-muted">{{ rep.description }}</div>
                </td>
                <td>@{{ rep.reported_username || '-' }}</td>
                <td><span class="badge text-bg-secondary">{{ rep.status }}</span></td>
                <td>
                  <div class="d-flex flex-column flex-md-row gap-2">
                    <input
                      v-model="adminNotes[rep.id]"
                      type="text"
                      class="form-control form-control-sm"
                      placeholder="Note admin..."
                    />
                    <div class="btn-group btn-group-sm">
                      <button
                        type="button"
                        class="btn btn-success"
                        @click="resolveReport(rep.id)"
                      >
                        Risolvi
                      </button>
                      <button
                        type="button"
                        class="btn btn-outline-secondary"
                        @click="dismissReport(rep.id)"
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

    <!-- 5. Partite -->
    <div id="matches-section" class="card border">
      <div class="card-header bg-light fw-semibold">Partite</div>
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
              <option value="open">Aperte</option>
              <option value="full">Complete</option>
              <option value="finished">Finite</option>
              <option value="cancelled">Annullate</option>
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
            <input
              v-model="matchFilters.format_match"
              type="text"
              class="form-control form-control-sm"
              placeholder="Formato (es. 5v5)"
            />
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-3">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Luogo</th>
                <th>Host</th>
                <th>Stato</th>
                <th class="text-end">Azioni</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!matches.length">
                <td colspan="5" class="text-center text-muted py-3">Nessuna partita trovata.</td>
              </tr>
              <tr v-for="m in matches" :key="m.id">
                <td>#{{ m.id }}</td>
                <td>{{ m.location }}</td>
                <td>@{{ m.host_username }}</td>
                <td><span class="badge text-bg-info">{{ m.status }}</span></td>
                <td class="text-end">
                  <div class="btn-group btn-group-sm">
                    <button
                      v-if="m.status !== 'cancelled'"
                      type="button"
                      class="btn btn-outline-warning"
                      @click="forceCancelMatch(m.id)"
                    >
                      Annulla
                    </button>
                    <button
                      type="button"
                      class="btn btn-outline-danger"
                      @click="deleteMatch(m.id)"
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