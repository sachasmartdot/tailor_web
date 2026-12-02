(function () {
    'use strict';

    var firebaseConfig = {
        apiKey: 'AIzaSyAUJzqgMWWyGCvtLz0tMOu1xJBh9rqOODY',
        authDomain: 'tailor-ddff7.firebaseapp.com',
        projectId: 'tailor-ddff7',
        storageBucket: 'tailor-ddff7.firebasestorage.app',
        messagingSenderId: '305145811277',
        appId: '1:305145811277:web:59d5f122f5ee492a00e704'
    };

    function setMessage(button, message) {
        var area = button.closest('.google-auth-area');
        var status = area && area.querySelector('.google-auth-message');
        if (status) status.textContent = message;
    }

    function registrationReturnUrl() {
        var params = new URLSearchParams(window.location.search);
        return params.get('redirect') || (window.location.pathname + window.location.search);
    }

    function addRegistrationChoices() {
        var submitButton = document.querySelector('#signinModal form button[name="signin"]');
        var form = submitButton && submitButton.closest('form');
        if (!form || form.querySelector('[data-role-flow="registration"]')) return;

        var area = document.createElement('div');
        area.className = 'google-auth-area google-auth-registration';
        area.innerHTML = '<div class="google-auth-divider"><span>Ou créez votre compte avec Google</span></div>' +
            '<button type="button" class="google-auth-button" data-google-auth data-role-flow="registration" data-role="client"><span class="google-mark" aria-hidden="true">G</span> Continuer comme client</button>' +
            '<button type="button" class="google-auth-button google-auth-tailor-choice" data-google-auth data-role-flow="registration" data-role="tailleur"><span class="google-mark" aria-hidden="true">G</span> Continuer comme tailleur</button>' +
            '<p class="google-auth-message" role="status" aria-live="polite"></p>';
        form.insertBefore(area, submitButton);
    }

    function startGoogleSignIn(button) {
        if (!window.firebase || !window.firebase.auth) {
            setMessage(button, 'Le service de connexion Google est temporairement indisponible.');
            return;
        }

        button.disabled = true;
        setMessage(button, 'Connexion en cours…');

        var auth = window.firebase.apps.length ? window.firebase.app().auth() : window.firebase.initializeApp(firebaseConfig).auth();
        var provider = new window.firebase.auth.GoogleAuthProvider();
        provider.setCustomParameters({ prompt: 'select_account' });

        auth.signInWithPopup(provider)
            .then(function (result) { return result.user.getIdToken(); })
            .then(function (idToken) {
                var csrf = document.querySelector('meta[name="csrf-token"]');
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = 'google_auth.php';
                form.hidden = true;
                [
                    ['id_token', idToken],
                    ['csrf', csrf ? csrf.content : ''],
                    ['role', button.dataset.role || 'client'],
                    ['role_flow', button.dataset.roleFlow || 'login'],
                    ['redirect', button.dataset.return || registrationReturnUrl()]
                ].forEach(function (pair) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = pair[0];
                    input.value = pair[1];
                    form.appendChild(input);
                });
                document.body.appendChild(form);
                form.submit();
            })
            .catch(function (error) {
                button.disabled = false;
                if (error && error.code === 'auth/popup-closed-by-user') {
                    setMessage(button, 'La fenêtre Google a été fermée. Vous pouvez réessayer.');
                    return;
                }
                setMessage(button, 'Connexion Google impossible. Réessayez ou utilisez votre adresse e-mail.');
            });
    }

    function initialize() {
        addRegistrationChoices();
        document.querySelectorAll('[data-google-auth]').forEach(function (button) {
            button.addEventListener('click', function () { startGoogleSignIn(button); });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
}());
