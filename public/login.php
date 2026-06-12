<?php

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
?>

<div class="ccp-login-form">

    <h2>Login</h2>

    <form id="ccp-login">

        <p>
            <label>Username</label>
            <input type="text" name="username" required>
        </p>

        <p>
            <label>Password</label>
            <input type="password" name="password" required>
        </p>

        <button type="submit">
            Login
        </button>

    </form>

    <div id="ccp-login-message"></div>

</div>

<script>
document.getElementById('ccp-login')
.addEventListener('submit', async function(e){

    e.preventDefault();

    const form = new FormData(this);

    const response = await fetch(
        ccpData.rest_url + '/login',
        {
            method: 'POST',
            body: form
        }
    );

    const data = await response.json();

    document.getElementById('ccp-login-message')
        .innerHTML = data.success
            ? 'Login successful'
            : 'Login failed';
});
</script>

<?php
echo ob_get_clean();