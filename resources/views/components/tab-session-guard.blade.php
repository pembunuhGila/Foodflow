@props(['redirectTo' => 'login'])
@php
    $tabToken = auth()->check() ? session('auth_tab_token') : null;
    $isFreshTab = $tabToken ? (bool) session()->pull('auth_tab_fresh', false) : false;
@endphp
@if ($tabToken)
<script>
(function () {
    const token = @js($tabToken);
    const isFresh = @js($isFreshTab);
    const storageKey = 'foodflow_tab_token';
    const channelName = 'foodflow_tab_guard';

    if (isFresh) {
        try { sessionStorage.setItem(storageKey, token); } catch (e) {}
    }

    let channel = null;
    if ('BroadcastChannel' in window) {
        channel = new BroadcastChannel(channelName);
        channel.onmessage = function (ev) {
            if (ev.data && ev.data.type === 'PING' && ev.data.token === token) {
                try {
                    if (sessionStorage.getItem(storageKey) === token) {
                        channel.postMessage({ type: 'PONG', token: token });
                    }
                } catch (e) {}
            }
        };
    }

    let stored = null;
    try { stored = sessionStorage.getItem(storageKey); } catch (e) {}

    if (stored === token) {
        return;
    }

    document.documentElement.style.visibility = 'hidden';

    const forceLogout = function () {
        if (channel) {
            try { channel.close(); } catch (e) {}
        }

        const submitExpiredForm = function () {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @js(route('session.tab-expired'));

            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = @js(csrf_token());
            form.appendChild(csrf);

            const redir = document.createElement('input');
            redir.type = 'hidden';
            redir.name = 'redirect';
            redir.value = @js($redirectTo);
            form.appendChild(redir);

            document.body.appendChild(form);
            form.submit();
        };

        if (document.body) {
            submitExpiredForm();
        } else {
            document.addEventListener('DOMContentLoaded', submitExpiredForm, { once: true });
        }
    };

    if (!channel) {
        forceLogout();
        return;
    }

    let confirmed = false;
    const defaultHandler = channel.onmessage;

    channel.onmessage = function (ev) {
        if (ev.data && ev.data.type === 'PONG' && ev.data.token === token) {
            confirmed = true;
            try { sessionStorage.setItem(storageKey, token); } catch (e) {}
            document.documentElement.style.visibility = '';
            channel.onmessage = defaultHandler;
        }
    };

    channel.postMessage({ type: 'PING', token: token });

    setTimeout(function () {
        if (!confirmed) {
            forceLogout();
        }
    }, 120);
})();
</script>
@endif
