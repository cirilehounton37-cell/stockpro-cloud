import { BrowserMultiFormatReader, BrowserCodeReader } from '@zxing/browser';
import { BarcodeFormat, DecodeHintType } from '@zxing/library';

const SUPPORTED_FORMATS = [
    BarcodeFormat.EAN_13,
    BarcodeFormat.EAN_8,
    BarcodeFormat.UPC_A,
    BarcodeFormat.UPC_E,
    BarcodeFormat.CODE_128,
    BarcodeFormat.CODE_39,
    BarcodeFormat.QR_CODE,
];

export function playScanBeep(success = true) {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = success ? 'sine' : 'sawtooth';
        osc.frequency.setValueAtTime(success ? 1150 : 320, ctx.currentTime);
        gain.gain.setValueAtTime(0.08, ctx.currentTime);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + (success ? 0.09 : 0.22));
    } catch {
        // Ignore audio errors if blocked by browser policy
    }
}

export function detectBarcodeFormat(code) {
    const clean = String(code || '').trim();
    if (/^\d{13}$/.test(clean)) return 'EAN13';
    if (/^\d{8}$/.test(clean)) return 'EAN8';
    if (/^\d{12}$/.test(clean)) return 'UPCA';
    if (/^[01]\d{7}$|^\d{6}$/.test(clean)) return 'UPCE';
    if (/^[0-9A-Z\-\.\ \$\/\+\%]+$/.test(clean) && clean.length <= 32) return 'CODE39';
    return 'CODE128';
}

export function createWebcamScanner() {
    const hints = new Map();
    hints.set(DecodeHintType.POSSIBLE_FORMATS, SUPPORTED_FORMATS);

    const reader = new BrowserMultiFormatReader(hints, {
        delayBetweenScanAttempts: 120,
        delayBetweenScanSuccess: 900,
    });

    let controls = null;
    let lastCode = '';
    let lastTime = 0;

    return {
        async listCameras() {
            if (!window.isSecureContext) {
                throw new Error('La webcam nécessite une connexion sécurisée HTTPS (ou localhost).');
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error("Votre navigateur ne prend pas en charge l'accès caméra.");
            }
            const devices = await BrowserCodeReader.listVideoInputDevices();
            return devices
                .filter((d) => d.deviceId !== '')
                .map((d, idx) => ({
                    deviceId: d.deviceId,
                    label: d.label || `Caméra ${idx + 1}`,
                }));
        },

        async start(videoElement, deviceId, onCode) {
            this.stop();

            if (!window.isSecureContext) {
                throw new Error('La webcam nécessite une connexion sécurisée HTTPS (ou localhost).');
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error("Votre navigateur ne prend pas en charge l'accès caméra.");
            }

            const chosenId = deviceId || undefined;
            controls = await reader.decodeFromVideoDevice(chosenId, videoElement, (result) => {
                if (!result) return;
                const code = String(result.getText() || '').trim();
                if (!code) return;

                const now = Date.now();
                if (code === lastCode && now - lastTime < 1400) {
                    return;
                }
                lastCode = code;
                lastTime = now;
                onCode(code);
            });

            return controls;
        },

        async startSmart(videoElement, preferredDeviceId, onCode, onCameras) {
            let cams = [];
            try {
                cams = await this.listCameras();
            } catch {
                cams = [];
            }

            let chosen = preferredDeviceId || '';
            if (!chosen && cams.length > 0) {
                const back = cams.find((c) => /back|rear|environment/i.test(c.label));
                chosen = (back || cams[0]).deviceId;
            }

            const ctrl = await this.start(videoElement, chosen || undefined, onCode);

            try {
                const refreshed = await this.listCameras();
                if (refreshed.length > 0) {
                    cams = refreshed;
                    if (!chosen) {
                        const back = cams.find((c) => /back|rear|environment/i.test(c.label));
                        chosen = (back || cams[0]).deviceId;
                    }
                }
            } catch {
                // ignore refresh failure
            }

            if (typeof onCameras === 'function') {
                onCameras(cams, chosen);
            }

            return ctrl;
        },

        stop() {
            if (controls && typeof controls.stop === 'function') {
                try {
                    controls.stop();
                } catch {
                    // ignore cleanup failure
                }
            }
            controls = null;
        },

        friendlyError(err) {
            const name = err?.name || '';
            const msg = String(err?.message || '');
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                return "Autorisation caméra refusée. Cliquez sur l'icône cadenas/caméra à gauche de l'adresse web pour autoriser la caméra, puis cliquez sur Redémarrer.";
            }
            if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                return 'Aucune caméra détectée sur cet appareil. Vous pouvez utiliser un scanner USB/Bluetooth ou la saisie manuelle.';
            }
            if (name === 'NotReadableError' || name === 'TrackStartError') {
                return 'La caméra est déjà utilisée par une autre application.';
            }
            return msg || "Impossible d'accéder à la caméra.";
        },
    };
}

export function attachHidScanner({ isEnabled, onScan }) {
    let buffer = '';
    let lastKeyTime = 0;
    let fastKeystrokes = 0;

    const handler = (e) => {
        if (!isEnabled()) return;
        if (e.ctrlKey || e.altKey || e.metaKey) return;

        const target = e.target;
        const tag = target?.tagName ? target.tagName.toUpperCase() : '';
        const isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target?.isContentEditable;
        const now = Date.now();
        const elapsed = now - lastKeyTime;

        if (elapsed > 120) {
            buffer = '';
            fastKeystrokes = 0;
        }
        lastKeyTime = now;

        if (e.key === 'Enter') {
            const code = buffer.trim();
            const shouldConsume = code.length >= 4 && (!isEditable || fastKeystrokes >= 3);
            buffer = '';
            fastKeystrokes = 0;

            if (shouldConsume) {
                e.preventDefault();
                e.stopPropagation();
                onScan(code);
            }
            return;
        }

        if (e.key && e.key.length === 1) {
            if (buffer.length > 0 && elapsed <= 60) {
                fastKeystrokes++;
            }
            buffer += e.key;

            // Bloquer les raccourcis navigateur quand focus hors champ de saisie
            if (!isEditable) {
                e.preventDefault();
            }
        }
    };

    document.addEventListener('keydown', handler, true);

    return () => document.removeEventListener('keydown', handler, true);
}

window.StockProScanner = {
    createWebcamScanner,
    attachHidScanner,
    playScanBeep,
    detectBarcodeFormat,
};
