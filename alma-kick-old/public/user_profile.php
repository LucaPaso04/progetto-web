<!--Header template-->
<?php
    $titolo = "Welcome";
    include_once($_SERVER['DOCUMENT_ROOT'] . '/templates/header.php');
?>

<div class="container my-5">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">Profilo Utente</h2>
        </div>
    </div>

    <!-- Sezione Statistiche -->
    <div class="row text-center mb-5">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card text-bg-primary shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Presenze</h5>
                    <p class="card-text display-4 fw-bold">42</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card text-bg-success shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Partite Organizzate</h5>
                    <p class="card-text display-4 fw-bold">15</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-warning shadow-sm h-100">
                <div class="card-body text-dark">
                    <h5 class="card-title">Gol Totali</h5>
                    <p class="card-text display-4 fw-bold">28</p>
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
                        <li class="list-group-item px-0"><strong>Nome:</strong> Mario Rossi</li>
                        <li class="list-group-item px-0"><strong>Ruolo:</strong> Attaccante</li>
                        <li class="list-group-item px-0"><strong>Telefono:</strong> +39 333 1234567</li>
                    </ul>

                    <!-- Form Cambio Dati -->
                    <h6 class="text-muted mb-3">Aggiorna Credenziali</h6>
                    <form action="update_profile.php" method="POST">
                        <div class="mb-3">
                            <label for="userEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="userEmail" name="email" value="mario.rossi@email.it" required>
                        </div>
                        <div class="mb-3">
                            <label for="userPassword" class="form-label">Nuova Password</label>
                            <input type="password" class="form-control" id="userPassword" name="password" placeholder="Inserisci per modificare">
                            <div class="form-text">Lascia vuoto se non vuoi cambiare password.</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Salva Modifiche</button>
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
                            <!-- Esempio di riga popolata dinamicamente -->
                            <tr>
                                <td>24/08/2026</td>
                                <td>Campetto San Siro</td>
                                <td><span class="badge text-bg-success">Vittoria (5-3)</span></td>
                                <td>2</td>
                                <td><a href="match_details.php?id=1" class="btn btn-sm btn-outline-secondary">Vedi</a></td>
                            </tr>
                            <tr>
                                <td>18/08/2026</td>
                                <td>Polisportiva Lame</td>
                                <td><span class="badge text-bg-danger">Sconfitta (1-2)</span></td>
                                <td>0</td>
                                <td><a href="match_details.php?id=2" class="btn btn-sm btn-outline-secondary">Vedi</a></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!--Footer template-->
<?php
    include_once($_SERVER['DOCUMENT_ROOT'] . '/templates/footer.php');
?>