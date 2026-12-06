(() => {
    const start = document.getElementById('circulation-start');
    const stop = document.getElementById('circulation-stop');
    const reader = document.getElementById('circulation-reader');
    const status = document.getElementById('circulation-camera-status');
    const input = document.getElementById('circulation-code');
    const form = document.getElementById('circulation-lookup');
    const scansStudent = form.dataset.scanTarget === 'student';
    let scanner;
    let starting;
    let running = false;
    let submitting = false;

    async function stopCamera() {
        if (!running) return;
        await scanner.stop();
        running = false;
        reader.hidden = true;
        stop.disabled = true;
        start.disabled = false;
    }

    start.addEventListener('click', async () => {
        if (!window.Html5Qrcode) {
            status.textContent = 'Camera scanning is unavailable. Enter the QR code manually.';
            return;
        }

        start.disabled = true;
        reader.hidden = false;
        status.textContent = 'Starting camera…';
        try {
            scanner ??= new Html5Qrcode(reader.id);
            starting = scanner.start({ facingMode: 'environment' }, {
                fps: 10,
                qrbox: (width, height) => {
                    const side = Math.floor(Math.min(width, height, 250) * .8);
                    return { width: side, height: side };
                },
            }, async (text) => {
                if (submitting) return;
                if (!text.trim() || text.length > 255) {
                    status.textContent = 'This is not a valid QR code.';
                    return;
                }
                submitting = true;
                input.value = text;
                status.textContent = scansStudent ? 'Identifying student…' : 'Looking up the book copy…';
                try {
                    await starting;
                    await stopCamera();
                } catch {
                    // Navigation also releases the camera if stopping it fails.
                }
                form.requestSubmit();
            });
            await starting;
            running = true;
            if (!submitting) {
                stop.disabled = false;
                status.textContent = scansStudent ? 'Point the camera at the Student QR.' : 'Point the camera at the copy’s QR label.';
            }
        } catch {
            reader.hidden = true;
            start.disabled = false;
            status.textContent = 'Unable to start the camera. Check camera permissions and use HTTPS or localhost.';
        }
    });

    stop.addEventListener('click', async () => {
        try {
            await stopCamera();
            status.textContent = 'Camera stopped.';
        } catch {
            status.textContent = 'Unable to stop the camera. Leave the scanner page to release it.';
        }
    });

    window.addEventListener('pagehide', () => {
        if (running) stopCamera().catch(() => {});
    });
})();
