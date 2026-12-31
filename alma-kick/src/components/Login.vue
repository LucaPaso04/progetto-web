<script setup>
    import { ref } from 'vue';
    import { useRouter } from 'vue-router'

    const router = useRouter()

    //Variabili di login
    const mail = ref('');
    const password = ref('');

    const errore = ref('');
    const caricamento = ref(false);
    const emit = defineEmits(['login-effettuato']);

    async function inviaLogin(){
        caricamento.value = true;

        try{
            const response = await fetch('/progetto-web/alma-kick/backend/api/login', {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    mail: mail.value.trim(),
                    password: password.value
                })
            });

            const dati = await response.json();

            if(!response.ok){
                errore.value = dati.Errore || dati.errore || 'Errore durante il login';
                return;
            }

            //Passaggio dati dell'utente a App.vue
            emit('login-effettuato', dati);

            //Reindirizzamento a pagina utente
            //DA AGGIUNGERE REINDIRIZZAMENTO ADMIN/UTENTE
            router.push('/User')
        } catch (e) {
            errore.value = 'Errore durante il login';
        } finally {
            caricamento.value = false;
        }
    }
</script>

<template>
    <section class="card card-background">
        <div class="card-body">
            <div class="text-center">
                <h1>Login</h1>
            </div>
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <form @submit.prevent="inviaLogin">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" v-model="mail" required>
                        </div>
                        <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" v-model="password" required>
                        </div>
                         <p v-if="errore" class="text-danger">
                            {{ errore }}
                        </p>

                        <button type="submit" class="btn btn-primary w-100" :disabled="caricamento">
                            {{ caricamento ? 'Login...' : 'Login' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
    @import '../assets/login.css';
</style>