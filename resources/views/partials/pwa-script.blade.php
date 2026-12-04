<script>
  (function () {
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js').catch(function () {});
      });
    }

    let deferredPrompt = null;
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

    function refreshInstallButtons() {
      document.querySelectorAll('[data-pwa-install-btn]').forEach(function (btn) {
        if (isStandalone) {
          btn.style.display = 'none';
        }
      });
    }

    window.addEventListener('beforeinstallprompt', function (event) {
      event.preventDefault();
      deferredPrompt = event;
      refreshInstallButtons();
    });

    window.addEventListener('appinstalled', function () {
      deferredPrompt = null;
      document.querySelectorAll('[data-pwa-install-btn]').forEach(function (btn) {
        btn.style.display = 'none';
      });
    });

    window.installStockProPwa = async function () {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        try {
          await deferredPrompt.userChoice;
        } catch (e) {}
        deferredPrompt = null;
        return;
      }

      const ua = navigator.userAgent || '';
      const isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
      if (isIos) {
        alert("Pour installer STOCKPRO CLOUD sur iPhone/iPad :\n1. Appuyez sur le bouton Partager (carré avec flèche vers le haut) dans Safari.\n2. Choisissez « Sur l'écran d'accueil ».");
      } else {
        alert("Pour installer STOCKPRO CLOUD sur votre appareil :\n• Chrome / Edge (PC ou Android) : cliquez sur l'icône d'installation dans la barre d'adresse ou sur le menu ⋮ → « Installer l'application ».");
      }
    };

    document.addEventListener('DOMContentLoaded', refreshInstallButtons);
  })();
</script>
