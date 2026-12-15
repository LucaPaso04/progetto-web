<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';

// Proprietà (props) ricevute dal componente Popup
const props = defineProps({
  // Controlla se il popup è visibile
  show: {
    type: Boolean,
    default: false
  },
  // Titolo visualizzato nell'intestazione del popup
  title: {
    type: String,
    default: 'Notifica'
  },
  // Messaggio principale del popup
  message: {
    type: String,
    default: ''
  },
  // Variante visiva: 'success' | 'danger' | 'warning' | 'info'
  type: {
    type: String,
    default: 'info'
  },
  // Testo del pulsante di conferma/chiusura
  confirmText: {
    type: String,
    default: 'OK'
  },
  // Se true, il click sull'overlay scuro chiude il popup
  closeOnBackdrop: {
    type: Boolean,
    default: true
  }
});

// Eventi emessi verso il componente genitore
const emit = defineEmits(['close', 'confirm']);

// Configurazione Bootstrap per icona, pulsante e titolo predefinito in base al tipo
const variantConfig = computed(() => {
  switch (props.type) {
    case 'success':
      return {
        iconClass: 'bi-check-circle-fill text-success',
        btnClass: 'btn-success',
        defaultTitle: 'Operazione completata'
      };
    case 'danger':
      return {
        iconClass: 'bi-exclamation-octagon-fill text-danger',
        btnClass: 'btn-danger',
        defaultTitle: 'Errore'
      };
    case 'warning':
      return {
        iconClass: 'bi-exclamation-triangle-fill text-warning',
        btnClass: 'btn-warning',
        defaultTitle: 'Attenzione'
      };
    default:
      return {
        iconClass: 'bi-info-circle-fill text-primary',
        btnClass: 'btn-primary',
        defaultTitle: 'Informazione'
      };
  }
});

// Titolo finale del popup
const resolvedTitle = computed(() => props.title || variantConfig.value.defaultTitle);

// Emette l'evento di chiusura
function handleClose() {
  emit('close');
}

// Emette l'evento di conferma e poi chiude il popup
function handleConfirm() {
  emit('confirm');
  emit('close');
}

// Chiude il popup se si clicca sull'overlay esterno (se abilitato)
function handleBackdropClick() {
  if (props.closeOnBackdrop) {
    handleClose();
  }
}

// Chiude il popup quando viene premuto il tasto ESC
function handleKeydown(event) {
  if (event.key === 'Escape' && props.show) {
    handleClose();
  }
}

// Blocca o ripristina lo scroll della pagina quando il popup è aperto o chiuso
watch(
  () => props.show,
  (isOpen) => {
    document.body.style.overflow = isOpen ? 'hidden' : '';
  }
);

// Registra l'ascolto della tastiera al montaggio
onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
});

// Rimuove l'ascolto e ripristina lo scroll allo smontaggio
onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
  document.body.style.overflow = '';
});
</script>

<template>
  <!-- Teleporta il popup nel body usando solo classi di posizionamento e modal di Bootstrap -->
  <Teleport to="body">
    <div
      v-if="show"
      class="modal fade show d-flex align-items-center justify-content-center position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 z-3 p-3"
      tabindex="-1"
      role="dialog"
      aria-modal="true"
      :aria-label="resolvedTitle"
      @click.self="handleBackdropClick"
    >
      <div class="modal-dialog m-0 w-100">
        <div class="modal-content border shadow-lg rounded-3 bg-body text-body">
          <!-- Intestazione con icona Bootstrap Icons, titolo e pulsante chiudi -->
          <div class="modal-header px-4 py-3 d-flex align-items-center gap-2">
            <i :class="['bi fs-5', variantConfig.iconClass]" aria-hidden="true"></i>
            <h5 class="modal-title fw-semibold mb-0 flex-grow-1">{{ resolvedTitle }}</h5>
            <button
              type="button"
              class="btn-close"
              aria-label="Chiudi"
              @click="handleClose"
            ></button>
          </div>

          <!-- Corpo del popup -->
          <div class="modal-body px-4 py-3">
            <slot>
              <p class="mb-0">{{ message }}</p>
            </slot>
          </div>

          <!-- Footer con pulsante di conferma/chiusura -->
          <div class="modal-footer px-4 py-2 bg-body-tertiary d-flex justify-content-end gap-2">
            <slot name="actions">
              <button
                type="button"
                :class="['btn btn-sm px-3', variantConfig.btnClass]"
                @click="handleConfirm"
              >
                {{ confirmText }}
              </button>
            </slot>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>