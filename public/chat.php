<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    echo '<p>Please login to access chat.</p>';
    return;
}

ob_start();
?>

<div class="ccp-chat-wrapper">

    <div class="ccp-chat-sidebar">

        <h3>Conversations</h3>

        <div id="ccp-conversations">
            Loading...
        </div>

    </div>

    <div class="ccp-chat-main">

        <div
            id="ccp-messages"
            class="ccp-messages"
        >
            Select a conversation
        </div>

        <form id="ccp-send-form">

            <input
                type="hidden"
                id="receiver_id"
                value=""
            >

            <textarea
                id="message"
                placeholder="Type a message..."
            ></textarea>

            <button type="submit">
                Send
            </button>

        </form>

    </div>

</div>

<script>

let activeConversation = null;

async function loadConversations()
{
    const response = await fetch(
        ccpData.rest_url +
        '/chat/conversations'
    );

    const data = await response.json();

    let html = '';

    data.conversations.forEach(conv => {

        const otherUser =
            conv.user_one == ccpData.user_id
                ? conv.user_two
                : conv.user_one;

        html += `
            <div
                class="ccp-conversation"
                onclick="openConversation(
                    ${conv.id},
                    ${otherUser}
                )"
            >
                User #${otherUser}
            </div>
        `;
    });

    document.getElementById(
        'ccp-conversations'
    ).innerHTML = html;
}

async function openConversation(
    conversationId,
    otherUser
)
{
    activeConversation =
        conversationId;

    document.getElementById(
        'receiver_id'
    ).value = otherUser;

    const response = await fetch(
        ccpData.rest_url +
        '/chat/messages/' +
        conversationId
    );

    const data = await response.json();

    let html = '';

    data.messages.forEach(msg => {

        html += `
            <div class="ccp-message">
                <strong>
                    User ${msg.sender_id}
                </strong>:
                ${msg.message}
            </div>
        `;
    });

    document.getElementById(
        'ccp-messages'
    ).innerHTML = html;
}

document
.getElementById('ccp-send-form')
.addEventListener(
    'submit',
    async function(e){

        e.preventDefault();

        const formData = new FormData();

        formData.append(
            'receiver_id',
            document.getElementById(
                'receiver_id'
            ).value
        );

        formData.append(
            'message',
            document.getElementById(
                'message'
            ).value
        );

        await fetch(
            ccpData.rest_url +
            '/chat/send',
            {
                method:'POST',
                body:formData
            }
        );

        document.getElementById(
            'message'
        ).value = '';

        if (activeConversation) {

            openConversation(
                activeConversation,
                document.getElementById(
                    'receiver_id'
                ).value
            );
        }
    }
);

loadConversations();

setInterval(() => {

    if (activeConversation) {

        openConversation(
            activeConversation,
            document.getElementById(
                'receiver_id'
            ).value
        );
    }

}, 5000);

</script>

<?php
echo ob_get_clean();