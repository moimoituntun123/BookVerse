import { showNotification } from '../shared-assets/notifications.js';

const cameraFormats = ['ean_13', 'code_128', 'code_39', 'qr_code'];
const supportedFormats = typeof window.BarcodeDetector?.getSupportedFormats === 'function' && navigator.mediaDevices?.getUserMedia
    ? window.BarcodeDetector.getSupportedFormats()
        .then(formats => cameraFormats.filter(format => formats.includes(format)))
        .catch(() => [])
    : Promise.resolve([]);

export function setupBookScanner(container, { canScan = () => true, onRead = input => input.focus() } = {}) {
    const inputs = [...container.querySelectorAll('[data-book-code]')];
    const cameraPanel = container.querySelector('[data-camera-panel]');
    const video = cameraPanel.querySelector('video');
    const scanStatus = container.querySelector('[data-scan-status]');
    let cameraSession;

    const stopCamera = () => {
        cameraSession = undefined;
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        cameraPanel.hidden = true;
    };

    const scanBook = async (input, formats) => {
        stopCamera();
        const session = { input };
        cameraSession = session;
        cameraPanel.hidden = false;
        scanStatus.textContent = 'Đưa mã sách vào khung hình.';
        cameraPanel.scrollIntoView({ block: 'nearest' });

        try {
            const detector = new window.BarcodeDetector({ formats });
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            if (cameraSession !== session) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }
            video.srcObject = stream;
            await video.play();

            while (cameraSession === session) {
                const results = video.readyState >= 2 ? await detector.detect(video) : [];
                if (cameraSession !== session) return;

                const result = results.find(({ rawValue }) => rawValue.trim() && rawValue.trim().length <= input.maxLength);
                if (result) {
                    input.value = result.rawValue.trim();
                    stopCamera();
                    scanStatus.textContent = 'Đã đọc mã sách.';
                    onRead(input);
                    return;
                }

                await new Promise(resolve => setTimeout(resolve, 150));
            }
        } catch {
            if (cameraSession === session) {
                stopCamera();
                scanStatus.textContent = 'Không đọc được mã bằng camera. Hãy nhập mã hoặc dùng máy quét mã vạch.';
                showNotification(scanStatus.textContent, 'error');
                input.focus();
            }
        }
    };

    container.querySelector('[data-stop-camera]').addEventListener('click', () => {
        const input = cameraSession?.input;
        stopCamera();
        scanStatus.textContent = '';
        input?.focus();
    });
    container.addEventListener('submit', stopCamera);

    inputs.forEach((input) => {
        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.isComposing) return;
            event.preventDefault();
            if (input.value.trim()) onRead(input);
        });
        input.addEventListener('input', () => input.removeAttribute('aria-invalid'));
    });

    container.querySelectorAll('[data-scan-book]').forEach((button) => {
        const input = inputs.find(candidate => candidate.id === button.getAttribute('aria-controls'));
        if (!input) return;

        button.addEventListener('click', async () => {
            const formats = await supportedFormats;
            if (!canScan()) return;
            if (formats.length > 0) {
                await scanBook(input, formats);
                return;
            }

            input.focus();
            input.select();
            scanStatus.textContent = 'Ô đang sẵn sàng. Dùng máy quét mã vạch hoặc nhập mã sách.';
        });
    });

    return stopCamera;
}
