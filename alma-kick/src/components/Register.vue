<script setup>
    require
</script>

<template>
    <div class="flex-grow-1 d-flex justify-content-center align-items-center">
        <div>
            <form method="post" action="/php/register.php">
            <h1>Registrazione</h1>
            <input type="text" id="username" placeholder="Username" name="username" maxlength="50" required>
            <input type="password" id="password" placeholder="Password" name="password" required>
            <button type="submit" name="register">Registrati</button>
        </form>
        </div>
    </div>
</template>