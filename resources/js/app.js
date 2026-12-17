const REPORT_DB_NAME = 'resculuma-reporter';
const REPORT_STORE = 'pending-reports';

function openReportDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(REPORT_DB_NAME, 1);
        request.onupgradeneeded = () => {
            if (!request.result.objectStoreNames.contains(REPORT_STORE)) request.result.createObjectStore(REPORT_STORE, { keyPath: 'id' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function reportStoreRequest(mode, action) {
    const db = await openReportDatabase();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(REPORT_STORE, mode);
        const request = action(tx.objectStore(REPORT_STORE));
        tx.oncomplete = () => { db.close(); resolve(request?.result); };
        tx.onerror = () => { db.close(); reject(tx.error); };
        tx.onabort = () => { db.close(); reject(tx.error); };
    });
}

async function getPendingReports() {
    const db = await openReportDatabase();
    return new Promise((resolve, reject) => {
        const request = db.transaction(REPORT_STORE, 'readonly').objectStore(REPORT_STORE).getAll();
        request.onsuccess = () => { db.close(); resolve(request.result); };
        request.onerror = () => { db.close(); reject(request.error); };
    });
}

async function syncPendingReports(statusElement) {
    if (!navigator.onLine) return;
    const pending = await getPendingReports();
    for (const report of pending) {
        try {
            const page = await fetch('/laporan-warga', { credentials: 'same-origin', cache: 'no-store' });
            if (!page.ok) throw new Error('Halaman pelaporan tidak dapat dimuat.');
            const html = new DOMParser().parseFromString(await page.text(), 'text/html');
            const token = html.querySelector('meta[name="csrf-token"]')?.content;
            if (!token) throw new Error('Token keamanan tidak tersedia.');

            const body = new URLSearchParams({ ...report.fields, _token: token });
            const response = await fetch('/laporan-warga', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'text/html' },
                body,
            });
            if (!response.ok) throw new Error('Server belum menerima laporan.');
            const resultHtml = new DOMParser().parseFromString(await response.text(), 'text/html');
            const successNotice = resultHtml.querySelector('.rl-alert-success');
            if (!successNotice || !successNotice.textContent.includes('Laporan berhasil dikirim')) {
                throw new Error('Laporan belum dikonfirmasi oleh server.');
            }
            await reportStoreRequest('readwrite', (store) => store.delete(report.id));
        } catch {
            if (statusElement) statusElement.textContent = 'Sebagian laporan masih tersimpan di perangkat dan belum berhasil dikirim. RescuLuma akan mencoba lagi saat koneksi tersedia.';
            break;
        }
    }

    const remaining = (await getPendingReports()).length;
    if (statusElement && remaining === 0 && pending.length > 0) statusElement.textContent = 'Semua laporan yang tersimpan di perangkat sudah dikirim.';
    if (statusElement && remaining > 0) statusElement.textContent = remaining + ' laporan masih menunggu pengiriman.';
}

if ('serviceWorker' in navigator && document.body.classList.contains('rl-report-page')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/service-worker.js').catch(() => {}));
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-offline-report-form]');
    const status = document.getElementById('rl-offline-status');
    const pendingCount = document.getElementById('rl-pending-count');

    const updatePendingCount = async () => {
        if (!pendingCount) return;
        try {
            const count = (await getPendingReports()).length;
            pendingCount.textContent = count ? count + ' laporan menunggu pengiriman.' : '';
        } catch {
            pendingCount.textContent = 'Penyimpanan lokal tidak didukung atau tidak tersedia di browser ini.';
        }
    };

    if (form) {
        form.addEventListener('submit', async (event) => {
            const submissionId = form.querySelector('[name="client_submission_id"]');
            if (submissionId && !submissionId.value) submissionId.value = crypto.randomUUID();
            if (navigator.onLine) return;
            event.preventDefault();
            if (!form.reportValidity()) return;

            const photoInput = form.querySelector('[name="foto_bukti"]');
            if (photoInput?.files?.length && status) {
                status.textContent = 'Foto tidak disimpan dalam antrean offline. Hapus pilihan foto atau kirim laporan saat internet tersedia.';
                return;
            }

            const fields = {};
            new FormData(form).forEach((value, key) => {
                if (typeof value === 'string' && key !== '_token') fields[key] = value;
            });

            try {
                await reportStoreRequest('readwrite', (store) => store.put({
                    id: crypto.randomUUID(),
                    fields,
                    savedAt: new Date().toISOString(),
                }));
                form.reset();
                if (status) status.textContent = 'Tidak ada koneksi. Laporan teks dan koordinat telah disimpan di perangkat dan akan dikirim saat halaman kembali terhubung.';
                await updatePendingCount();
            } catch {
                if (status) status.textContent = 'Laporan gagal disimpan di perangkat. Salin informasi yang sudah diisi sebelum meninggalkan halaman.';
            }
        });

        window.addEventListener('online', () => syncPendingReports(status).then(updatePendingCount));
        syncPendingReports(status).then(updatePendingCount);
    }

    const installButton = document.getElementById('rl-install-app');
    let installPrompt = null;
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        if (installButton) installButton.hidden = false;
    });
    installButton?.addEventListener('click', async () => {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        installButton.hidden = true;
    });
    window.addEventListener('appinstalled', () => { if (installButton) installButton.hidden = true; });
});
