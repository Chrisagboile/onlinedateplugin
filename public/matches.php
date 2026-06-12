<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    echo '<p>Please login first.</p>';
    return;
}

ob_start();
?>

<div class="ccp-matches">

    <h2>My Matches</h2>

    <div id="ccp-match-list">
        Loading...
    </div>

</div>

<script>

async function loadMatches()
{
    const response = await fetch(
        ccpData.rest_url + '/matches'
    );

    const data = await response.json();

    let html = '';

    if (!data.matches.length) {

        html = '<p>No matches yet.</p>';

    } else {

        data.matches.forEach(match => {

            html += `
                <div class="ccp-match-card">
                    <strong>Match #${match.id}</strong>
                    <br>
                    Compatibility:
                    ${match.compatibility_score}%
                </div>
            `;
        });
    }

    document.getElementById(
        'ccp-match-list'
    ).innerHTML = html;
}

loadMatches();

</script>

<?php
echo ob_get_clean();