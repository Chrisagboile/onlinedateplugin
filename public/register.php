<?php

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
?>

<div class="ccp-register-form">

    <h2>Create Account</h2>

    <form id="ccp-register">

        <p>
            <label>Username</label>
            <input type="text" name="username" required>
        </p>

        <p>
            <label>Email</label>
            <input type="email" name="email" required>
        </p>

        <p>
            <label>Password</label>
            <input type="password" name="password" required>
        </p>

        <button type="submit">
            Register
        </button>

    </form>

    <div id="ccp-register-message"></div>

</div>

<script>
document.getElementById('ccp-register')
.addEventListener('submit', async function(e){

    e.preventDefault();

    const form = new FormData(this);

    const response = await fetch(
        ccpData.rest_url + '/register',
        {
            method: 'POST',
            body: form
        }
    );

    const data = await response.json();

    document.getElementById('ccp-register-message')
        .innerHTML = data.success
            ? 'Verification email sent'
            : 'Registration failed';
});
</script>

<?php
echo ob_get_clean();