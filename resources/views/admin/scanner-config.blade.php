<script src="https://cdn.jsdelivr.net/npm/barcode-detector@3.2.5/dist/iife/ponyfill.js"></script>
<script>
// Pemindai kamera bersama (halaman nota dan data barang).
// Membaca gambar kamera dalam resolusi penuh, tidak diperkecil ke ukuran tampilan.
class Scanner {
    constructor(id) { this.box = document.getElementById(id); this.running = false; }

    async start(onCode) {
        const detector = new BarcodeDetectionAPI.BarcodeDetector({
            formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'qr_code'],
        });
        this.stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } },
        });
        const video = Object.assign(document.createElement('video'), { muted: true, playsInline: true, srcObject: this.stream });
        video.style.width = '100%';
        this.box.replaceChildren(video);
        try { await video.play(); } catch (e) { this.stop(); this.clear(); throw e; }
        this.running = true;

        const read = async () => {
            if (!this.running) return;
            try {
                const [hit] = await detector.detect(video);
                if (hit && this.running) {
                    // UPC-A bisa terbaca 13 digit dengan 0 di depan: samakan jadi 12 digit.
                    return onCode(hit.rawValue.replace(/^0(?=\d{12}$)/, ''));
                }
            } catch (e) { console.warn(e); }
            setTimeout(read, 60);
        };
        read();
    }

    async stop() { this.running = false; this.stream?.getTracks().forEach((t) => t.stop()); }
    clear() { this.box.replaceChildren(); }
}
</script>
