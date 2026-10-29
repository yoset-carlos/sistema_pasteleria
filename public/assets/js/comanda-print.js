(function () {
    'use strict';

    window.imprimirComandaEnPagina = function (url) {
        const zona = document.getElementById('zonaImpresionComanda');
        if (!zona) {
            alert('No se encontró la zona de impresión de comandas.');
            return Promise.reject(new Error('Zona de impresión no disponible'));
        }

        const separador = url.includes('?') ? '&' : '?';
        const urlComanda = url + separador + 'embed=1';

        return fetch(urlComanda, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error('No se pudo preparar la comanda.');
                }
                return response.text();
            })
            .then(html => {
                const documento = new DOMParser().parseFromString(html, 'text/html');
                const comanda = documento.querySelector('.comanda-ticket');
                if (!comanda) {
                    throw new Error('La respuesta no contiene una comanda válida.');
                }

                const address = new URL(url, window.location.href);
                const pedidoMatch = address.pathname.match(/\/ticket\/comanda\/(\d+)$/);
                const markReady = pedidoMatch ? (() => {
                    if (typeof POS_CSRF_TOKEN !== 'string') {
                        throw new Error('La sesión del formulario expiró.');
                    }
                    address.pathname = address.pathname.replace(/\/comanda\/\d+$/, '/marcar_comanda/' + pedidoMatch[1]);
                    address.search = '';
                    return fetch(address.href, {
                        method: 'POST',
                        body: new URLSearchParams({csrf_token: POS_CSRF_TOKEN})
                    }).then(response => {
                        if (!response.ok) throw new Error('No se pudo registrar el envío de la comanda.');
                    });
                })() : Promise.resolve();

                return markReady.then(() => {

                // En Reportes la zona nace dentro del layout; el CSS de impresión
                // oculta ese layout completo. Debe ser hija directa de body.
                if (zona.parentElement !== document.body) {
                    document.body.appendChild(zona);
                }
                zona.replaceChildren(document.importNode(comanda, true));
                document.body.classList.add('imprimiendo-comanda');

                const limpiar = () => {
                    document.body.classList.remove('imprimiendo-comanda');
                    zona.replaceChildren();
                    window.removeEventListener('afterprint', limpiar);
                };

                window.addEventListener('afterprint', limpiar);
                window.setTimeout(() => window.print(), 50);
                });
            })
            .catch(error => {
                console.error('Error al imprimir la comanda:', error);
                alert(error.message || 'No se pudo imprimir la comanda.');
                throw error;
            });
    };
})();
