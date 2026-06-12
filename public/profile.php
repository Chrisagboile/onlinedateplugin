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

<div class="ccp-profile-page">

    <h2>My Dating Profile</h2>

    <form id="ccp-profile-form">

        <p>
            <label>Display Name</label>
            <input
                type="text"
                name="display_name"
                id="display_name"
            >
        </p>

        <p>
            <label>Gender</label>
            <select
                name="gender"
                id="gender"
            >
                <option value="">Select</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
            </select>
        </p>

        <p>
            <label>Date of Birth</label>
            <input
                type="date"
                name="birthdate"
                id="birthdate"
            >
        </p>

        <p>
            <label>Location</label>
            <input
                type="text"
                name="location"
                id="location"
            >
        </p>

        <p>
            <label>Bio</label>
            <textarea
                name="bio"
                id="bio"
                rows="6"
            ></textarea>
        </p>

        <button type="submit">
            Save Profile
        </button>

    </form>

    <div id="ccp-profile-message"></div>

</div>

<script>

async function loadProfile()
{
    const response = await fetch(
        ccpData.rest_url + '/profile'
    );

    const data = await response.json();

    if (!data.profile) {
        return;
    }

    document.getElementById('display_name').value =
        data.profile.display_name || '';

    document.getElementById('gender').value =
        data.profile.gender || '';

    document.getElementById('birthdate').value =
        data.profile.birthdate || '';

    document.getElementById('location').value =
        data.profile.location || '';

    document.getElementById('bio').value =
        data.profile.bio || '';
}

loadProfile();

document
.getElementById('ccp-profile-form')
.addEventListener('submit', async function(e){

    e.preventDefault();

    const formData = new FormData(this);

    const response = await fetch(
        ccpData.rest_url + '/profile',
        {
            method: 'POST',
            body: formData
        }
    );

    const data = await response.json();

    document.getElementById(
        'ccp-profile-message'
    ).innerHTML = data.message;
});

</script>

<?php

echo ob_get_clean();