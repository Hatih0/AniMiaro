document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-client-autocomplete]').forEach(function (widget) {
        var input = widget.querySelector('[data-client-input]');
        var selectedKey = widget.querySelector('[data-client-key]');
        var results = widget.querySelector('[data-client-results]');
        var status = widget.querySelector('[data-client-status]');
        var createButton = widget.querySelector('[data-create-client]');
        var searchUrl = widget.dataset.searchUrl;
        var createUrl = widget.dataset.createUrl;
        var searchNumber = 0;
        var timer;

        function clearResults() {
            results.replaceChildren();
            results.hidden = true;
        }

        function selectClient(client) {
            selectedKey.value = client.client_type + ':' + client.id;
            input.value = client.full_name;
            status.textContent = client.client_type === 'partial'
                ? 'Client non connecté sélectionné.'
                : 'Compte client sélectionné.';
            clearResults();
            if (createButton) {
                createButton.hidden = true;
            }
        }

        function showResult(client) {
            var button = document.createElement('button');
            var kind = client.client_type === 'partial' ? 'Client non connecté' : 'Compte client';
            button.type = 'button';
            button.className = 'client-autocomplete-option';
            button.setAttribute('role', 'option');
            button.textContent = client.full_name + ' — ' + kind;
            button.addEventListener('click', function () {
                selectClient(client);
            });
            results.appendChild(button);
        }

        input.addEventListener('input', function () {
            selectedKey.value = '';
            if (createButton) {
                createButton.hidden = true;
            }
            clearTimeout(timer);
            var query = input.value.trim();
            var currentSearch = ++searchNumber;

            if (query.length < 2) {
                clearResults();
                status.textContent = 'Saisissez au moins deux caractères.';
                return;
            }

            status.textContent = 'Recherche en cours…';
            timer = setTimeout(function () {
                fetch(searchUrl + '?q=' + encodeURIComponent(query), {
                    headers: { Accept: 'application/json' }
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('La recherche des clients a échoué.');
                        }
                        return response.json();
                    })
                    .then(function (clients) {
                        if (currentSearch !== searchNumber) {
                            return;
                        }
                        clearResults();
                        clients.forEach(showResult);
                        if (clients.length > 0) {
                            results.hidden = false;
                            status.textContent = 'Sélectionnez un client dans les suggestions.';
                        } else {
                            status.textContent = createUrl
                                ? 'Aucun résultat. Vous pouvez créer un client non connecté.'
                                : 'Aucun client trouvé.';
                            if (createButton) {
                                createButton.hidden = false;
                            }
                        }
                    })
                    .catch(function (error) {
                        if (currentSearch === searchNumber) {
                            clearResults();
                            status.textContent = error.message;
                        }
                    });
            }, 200);
        });

        if (createButton && createUrl) {
            createButton.addEventListener('click', function () {
                var fullName = input.value.trim();
                var csrfField = widget.closest('form').querySelector('[name="csrf_token"]');
                var payload = new FormData();
                payload.append('full_name', fullName);
                payload.append('csrf_token', csrfField ? csrfField.value : '');
                createButton.disabled = true;
                status.textContent = 'Ajout du client…';

                fetch(createUrl, {
                    method: 'POST',
                    body: payload,
                    headers: { Accept: 'application/json' }
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            if (!response.ok) {
                                throw new Error(data.error || 'Le client n’a pas pu être ajouté.');
                            }
                            return data;
                        });
                    })
                    .then(selectClient)
                    .catch(function (error) {
                        status.textContent = error.message;
                    })
                    .finally(function () {
                        createButton.disabled = false;
                    });
            });
        }

        if (selectedKey.value !== '') {
            status.textContent = 'Client sélectionné.';
        }
    });
});
