<?php

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
?>

<div class="ccp-search-page">

    <h2>Find Singles</h2>

    <form id="ccp-search-form">

        <p>
            <label>Gender</label>
            <select name="gender">
                <option value="">Any</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
            </select>
        </p>

        <p>
            <label>Location</label>
            <input type="text" name="location">
        </p>

        <button type="submit">
            Search
        </button>

    </form>

    <hr>

    <div id="ccp-search-results"></div>

</div>

<script>

document
.getElementById('ccp-search-form')
.addEventListener('submit', async function(e){

    e.preventDefault();

    const params = new URLSearchParams(
        new FormData(this)
    );

    const response = await fetch(
        ccpData.rest_url +
        '/search?' +
        params.toString()
    );

    const data = await response.json();

    let html = '';

    data.results.forEach(profile => {

        html += `
            <div class="ccp-profile-card">

                <h3>${profile.display_name}</h3>

                <p>
                    ${profile.location || ''}
                </p>

                <button
                    onclick="likeUser(${profile.user_id})"
                >
                    Like ❤️
                </button>

                <button
                    onclick="passUser(${profile.user_id})"
                >
                    Pass
                </button>

            </div>
        `;
    });

    document.getElementById(
        'ccp-search-results'
    ).innerHTML = html;
});

async function swipe(id, action)
{
    const formData = new FormData();

    formData.append(
        'target_id',
        id
    );

    formData.append(
        'action',
        action
    );

    const response = await fetch(
        ccpData.rest_url + '/swipe',
        {
            method: 'POST',
            body: formData
        }
    );

    const data = await response.json();

    if (data.matched) {

        alert(
            '🎉 It is a Match! (' +
            data.compatibility +
            '%)'
        );
    }
}

function likeUser(id)
{
    swipe(id, 'like');
}

function passUser(id)
{
    swipe(id, 'pass');
}

</script>

<?php
echo ob_get_clean();