/**
 * PWA Killer - Desactiva por completo cualquier rastro de PWA
 * Este script desregistra Service Workers y limpia la caché para evitar la pantalla de presentación.
 */

(function() {
    console.log('PWA Killer: Iniciando limpieza profunda...');

    // 1. Desregistrar todos los Service Workers
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(function(registrations) {
            for (let registration of registrations) {
                registration.unregister().then(function(boolean) {
                    if (boolean) console.log('PWA Killer: Service Worker desregistrado correctamente.');
                });
            }
        }).catch(err => console.error('PWA Killer: Error desregistrando SW:', err));
    }

    // 2. Limpiar todos los Cachés
    if ('caches' in window) {
        caches.keys().then(function(names) {
            for (let name of names) {
                caches.delete(name).then(() => {
                    console.log('PWA Killer: Caché eliminada:', name);
                });
            }
        }).catch(err => console.error('PWA Killer: Error limpiando cachés:', err));
    }

    // 3. Detectar si estamos en modo aplicación (standalone) y forzar salida si es necesario
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
    if (isStandalone) {
        console.warn('PWA Killer: Detectado modo standalone. Intentando forzar comportamiento de navegador...');
        // Opcional: Podrías redirigir aquí si quieres forzar salir de la "App"
        // window.location.href = window.location.href; 
    }

    // 4. Eliminar datos persistentes que podrían guardar estados de la PWA
    try {
        // Solo limpiar si es necesario, para no cerrar sesión al usuario involuntariamente
        // sessionStorage.clear(); 
    } catch (e) {}

})();
