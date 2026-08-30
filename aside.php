<?php
/*
|--------------------------------------------------------------------------
| aside.php
|--------------------------------------------------------------------------
| Reusable responsive sidebar for FREETIMEPLAY.COM
|
| Required before including this file:
|   session_start();
|   require_once 'db.php';
|
| Expected variable:
|   $sidebar_stats
|
| New menu:
|   Uploads - shows videos/shorts uploaded by logged-in user
|   Online - navigation link for online feeds (Green)
|   Live News - navigation link for live news streams (Sky Blue)
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| DEFAULT SIDEBAR STATS
|--------------------------------------------------------------------------
*/

if (!isset($sidebar_stats) || !is_array($sidebar_stats)) {

    $sidebar_stats = [
        'posts'       => 0,
        'uploads'     => 0,
        'following'   => 0,
        'followers'   => 0,
        'fans'        => 0,
        'subscribers' => 0
    ];

}


/*
|--------------------------------------------------------------------------
| ENSURE ALL KEYS EXIST
|--------------------------------------------------------------------------
*/

$sidebar_stat_keys = [
    'posts',
    'uploads',
    'following',
    'followers',
    'fans',
    'subscribers'
];

foreach ($sidebar_stat_keys as $sidebar_stat_key) {

    if (!isset($sidebar_stats[$sidebar_stat_key])) {

        $sidebar_stats[$sidebar_stat_key] = 0;

    }

}

?>

<!-- ================================================================
     COMPLETE RESPONSIVE SIDEBAR
     ================================================================ -->

<aside
    id="lhs-sidebar"
    class="
        w-64
        flex-shrink-0
        bg-white
        border-r
        border-gray-200
        p-4
        sticky
        top-[57px]
        h-[calc(100vh-57px)]
        overflow-y-auto
        transition-all
        duration-300
        z-40
    "
>

    <nav class="space-y-2">


        <!-- ============================================================
             SEARCH USERS
             ============================================================ -->

        <div
            class="relative mb-4"
            id="sidebar-user-search-wrapper"
        >

            <!-- SEARCH BOX -->

            <div
                class="
                    w-full
                    bg-white
                    border
                    border-gray-200
                    rounded-xl
                    shadow-sm
                    transition
                    focus-within:border-sky-500
                    focus-within:ring-2
                    focus-within:ring-sky-100
                "
            >

                <div
                    class="
                        flex
                        items-center
                        w-full
                    "
                >

                    <!-- SEARCH ICON -->

                    <div
                        class="
                            pl-3
                            flex-shrink-0
                            text-gray-400
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-magnifying-glass
                                text-sm
                            "
                        ></i>

                    </div>


                    <!-- SEARCH INPUT -->

                    <input
                        type="text"
                        id="sidebar-user-search"
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        placeholder="Search users..."
                        class="
                            flex-1
                            min-w-0
                            w-full
                            px-3
                            py-3
                            text-sm
                            bg-transparent
                            outline-none
                            text-gray-800
                            placeholder-gray-400
                        "
                    >


                    <!-- CLEAR BUTTON -->

                    <button
                        type="button"
                        id="clear-user-search"
                        class="
                            hidden
                            flex-shrink-0
                            w-8
                            h-8
                            mr-1
                            rounded-full
                            items-center
                            justify-center
                            text-gray-400
                            hover:bg-gray-100
                            hover:text-gray-700
                            transition
                        "
                        aria-label="Clear user search"
                    >

                        <i
                            class="
                                fa-solid
                                fa-xmark
                                text-sm
                            "
                        ></i>

                    </button>

                </div>

            </div>


            <!-- ========================================================
                 SEARCH LOADING
                 ======================================================== -->

            <div
                id="sidebar-search-loading"
                class="
                    hidden
                    absolute
                    left-0
                    right-0
                    top-full
                    mt-2
                    z-[100]
                    bg-white
                    border
                    border-gray-200
                    rounded-xl
                    shadow-lg
                    p-4
                    text-center
                "
            >

                <div
                    class="
                        flex
                        items-center
                        justify-center
                        gap-2
                        text-sm
                        text-gray-500
                    "
                >

                    <i
                        class="
                            fa-solid
                            fa-spinner
                            fa-spin
                            text-sky-500
                        "
                    ></i>

                    <span>
                        Searching...
                    </span>

                </div>

            </div>


            <!-- ========================================================
                 SEARCH RESULTS
                 ======================================================== -->

            <div
                id="sidebar-search-results"
                class="
                    hidden
                    absolute
                    left-0
                    right-0
                    top-full
                    mt-2
                    z-[100]
                    bg-white
                    border
                    border-gray-200
                    rounded-xl
                    shadow-xl
                    overflow-hidden
                    max-h-[420px]
                    overflow-y-auto
                "
            ></div>


            <!-- ========================================================
                 NO RESULTS
                 ======================================================== -->

            <div
                id="sidebar-search-empty"
                class="
                    hidden
                    absolute
                    left-0
                    right-0
                    top-full
                    mt-2
                    z-[100]
                    bg-white
                    border
                    border-gray-200
                    rounded-xl
                    shadow-lg
                    p-5
                    text-center
                "
            >

                <div
                    class="
                        w-10
                        h-10
                        mx-auto
                        rounded-full
                        bg-gray-100
                        flex
                        items-center
                        justify-center
                    "
                >

                    <i
                        class="
                            fa-solid
                            fa-user-slash
                            text-gray-400
                        "
                    ></i>

                </div>


                <p
                    class="
                        mt-2
                        text-xs
                        font-medium
                        text-gray-600
                    "
                >
                    No users found
                </p>


                <p
                    class="
                        mt-1
                        text-[11px]
                        text-gray-400
                    "
                >
                    Try another username or name.
                </p>

            </div>

        </div>


        <!-- ============================================================
             CREATE POST
             ============================================================ -->

        <button
            type="button"
            id="open-create-post"
            class="
                w-full
                flex
                gap-3
                items-center
                p-3
                rounded-lg
                bg-sky-500
                hover:bg-sky-600
                active:bg-sky-700
                text-white
                font-semibold
                transition
                text-left
                shadow-sm
            "
        >

            <i
                class="
                    fa-solid
                    fa-plus
                    w-5
                    text-center
                "
            ></i>

            <span>
                CREATE POST
            </span>

        </button>


        <!-- ============================================================
             HOME
             ============================================================ -->

        <a
            href="index.php"
            class="
                flex
                gap-3
                items-center
                p-3
                rounded-lg
                bg-sky-50
                text-sky-600
                font-medium
                transition
                hover:bg-sky-100
            "
        >

            <i
                class="
                    fa-solid
                    fa-house
                    w-5
                    text-center
                "
            ></i>

            <span>
                Home
            </span>

        </a>


        <!-- ============================================================
             ONLINE (REPLACING LIVE - GREEN COLOR)
             ============================================================ -->

        <a
            href="online.php"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-emerald-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-signal
                        w-5
                        text-center
                        flex-shrink-0
                        text-emerald-600
                    "
                ></i>

                <span class="text-emerald-600 font-semibold">
                    Online
                </span>

            </div>

            <span
                class="
                    text-[10px]
                    font-bold
                    px-2
                    py-0.5
                    bg-emerald-100
                    text-emerald-600
                    rounded-full
                    animate-pulse
                "
            >
                ACTIVE
            </span>

        </a>


        <!-- ============================================================
             LIVE NEWS (IMMEDIATELY AFTER ONLINE - SKY BLUE COLOR)
             ============================================================ -->

        <a
            href="live_news.php"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-newspaper
                        w-5
                        text-center
                        flex-shrink-0
                        text-sky-500
                    "
                ></i>

                <span class="text-sky-500 font-semibold">
                    Live News
                </span>

            </div>

            <span
                class="
                    text-[10px]
                    font-bold
                    px-2
                    py-0.5
                    bg-sky-100
                    text-sky-600
                    rounded-full
                "
            >
                NEWS
            </span>

        </a>


        <!-- ============================================================
             POSTS
             ============================================================ -->

        <a
            href="posts.php?tab=posts"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-photo-film
                        w-5
                        text-center
                        flex-shrink-0
                    "
                ></i>

                <span>
                    Posts
                </span>

            </div>


            <!-- POSTS COUNT -->

            <span
                id="aside-posts-count"
                class="
                    text-xs
                    font-semibold
                    px-2
                    py-0.5
                    bg-gray-100
                    text-gray-600
                    rounded-full
                "
            >
                <?= (int)$sidebar_stats['posts'] ?>
            </span>

        </a>


        <!-- ============================================================
             UPLOADS
             ============================================================ -->

        <a
            href="uploads.php?tab=uploads"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-cloud-arrow-up
                        w-5
                        text-center
                        flex-shrink-0
                        text-sky-500
                    "
                ></i>

                <span>
                    Uploads
                </span>

            </div>


            <!-- UPLOADS COUNT -->

            <span
                id="aside-uploads-count"
                class="
                    text-xs
                    font-semibold
                    px-2
                    py-0.5
                    bg-sky-50
                    text-sky-600
                    rounded-full
                "
            >
                <?= (int)$sidebar_stats['uploads'] ?>
            </span>

        </a>


        <!-- ============================================================
             FOLLOWING
             ============================================================ -->

        <a
            href="following.php?tab=following"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-user-check
                        w-5
                        text-center
                        flex-shrink-0
                    "
                ></i>

                <span>
                    Following
                </span>

            </div>


            <span
                id="aside-following-count"
                class="
                    text-xs
                    font-semibold
                    px-2
                    py-0.5
                    bg-gray-100
                    text-gray-600
                    rounded-full
                "
            >
                <?= (int)$sidebar_stats['following'] ?>
            </span>

        </a>


        <!-- ============================================================
             FOLLOWERS
             ============================================================ -->

        <a
            href="followers.php?tab=followers"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-users
                        w-5
                        text-center
                        flex-shrink-0
                    "
                ></i>

                <span>
                    Followers
                </span>

            </div>


            <span
                id="aside-followers-count"
                class="
                    text-xs
                    font-semibold
                    px-2
                    py-0.5
                    bg-gray-100
                    text-gray-600
                    rounded-full
                "
            >
                <?= (int)$sidebar_stats['followers'] ?>
            </span>

        </a>


        <!-- ============================================================
             FANS
             ============================================================ -->

        <a
            href="fans.php?tab=fans"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-star
                        w-5
                        text-center
                        flex-shrink-0
                        text-red-500
                    "
                ></i>

                <span>
                    Fans
                </span>

            </div>


            <span
                id="aside-fans-count"
                class="
                    text-xs
                    font-semibold
                    px-2
                    py-0.5
                    bg-amber-50
                    text-amber-600
                    rounded-full
                "
            >
                <?= (int)$sidebar_stats['fans'] ?>
            </span>

        </a>


        <!-- ============================================================
             SUBSCRIBERS
             ============================================================ -->

        <a
            href="subscribers.php?tab=subscribers"
            class="
                flex
                items-center
                justify-between
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <div class="flex gap-3 items-center min-w-0">

                <i
                    class="
                        fa-solid
                        fa-bell
                        w-5
                        text-center
                        flex-shrink-0
                        text-green-500
                    "
                ></i>

                <span>
                    Subscribers
                </span>

            </div>


            <span
                id="aside-subscribers-count"
                class="
                    text-xs
                    font-semibold
                    px-2
                    py-0.5
                    bg-sky-50
                    text-sky-600
                    rounded-full
                "
            >
                <?= (int)$sidebar_stats['subscribers'] ?>
            </span>

        </a>


        <!-- ============================================================
             PROFILE
             ============================================================ -->

        <a
            href="profile.php"
            class="
                flex
                gap-3
                items-center
                p-3
                rounded-lg
                hover:bg-sky-50
                text-gray-700
                transition
            "
        >

            <i
                class="
                    fa-solid
                    fa-user
                    w-5
                    text-center
                    flex-shrink-0
                "
            ></i>

            <span>
                Profile
            </span>

        </a>

    </nav>

</aside>


<!-- ================================================================
     SIDEBAR USER AUTOCOMPLETE JAVASCRIPT
     ================================================================ -->

<script>

$(document).ready(function () {

    let searchTimer = null;
    let currentRequest = null;
    let currentSearch = '';

    const searchInput =
        $('#sidebar-user-search');

    const searchResults =
        $('#sidebar-search-results');

    const searchLoading =
        $('#sidebar-search-loading');

    const searchEmpty =
        $('#sidebar-search-empty');

    const clearButton =
        $('#clear-user-search');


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


    /*
    |--------------------------------------------------------------------------
    | ESCAPE ATTRIBUTE
    |--------------------------------------------------------------------------
    */

    function escapeAttribute(value) {

        return $('<div>')
            .text(value || '')
            .html();

    }


    /*
    |--------------------------------------------------------------------------
    | HIDE SEARCH STATES
    |--------------------------------------------------------------------------
    */

    function hideSearchStates() {

        searchResults
            .addClass('hidden')
            .empty();

        searchLoading
            .addClass('hidden');

        searchEmpty
            .addClass('hidden');

    }


    /*
    |--------------------------------------------------------------------------
    | PERFORM USER SEARCH
    |--------------------------------------------------------------------------
    */

    function performUserSearch(query) {

        query = $.trim(query);

        currentSearch = query;


        /*
        |----------------------------------------------------------------------
        | EMPTY QUERY
        |----------------------------------------------------------------------
        */

        if (query.length < 1) {

            if (currentRequest) {

                currentRequest.abort();

                currentRequest = null;

            }

            hideSearchStates();

            return;

        }


        /*
        |----------------------------------------------------------------------
        | CANCEL PREVIOUS REQUEST
        |----------------------------------------------------------------------
        */

        if (currentRequest) {

            currentRequest.abort();

            currentRequest = null;

        }


        searchResults
            .empty()
            .addClass('hidden');

        searchEmpty
            .addClass('hidden');

        searchLoading
            .removeClass('hidden');


        /*
        |----------------------------------------------------------------------
        | AJAX REQUEST
        |----------------------------------------------------------------------
        */

        currentRequest = $.ajax({

            url: 'index.php',

            type: 'GET',

            dataType: 'json',

            cache: false,

            data: {

                action: 'search_users',

                q: query

            }

        });


        /*
        |----------------------------------------------------------------------
        | SUCCESS
        |----------------------------------------------------------------------
        */

        currentRequest.done(function (response) {

            if (query !== currentSearch) {

                return;

            }


            searchLoading.addClass('hidden');


            /*
            |------------------------------------------------------------------
            | INVALID RESPONSE
            |------------------------------------------------------------------
            */

            if (
                !response ||
                response.success !== true
            ) {

                searchResults.html(`

                    <div class="p-4 text-center text-red-500">

                        <i
                            class="
                                fa-solid
                                fa-triangle-exclamation
                                text-lg
                            "
                        ></i>

                        <p class="text-xs mt-2">
                            Unable to search users.
                        </p>

                    </div>

                `);

                searchResults.removeClass('hidden');

                return;

            }


            /*
            |------------------------------------------------------------------
            | NO USERS
            |------------------------------------------------------------------
            */

            if (
                !response.users ||
                response.users.length === 0
            ) {

                searchEmpty.removeClass('hidden');

                return;

            }


            /*
            |------------------------------------------------------------------
            | BUILD RESULTS
            |------------------------------------------------------------------
            */

            let html = '';


            $.each(
                response.users,
                function (index, user) {

                    const userId =
                        parseInt(user.id, 10) || 0;


                    const username =
                        escapeHtml(user.username || '');


                    const fullName =
                        escapeHtml(
                            user.full_name ||
                            user.username ||
                            'User'
                        );


                    let avatar =
                        user.avatar_url || '';


                    if ($.trim(avatar) === '') {

                        avatar =
                            'assets/images/default-avatar.png';

                    }


                    avatar =
                        escapeAttribute(avatar);


                    /*
                    |----------------------------------------------------------
                    | SUBSCRIBED BADGE
                    |----------------------------------------------------------
                    */

                    let subscribedBadge = '';


                    if (
                        parseInt(
                            user.is_subscribed,
                            10
                        ) === 1
                    ) {

                        subscribedBadge = `

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    ml-1
                                    text-green-500
                                    text-[10px]
                                    flex-shrink-0
                                "
                                title="Subscribed"
                            ></i>

                        `;

                    }


                    /*
                    |----------------------------------------------------------
                    | USER RESULT
                    |----------------------------------------------------------
                    */

                    html += `

                        <a
                            href="profile.php?id=${userId}"
                            class="
                                block
                                w-full
                                p-3
                                border-b
                                border-gray-100
                                last:border-b-0
                                hover:bg-sky-50
                                active:bg-sky-100
                                transition
                            "
                        >

                            <div
                                class="
                                    flex
                                    items-center
                                    gap-3
                                "
                            >

                                <!-- AVATAR -->

                                <img
                                    src="${avatar}"
                                    alt="${fullName}"
                                    class="
                                        w-10
                                        h-10
                                        flex-shrink-0
                                        rounded-full
                                        object-cover
                                        bg-gray-100
                                        border
                                        border-gray-200
                                    "
                                    loading="lazy"
                                    onerror="
                                        this.onerror=null;
                                        this.src='assets/images/default-avatar.png';
                                    "
                                >


                                <!-- USER INFO -->

                                <div
                                    class="
                                        flex-1
                                        min-w-0
                                    "
                                >

                                    <div
                                        class="
                                            flex
                                            items-center
                                            min-w-0
                                        "
                                    >

                                        <span
                                            class="
                                                text-sm
                                                font-semibold
                                                text-gray-800
                                                truncate
                                            "
                                        >
                                            ${fullName}
                                        </span>

                                        ${subscribedBadge}

                                    </div>


                                    <div
                                        class="
                                            text-xs
                                            text-gray-500
                                            truncate
                                            mt-0.5
                                        "
                                    >
                                        @${username}
                                    </div>

                                </div>


                                <!-- ARROW -->

                                <div
                                    class="
                                        flex-shrink-0
                                        w-7
                                        h-7
                                        rounded-full
                                        bg-gray-50
                                        flex
                                        items-center
                                        justify-center
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-chevron-right
                                            text-[10px]
                                            text-gray-400
                                        "
                                    ></i>

                                </div>

                            </div>

                        </a>

                    `;

                }
            );


            /*
            |------------------------------------------------------------------
            | DISPLAY RESULTS
            |------------------------------------------------------------------
            */

            searchResults.html(html);

            searchResults.removeClass('hidden');

        });


        /*
        |----------------------------------------------------------------------
        | AJAX ERROR
        |----------------------------------------------------------------------
        */

        currentRequest.fail(
            function (xhr, statusText) {

                if (statusText === 'abort') {

                    return;

                }


                searchLoading.addClass('hidden');


                searchResults.html(`

                    <div
                        class="
                            p-4
                            text-center
                            text-red-500
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-triangle-exclamation
                                text-lg
                            "
                        ></i>

                        <p
                            class="
                                text-xs
                                mt-2
                            "
                        >
                            Unable to search users.
                        </p>

                    </div>

                `);


                searchResults.removeClass('hidden');

            }
        );


        /*
        |----------------------------------------------------------------------
        | COMPLETE
        |----------------------------------------------------------------------
        */

        currentRequest.always(function () {

            currentRequest = null;

        });

    }


    /*
    |--------------------------------------------------------------------------
    | INPUT EVENT
    |--------------------------------------------------------------------------
    */

    searchInput.on(
        'input',
        function () {

            const value =
                $(this).val();


            /*
            |------------------------------------------------------------------
            | SHOW / HIDE CLEAR BUTTON
            |------------------------------------------------------------------
            */

            if ($.trim(value).length > 0) {

                clearButton
                    .removeClass('hidden')
                    .addClass('flex');

            } else {

                clearButton
                    .addClass('hidden')
                    .removeClass('flex');

            }


            /*
            |------------------------------------------------------------------
            | DEBOUNCE SEARCH
            |------------------------------------------------------------------
            */

            clearTimeout(searchTimer);


            searchTimer = setTimeout(
                function () {

                    performUserSearch(value);

                },
                300
            );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CLEAR SEARCH
    |--------------------------------------------------------------------------
    */

    clearButton.on(
        'click',
        function () {

            searchInput.val('');

            currentSearch = '';


            clearTimeout(searchTimer);


            if (currentRequest) {

                currentRequest.abort();

                currentRequest = null;

            }


            clearButton
                .addClass('hidden')
                .removeClass('flex');


            hideSearchStates();


            searchInput.trigger('focus');

        }
    );


    /*
    |--------------------------------------------------------------------------
    | ESCAPE KEY
    |--------------------------------------------------------------------------
    */

    searchInput.on(
        'keydown',
        function (event) {

            if (event.key === 'Escape') {

                clearButton.trigger('click');

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CLOSE RESULTS WHEN CLICKING OUTSIDE
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'click',
        function (event) {

            if (
                !$(event.target).closest(
                    '#sidebar-user-search-wrapper'
                ).length
            ) {

                searchResults.addClass('hidden');

                searchEmpty.addClass('hidden');

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | REOPEN RESULTS ON FOCUS
    |--------------------------------------------------------------------------
    */

    searchInput.on(
        'focus',
        function () {

            if (
                $.trim($(this).val()).length >= 1 &&
                searchResults.children().length > 0
            ) {

                searchResults.removeClass('hidden');

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | KEYBOARD NAVIGATION
    |--------------------------------------------------------------------------
    */

    searchInput.on(
        'keydown',
        function (event) {

            if (
                event.key !== 'ArrowDown' &&
                event.key !== 'ArrowUp' &&
                event.key !== 'Enter'
            ) {

                return;

            }


            const items =
                searchResults.find('a');


            if (!items.length) {

                return;

            }


            let activeIndex =
                items.index(
                    items.filter('.search-active')
                );


            if (event.key === 'ArrowDown') {

                event.preventDefault();

                activeIndex++;

                if (activeIndex >= items.length) {

                    activeIndex = 0;

                }

            }


            if (event.key === 'ArrowUp') {

                event.preventDefault();

                activeIndex--;

                if (activeIndex < 0) {

                    activeIndex = items.length - 1;

                }

            }


            if (event.key === 'Enter') {

                event.preventDefault();

                if (activeIndex >= 0) {

                    window.location.href =
                        items.eq(activeIndex).attr('href');

                }

                return;

            }


            items.removeClass(
                'search-active bg-sky-50'
            );


            items
                .eq(activeIndex)
                .addClass(
                    'search-active bg-sky-50'
                );

        }
    );

});

</script>