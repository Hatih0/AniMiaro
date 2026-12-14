(function () {
    'use strict';

    var banner = document.createElement('div');
    banner.setAttribute('role', 'alert');
    banner.style.cssText = 'display:none;position:fixed;left:16px;right:16px;bottom:16px;z-index:9999;padding:14px;border-radius:8px;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;box-shadow:0 4px 16px rgba(0,0,0,.15);';
    banner.innerHTML = 'Vous êtes hors ligne. Vos saisies sont conservées. <button type="button" id="retry-offline" style="margin-left:10px;">Réessayer</button>';
    document.body.appendChild(banner);

    function updateConnection() {
        var offline = !navigator.onLine;
        banner.style.display = offline ? 'block' : 'none';
        document.querySelectorAll('[data-retry-url]').forEach(function (element) {
            element.style.display = offline ? 'inline-block' : 'none';
        });
    }

    window.addEventListener('online', updateConnection);
    window.addEventListener('offline', updateConnection);
    updateConnection();

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.elements.namedItem('idempotency_key')) {
                var key = document.createElement('input');
                key.type = 'hidden';
                key.name = 'idempotency_key';
                key.value = (window.crypto && crypto.randomUUID)
                    ? crypto.randomUUID()
                    : Date.now() + '-' + Math.random().toString(16).slice(2);
                form.appendChild(key);
            }
            if (navigator.onLine) {
                return;
            }
            event.preventDefault();
            try {
                var data = {};
                Array.from(new FormData(form).entries()).forEach(function (entry) {
                    data[entry[0]] = entry[1];
                });
                sessionStorage.setItem('aniMiaro_pending_form', JSON.stringify({
                    action: form.action,
                    method: (form.method || 'post').toLowerCase(),
                    fields: data
                }));
                banner.style.display = 'block';
            } catch (error) {
                banner.textContent = 'Vous êtes hors ligne. Aucune donnée ne peut être envoyée jusqu’au retour du réseau.';
            }
        });
    });

    document.getElementById('retry-offline').addEventListener('click', function () {
        if (!navigator.onLine) {
            banner.textContent = 'Toujours hors ligne. Vérifiez votre connexion puis réessayez.';
            return;
        }
        var saved = sessionStorage.getItem('aniMiaro_pending_form');
        if (!saved) {
            location.reload();
            return;
        }
        var pending = JSON.parse(saved);
        var form = document.createElement('form');
        form.method = pending.method === 'get' ? 'get' : 'post';
        form.action = pending.action;
        Object.keys(pending.fields).forEach(function (name) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = pending.fields[name];
            form.appendChild(input);
        });
        sessionStorage.removeItem('aniMiaro_pending_form');
        document.body.appendChild(form);
        form.submit();
    });
})();
