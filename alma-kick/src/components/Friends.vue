<script setup>
  import { ref, onMounted } from 'vue'
  import Popup from './Popup.vue'

  const myFriendCode = ref('')
  const friends = ref([])
  const newFriendCode = ref('')
  const loading = ref(true)
  const submitting = ref(false)
  const copied = ref(false)

  const API_BASE = '/progetto-web/alma-kick/backend/api/friends'

  const popup = ref({ show: false, title: '', message: '', type: 'info' })
  function showPopup(message, type = 'info', title = '') {
    popup.value = { show: true, title, message, type }
  }

  const fetchFriendsData = async () => {
    loading.value = true
    try {
      const res = await fetch(API_BASE, {
        credentials: 'include'
      })

      const data = await res.json()
      if (!res.ok) throw new Error(data.errore || 'Errore nel caricamento degli amici.')

      myFriendCode.value = data.friend_code || ''
      friends.value = data.friends || []
    } catch (err) {
      showPopup(err.message, 'danger')
    } finally {
      loading.value = false
    }
  }

  const copyCode = async () => {
    if (!myFriendCode.value) return
    try {
      await navigator.clipboard.writeText(myFriendCode.value)
      copied.value = true
      setTimeout(() => (copied.value = false), 2000)
    } catch {
      showPopup('Impossibile copiare automaticamente il codice.', 'warning')
    }
  }

  const addFriend = async () => {
    const code = newFriendCode.value.trim().toUpperCase()
    if (!code) return

    submitting.value = true

    try {
      const res = await fetch(API_BASE, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ friend_code: code })
      })
      const data = await res.json()

      if (!res.ok) {
        throw new Error(data.errore || 'Impossibile aggiungere questo amico.')
      }

      showPopup(data.message || 'Amico aggiunto!', 'success')
      newFriendCode.value = ''
      await fetchFriendsData()
    } catch (err) {
      showPopup(err.message, 'danger')
    } finally {
      submitting.value = false
    }
  }

  const removeFriend = async (friendId) => {
    try {
      const res = await fetch(`${API_BASE}?id=${friendId}`, {
        method: 'DELETE',
        credentials: 'include'
      })
      const data = await res.json()

      if (!res.ok) {
        throw new Error(data.errore || 'Errore durante la rimozione.')
      }

      friends.value = friends.value.filter((f) => f.id_user !== friendId)
      if (data.friend_code) {
        myFriendCode.value = data.friend_code
      }

      showPopup(data.message || 'Amico rimosso. Il tuo codice amico è stato aggiornato.', 'info')
      
    } catch (err) {
      showPopup(err.message, 'danger')
    }
  }

  const formatDate = (dateStr) => {
    if (!dateStr) return ''
    return new Date(dateStr).toLocaleDateString('it-IT')
  }

  onMounted(fetchFriendsData)
</script>

<template>
  <div class="container py-4">
    <h1 class="h3 fw-bold mb-4">I miei Amici</h1>
    <div class="row g-4 mb-4">
      <!-- Sezione: Il mio codice amico -->
      <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h5 card-title mb-3">Il tuo codice amico</h2>
            <p class="card-text text-body-secondary small">
              Condividi questo codice con i tuoi amici per farti aggiungere subito.
              Se rimuovi un amico, il tuo codice cambierà automaticamente.
            </p>
            <div class="input-group">
              <input
                type="text"
                class="form-control font-monospace fw-bold text-uppercase"
                :value="myFriendCode || 'Caricamento...'"
                readonly
              />
              <button
                class="btn btn-outline-primary"
                type="button"
                :disabled="!myFriendCode"
                @click="copyCode"
              >
                {{ copied ? 'Copiato!' : 'Copia' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Sezione: Aggiungi un amico -->
      <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h5 card-title mb-3">Aggiungi un amico</h2>
            <p class="card-text text-body-secondary small">
              Inserisci il codice amico di un altro utente per aggiungerlo alla tua lista.
            </p>
            <form @submit.prevent="addFriend">
              <div class="input-group">
                <input
                  v-model="newFriendCode"
                  type="text"
                  class="form-control text-uppercase"
                  placeholder="Es. A1B2C3D4"
                  maxlength="12"
                  required
                />
                <button
                  class="btn btn-primary"
                  type="submit"
                  :disabled="submitting || !newFriendCode.trim()"
                >
                  <span
                    v-if="submitting"
                    class="spinner-border spinner-border-sm me-1"
                    role="status"
                    aria-hidden="true"
                  ></span>
                  Aggiungi
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Sezione: Elenco amici -->
    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0">Elenco Amici</h2>
        <span class="badge text-bg-secondary rounded-pill">{{ friends.length }}</span>
      </div>

      <div v-if="loading" class="card-body text-center py-4">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Caricamento...</span>
        </div>
      </div>

      <div v-else-if="friends.length === 0" class="card-body text-center text-body-secondary py-4">
        Non hai ancora aggiunto nessun amico.
      </div>

      <ul v-else class="list-group list-group-flush">
        <li
          v-for="friend in friends"
          :key="friend.id_user"
          class="list-group-item d-flex justify-content-between align-items-center"
        >
          <div>
            <div class="fw-semibold">
              <span> {{ friend.name }}</span>
              <span> {{ friend.surname }}</span>
              <span> {{ friend.username }}</span>
            </div>
            <small class="text-body-secondary">
              Codice: <span class="font-monospace">{{ friend.friend_code }}</span>
              <span v-if="friend.start_friendship">
                · Amici dal {{ formatDate(friend.start_friendship) }}
              </span>
            </small>
          </div>

          <button
            type="button"
            class="btn btn-outline-danger btn-sm"
            title="Rimuovi amicizia"
            aria-label="Rimuovi amicizia"
            @click="removeFriend(friend.id_user)"
          >
            &times;
          </button>
        </li>
      </ul>
    </div>

    <Popup
      :show="popup.show"
      :title="popup.title"
      :message="popup.message"
      :type="popup.type"
      @close="popup.show = false"
    />
  </div>
</template>