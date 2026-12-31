<script setup>
    import { onMounted, reactive, ref } from 'vue'
    import MatchCard from './MatchCard.vue'
    import Popup from './Popup.vue'

    // Numero massimo di partite da visualizzare per pagina
    const LIMIT = 6
    // Stato reattivo per le partite a cui l'utente è iscritto
    const enrolled = reactive({ items: [], page: 1, totalPages: 1, loading: true })
    // Stato reattivo per le partite disponibili
    const available = reactive({ items: [], page: 1, totalPages: 1, loading: true })

    // Stato reattivo per il popup di scelta della squadra
    const teamModal = reactive({ show: false, match: null, joining: false,})

    // Stato reattivo per il popup di conferma uscita dalla partita
    const leaveModal = reactive({ show: false, matchId: null, loading: false })

    const popup = ref({ show: false, title: '', message: '', type: 'info' })

    function showPopup(message, type = 'info', title = '') {
        popup.value = { show: true, title, message, type }
    }

    // Funzione per caricare le partite da una sezione specifica
    async function loadSection(section, isEnrolled, page = 1) {
        section.loading = true
        try {
            // Imposta il flag per determinare se caricare le partite iscritte o disponibili
                const flag = isEnrolled ? 1 : 0
                const response = await fetch(
                `/progetto-web/alma-kick/backend/api/matches?enrolled=${flag}&page=${page}&limit=${LIMIT}`,
                { credentials: 'include' }
            )
            const data = await response.json()

            if (!response.ok) {
                throw new Error(data.errore || 'Errore nel caricamento delle partite')
            }

            // Aggiorna lo stato della sezione con i dati ricevuti
            section.items = data.matches
            section.page = data.page
            section.totalPages = data.total_pages
        } catch (err) {
            showPopup(err.message || 'Errore nel caricamento delle partite', 'danger')
        } finally {
            section.loading = false
        }
    }

    // Funzione per gestire l'iscrizione a una partita e mostrare il popup di scelta della squadra
    async function handleJoin(matchId) {
        try {
            const response = await fetch(`/progetto-web/alma-kick/backend/api/match?id=${matchId}`, {
                credentials: 'include',
            })
            const data = await response.json()
            if (!response.ok) throw new Error(data.errore || 'Errore nel caricamento')

            teamModal.match = data
            teamModal.show = true
        } catch (err) {
            showPopup(err.message || 'Errore nel caricamento', 'danger')
        }
    }

    // Funzione per mostrare il popup di conferma uscita dalla partita
    function handleLeave(matchId) {
        leaveModal.matchId = matchId
        leaveModal.show = true
    }

    // Funzione per confermare l'uscita da una partita
    async function confirmLeave() {
        try {
            const response = await fetch('/progetto-web/alma-kick/backend/api/matches/leave', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_match: leaveModal.matchId }),
            })
            const data = await response.json()
            if (!response.ok) throw new Error(data.errore || "Errore durante l'uscita")

            leaveModal.show = false

            // Se era l'ultima partita disponibile di una pagina > 1, torna alla precedente
            const nextEnrolledPage = enrolled.items.length === 1 && enrolled.page > 1 ? enrolled.page - 1 : enrolled.page

            await Promise.all([
                loadSection(enrolled, true, nextEnrolledPage),
                loadSection(available, false, available.page),
            ])
            showPopup('Sei uscito dalla partita.', 'info')
        } catch (err) {
            showPopup(err.message || "Errore durante l'uscita", 'danger')
        } finally {
            leaveModal.loading = false
        }
    }

    // Funzione per confermare l'iscrizione a una partita con la squadra scelta
    async function confirmJoin(team) {
        teamModal.joining = true
        try {
            const response = await fetch('/progetto-web/alma-kick/backend/api/matches/join', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_match: teamModal.match.id_match, team }),
            })
            const data = await response.json()
            if (!response.ok) throw new Error(data.errore || "Errore durante l'iscrizione")

            teamModal.show = false
            // Se era l'ultima partita disponibile di una pagina > 1, torna alla precedente
            const nextAvailablePage = available.items.length === 1 && available.page > 1 ? available.page - 1 : available.page
            await Promise.all([
                loadSection(enrolled, true, enrolled.page),
                loadSection(available, false, nextAvailablePage),
            ])
            showPopup(`Iscritto in Squadra ${team}!`, 'success')
        } catch (err) {
            showPopup(err.message || "Errore durante l'iscrizione", 'danger')
        } finally {
            teamModal.joining = false
        }
    }

    // Carica le partite iscritte e disponibili al montaggio del componente
    onMounted(() => {
        loadSection(enrolled, true, 1)
        loadSection(available, false, 1)
    })
</script>

<template>
    <div class="container py-4 flex-grow-1 d-flex flex-column">
        <!-- Sezione partite iscritte -->
        <section class="mb-5">
            <h2 class="mb-3">Le tue partite</h2>
            <p v-if="enrolled.loading">Caricamento...</p>
            <p v-else-if="enrolled.items.length === 0" class="text-body-secondary">
                Non sei ancora iscritto a nessuna partita.
            </p>
            <div v-else class="row g-3">
                <MatchCard
                    v-for="match in enrolled.items"
                    :key="match.id_match"
                    :match="match"
                    :is-enrolled="true"
                    @join="handleJoin"
                    @leave="handleLeave"
                />
            </div>

            <nav v-if="enrolled.totalPages > 1" class="mt-3" aria-label="Navigazione tra le pagine delle partite iscritte">
                <ul class="pagination pagination-sm justify-content-center">
                    <li class="page-item" :class="{ disabled: enrolled.page <= 1 }">
                        <button
                            class="page-link"
                            type="button"
                            @click="loadSection(enrolled, true, enrolled.page - 1)"
                        >
                            &laquo;
                        </button>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">
                            {{ enrolled.page }} / {{ enrolled.totalPages }}
                        </span>
                    </li>
                    <li class="page-item" :class="{ disabled: enrolled.page >= enrolled.totalPages }">
                        <button
                            class="page-link"
                            type="button"
                            @click="loadSection(enrolled, true, enrolled.page + 1)"
                        >
                            &raquo;
                        </button>
                    </li>
                </ul>
            </nav>
        </section>

        <!-- Sezione partite disponibili -->
        <section class="mb-4">
            <h2 class="mb-3">Partite disponibili</h2>
            <p v-if="available.loading">Caricamento...</p>
            <p v-else-if="available.items.length === 0" class="text-body-secondary">
                Non ci sono altre partite disponibili.
            </p>
            <div v-else class="row g-3">
                <MatchCard
                    v-for="match in available.items"
                    :key="match.id_match"
                    :match="match"
                    :is-enrolled="false"
                    @join="handleJoin"
                    @leave="handleLeave"
                />
            </div>

            <nav v-if="available.totalPages > 1" class="mt-3" aria-label="Navigazione tra le pagine delle partite disponibili">
                <ul class="pagination pagination-sm justify-content-center">
                    <li class="page-item" :class="{ disabled: available.page <= 1 }">
                        <button
                            class="page-link"
                            type="button"
                            @click="loadSection(available, false, available.page - 1)"
                        >
                            &laquo;
                        </button>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">
                            {{ available.page }} / {{ available.totalPages }}
                        </span>
                    </li>
                    <li class="page-item" :class="{ disabled: available.page >= available.totalPages }">
                        <button
                            class="page-link"
                            type="button"
                            @click="loadSection(available, false, available.page + 1)"
                        >
                            &raquo;
                        </button>
                    </li>
                </ul>
            </nav>
        </section>

        <div class="sticky-bottom d-flex justify-content-end mt-auto pt-3">
            <RouterLink
                to="/CreateMatch"
                class="btn-create-match btn btn-primary btn-lg rounded-circle shadow d-inline-flex align-items-center justify-content-center p-0"
                aria-label="Crea nuova partita"
            >
                <i class="bi bi-plus-lg"></i>
            </RouterLink>
        </div>

        <!-- Popup per i messaggi -->
        <Popup
            :show="popup.show"
            :title="popup.title"
            :message="popup.message"
            :type="popup.type"
            @close="popup.show = false"
        />

        <!-- Popup per la scelta della squadra -->
         <Popup
            :show="teamModal.show"
            title="Scegli la squadra"
            type="info"
            @close="teamModal.show = false"
        >
            <div v-if="teamModal.match" class="row g-3">
                <div
                    v-for="team in ['A', 'B']"
                    :key="team"
                    class="col-12 col-sm-6"
                >
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong>Squadra {{ team }}</strong>
                            <span class="badge text-bg-secondary">
                                {{
                                    (teamModal.match.max_players / 2) -
                                    teamModal.match.participants.filter((p) => p.team === team && p.status !== 'refused').length
                                }} posti
                            </span>
                        </div>
                        <ul class="list-group list-group-flush">
                            <li
                                v-if="teamModal.match.participants.filter((p) => p.team === team).length === 0"
                                class="list-group-item text-body-secondary small"
                            >
                                Nessun giocatore
                            </li>
                            <li
                                v-for="p in teamModal.match.participants.filter((p) => p.team === team)"
                                :key="p.id_user"
                                class="list-group-item small"
                            >
                                @{{ p.username }}
                            </li>
                        </ul>
                        <div class="card-footer mt-auto">
                            <button
                                type="button"
                                class="btn btn-primary btn-sm w-100"
                                :disabled="
                                teamModal.joining ||
                                teamModal.match.participants.filter((p) => p.team === team && p.status !== 'refused').length >=
                                    teamModal.match.max_players / 2 "
                                @click="confirmJoin(team)"
                            >
                                Entra in Squadra {{ team }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <template #actions>
                <button type="button" class="btn btn-sm btn-secondary" @click="teamModal.show = false">
                    Annulla
                </button>
            </template>
        </Popup>

        <!-- Popup per la conferma uscita dalla partita -->
        <Popup
            :show="leaveModal.show"
            type="warning"
            title="Conferma uscita"
            message="Sei sicuro di voler uscire da questa partita?"
            @close="leaveModal.show = false"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-secondary" @click="leaveModal.show = false">
                    Indietro
                </button>
                <button type="button" class="btn btn-sm btn-danger" :disabled="leaveModal.loading" @click="confirmLeave">
                    Esci
                </button>
            </template>
        </Popup>
    </div>
</template>

<style scoped>
    @import '../assets/home.css';
</style>