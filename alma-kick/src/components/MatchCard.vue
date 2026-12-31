<script setup>
import { computed } from 'vue'

// Definizione delle props del componente
const props = defineProps({
  match: { type: Object, required: true },
  isEnrolled: { type: Boolean, default: false },
})

// Evento join per notificare al componente genitore che l'utente vuole iscriversi alla partita
const emit = defineEmits(['join', 'leave'])

// Controllo se la partita è privata o pubblica
const isPrivate = computed(() => props.match.visibility === 'private')
</script>

<template>
  <div class="col-12 col-md-6 col-lg-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span
          class="badge"
          :class="isPrivate ? 'text-bg-warning' : 'text-bg-success'"
        >
          {{ isPrivate ? 'Privata' : 'Pubblica' }}
        </span>
        <span class="small text-body-secondary">
          @{{ match.host_username }}
        </span>
      </div>

      <div class="card-body d-flex flex-column">
        <h5 class="card-title">{{ match.place }}</h5>
        <p class="mb-2">Formato: {{ match.format }}</p>
        <p class="mb-2">Data: {{ match.date }}</p>
        <p class="mb-2">Ora: {{ match.hour.slice(0, 5) }}</p>
        <p class="mb-3">Giocatori: {{ match.max_players }}</p>

        <div class="d-flex gap-2 mt-auto">
          <RouterLink
            :to="`/Match/${match.id_match}`"
            class="btn btn-secondary"
            :class ="{ 'flex-grow-1': isEnrolled }"
          >
            Dettagli
          </RouterLink>
          <button
            v-if="!isEnrolled"
            type="button"
            class="btn btn-primary flex-grow-1"
            @click="emit('join', match.id_match)"
          >
            Iscriviti
          </button>
          <button
            v-else-if="Number(match.can_leave)"
            type="button"
            class="btn btn-danger flex-grow-1"
            @click="emit('leave', match.id_match)"
          >
            Esci
          </button>
        </div>
      </div>
    </div>
  </div>
</template>