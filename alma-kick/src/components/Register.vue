<script setup>
    import { ref } from 'vue';
    import { useRouter } from 'vue-router'

    const router = useRouter()

    //Variabili di creazione utente
    const username = ref('');
    const name = ref('');
    const surname = ref('');
    const mail = ref('');
    const confermaMail = ref('');
    const phone = ref('');
    const password = ref('');
    const confermaPassword = ref('');

    const errore = ref('');
    const caricamento = ref(false);

    async function inviaRegistrazione(){
        errore.value = '';

        //Controllo conferma mail
        if(mail.value.trim() !== confermaMail.value.trim()){
            errore.value = 'Le email non corrispondono';
            return;
        }

        //Controllo conferma password
        if(password.value !== confermaPassword.value){
            errore.value = 'Le password non corrispondono';
            return;
        }

        caricamento.value = true;

        try{
            const response = await fetch('/progetto-web/alma-kick/backend/api/register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    username: username.value.trim(),
                    name: name.value.trim(),
                    surname: surname.value.trim(),
                    mail: mail.value.trim(),
                    phone: phone.value.trim(),
                    password: password.value
                })
            });

            const dati = await response.json();

            if(!response.ok){
                errore.value = dati.Errore || dati.errore || 'Errore durante la registrazione';
                return;
            }

            //Reindirizzamento a pagina di login se registrazione corretta
            router.push('/Login');
        } catch (e) {
            errore.value = 'Errore durante la registrazione';
        } finally {
            caricamento.value = false;
        }
    }
</script>

<template>
    <section class="card card-background">
        <div class="card-body">
            <div class="text-center">
                <h1>Registrazione</h1>
            </div>
            <div class="container mt-2">
                <div class="row justify-content-center">
                    <form @submit.prevent="inviaRegistrazione">
                        <div class="mb-3">
                            <label class="form-label">Nome  Utente</label>
                            <input type="text" class="form-control" v-model="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Numero di Telefono</label>
                            <input type="tel" maxlength="10" class="form-control" v-model="phone" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nome</label>
                                <input type="text" class="form-control" v-model="name" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cognome</label>
                                <input type="text" class="form-control" v-model="surname" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" v-model="mail" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Conferma Email</label>
                            <input type="email" class="form-control" v-model="confermaMail" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" v-model="password" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Conferma Password</label>
                                <input type="password" class="form-control" v-model="confermaPassword" required>
                            </div>
                        </div>
                        <p v-if="errore" class="text-danger">
                            {{ errore }}
                        </p>

                        <button type="submit" class="btn btn-primary w-100" :disabled="caricamento">
                            {{ caricamento ? 'Registrazione...' : 'Registrati' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
    @import '../assets/register.css';
</style>