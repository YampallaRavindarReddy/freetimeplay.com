<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Search Users</title>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

</head>

<body class="bg-white min-h-screen">

<div class="max-w-3xl mx-auto px-4 py-8">

    <!-- HEADER -->

    <div class="mb-6">

        <h1 class="text-2xl font-bold text-gray-900">
            Search Users
        </h1>

        <p class="text-gray-500 mt-1">
            Find people by username or full name.
        </p>

    </div>


    <!-- SEARCH BOX -->

    <div class="relative">

        <div
            class="
                flex
                items-center
                border
                border-gray-300
                rounded-xl
                bg-white
                shadow-sm
                focus-within:ring-2
                focus-within:ring-sky-500
                focus-within:border-sky-500
            "
        >

            <i
                class="fa-solid fa-magnifying-glass text-gray-400 ml-4"
            ></i>

            <input
                type="text"
                id="userSearch"
                autocomplete="off"
                placeholder="Search username or name..."
                class="
                    w-full
                    px-4
                    py-4
                    outline-none
                    rounded-xl
                    text-gray-800
                "
            >

            <button
                type="button"
                id="clearSearch"
                class="hidden mr-4 text-gray-400 hover:text-gray-700"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>

    </div>


    <!-- LOADING -->

    <div
        id="searchLoading"
        class="hidden text-center py-8 text-gray-500"
    >

        <i class="fa-solid fa-spinner fa-spin text-sky-500 text-xl"></i>

        <p class="mt-2">
            Searching...
        </p>

    </div>


    <!-- RESULTS -->

    <div
        id="searchResults"
        class="mt-5 space-y-3"
    ></div>


    <!-- EMPTY -->

    <div
        id="emptyMessage"
        class="hidden text-center py-12"
    >

        <div
            class="
                w-16
                h-16
                mx-auto
                rounded-full
                bg-gray-100
                flex
                items-center
                justify-center
            "
        >

            <i
                class="fa-solid fa-user-slash text-gray-400 text-xl"
            ></i>

        </div>

        <h3 class="mt-4 font-semibold text-gray-700">
            No users found
        </h3>

        <p class="text-gray-500 text-sm mt-1">
            Try another username or name.
        </p>

    </div>


    <!-- INITIAL MESSAGE -->

    <div
        id="initialMessage"
        class="text-center py-12"
    >

        <div
            class="
                w-16
                h-16
                mx-auto
                rounded-full
                bg-sky-50
                flex
                items-center
                justify-center
            "
        >

            <i
                class="fa-solid fa-users text-sky-500 text-xl"
            ></i>

        </div>

        <h3 class="mt-4 font-semibold text-gray-700">
            Search for users
        </h3>

        <p class="text-gray-500 text-sm mt-1">
            Enter a username or full name above.
        </p>

    </div>

</div>


<script>

let searchTimer = null;


/*
|--------------------------------------------------------------------------
| SEARCH USERS
|--------------------------------------------------------------------------
*/

function searchUsers(query) {

    query = $.trim(query);

    if (query.length < 2) {

        $('#searchResults').html('');

        $('#searchLoading').addClass('hidden');

        $('#emptyMessage').addClass('hidden');

        $('#initialMessage').removeClass('hidden');

        return;
    }


    $('#initialMessage').addClass('hidden');

    $('#emptyMessage').addClass('hidden');

    $('#searchLoading').removeClass('hidden');


    $.ajax({

        url: 'ajax_search_users.php',

        type: 'GET',

        dataType: 'json',

        data: {
            q: query
        },

        success: function(response) {

            $('#searchLoading').addClass('hidden');

            $('#searchResults').html('');


            if (
                !response.success ||
                !response.users ||
                response.users.length === 0
            ) {

                $('#emptyMessage').removeClass('hidden');

                return;
            }


            $.each(response.users, function(index, user) {

                let avatar = escapeHtml(user.avatar_url);

                let username = escapeHtml(user.username);

                let fullName = escapeHtml(user.full_name);

                let subscribedBadge = '';


                if (parseInt(user.is_subscribed) === 1) {

                    subscribedBadge = `
                        <span
                            class="
                                inline-flex
                                items-center
                                ml-2
                                px-2
                                py-0.5
                                rounded-full
                                bg-green-100
                                text-green-700
                                text-xs
                                font-semibold
                            "
                        >
                            <i class="fa-solid fa-check mr-1"></i>
                            Subscribed
                        </span>
                    `;
                }


                let html = `

                    <a
                        href="user_profile.php?id=${parseInt(user.id)}"
                        class="
                            block
                            bg-white
                            border
                            border-gray-200
                            rounded-xl
                            p-4
                            hover:border-sky-300
                            hover:shadow-md
                            transition
                        "
                    >

                        <div class="flex items-center">

                            <img
                                src="${avatar}"
                                alt="${fullName}"
                                class="
                                    w-14
                                    h-14
                                    rounded-full
                                    object-cover
                                    bg-gray-100
                                    border
                                    border-gray-200
                                "
                                onerror="
                                    this.onerror=null;
                                    this.src='assets/images/default-avatar.png';
                                "
                            >

                            <div class="ml-4 flex-1 min-w-0">

                                <div
                                    class="
                                        flex
                                        items-center
                                        flex-wrap
                                    "
                                >

                                    <h3
                                        class="
                                            font-semibold
                                            text-gray-900
                                            truncate
                                        "
                                    >
                                        ${fullName}
                                    </h3>

                                    ${subscribedBadge}

                                </div>

                                <p
                                    class="
                                        text-sm
                                        text-gray-500
                                        mt-1
                                    "
                                >
                                    @${username}
                                </p>

                            </div>

                            <div>

                                <i
                                    class="
                                        fa-solid
                                        fa-chevron-right
                                        text-gray-400
                                    "
                                ></i>

                            </div>

                        </div>

                    </a>

                `;

                $('#searchResults').append(html);

            });

        },

        error: function() {

            $('#searchLoading').addClass('hidden');

            $('#searchResults').html(`

                <div
                    class="
                        text-center
                        py-10
                        text-red-500
                    "
                >

                    <i
                        class="
                            fa-solid
                            fa-triangle-exclamation
                            text-xl
                        "
                    ></i>

                    <p class="mt-2">
                        Unable to search users.
                    </p>

                </div>

            `);

        }

    });

}


/*
|--------------------------------------------------------------------------
| INPUT
|--------------------------------------------------------------------------
*/

$('#userSearch').on('input', function() {

    let query = $(this).val();

    if ($.trim(query).length > 0) {

        $('#clearSearch').removeClass('hidden');

    } else {

        $('#clearSearch').addClass('hidden');

    }


    clearTimeout(searchTimer);


    searchTimer = setTimeout(function() {

        searchUsers(query);

    }, 300);

});


/*
|--------------------------------------------------------------------------
| CLEAR
|--------------------------------------------------------------------------
*/

$('#clearSearch').on('click', function() {

    $('#userSearch').val('').focus();

    $('#clearSearch').addClass('hidden');

    $('#searchResults').html('');

    $('#emptyMessage').addClass('hidden');

    $('#searchLoading').addClass('hidden');

    $('#initialMessage').removeClass('hidden');

});


/*
|--------------------------------------------------------------------------
| ESCAPE HTML
|--------------------------------------------------------------------------
*/

function escapeHtml(value) {

    return $('<div>')
        .text(value || '')
        .html();

}

</script>

</body>
</html>