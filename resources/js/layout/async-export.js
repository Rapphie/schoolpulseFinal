// Queued report exports.
//
// Export links are marked with data-async-export in Blade. Clicking one
// POSTs the export request, polls the export status endpoint until the
// background job has produced the file, then triggers the download without
// leaving the page.
const EXPORT_POLL_INTERVAL_MS = 1500;
const EXPORT_MAX_POLL_ATTEMPTS = 120;

const csrfToken = function() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
};

const startExport = async function(url) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message = payload.message || payload.error || 'Unable to start the export.';
        throw new Error(message);
    }

    if (!payload.export) {
        throw new Error('Unexpected export response.');
    }

    return payload.export;
};

const fetchExportStatus = async function(statusUrl) {
    const response = await fetch(statusUrl, {
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(payload.message || 'Unable to check the export status.');
    }

    return payload.export;
};

const pollExportUntilReady = async function(exportData) {
    let current = exportData;
    let attempts = 0;

    while (!current.is_ready && current.status !== 'failed' && attempts < EXPORT_MAX_POLL_ATTEMPTS) {
        attempts++;
        await new Promise(resolve => setTimeout(resolve, EXPORT_POLL_INTERVAL_MS));
        current = await fetchExportStatus(current.status_url);
    }

    return current;
};

const triggerDownload = function(downloadUrl) {
    // Hidden iframe keeps the current page (and its filters) intact while the
    // browser streams the attachment.
    const frame = document.createElement('iframe');
    frame.style.display = 'none';
    frame.src = downloadUrl;
    document.body.appendChild(frame);
    window.setTimeout(() => frame.remove(), 60000);
};

const setBusy = function(link, busy) {
    if (busy) {
        link.dataset.exportOriginalHtml = link.innerHTML;
        link.dataset.exportWasDisabled = link.classList.contains('disabled') ? '1' : '0';
        link.dataset.exportBusy = '1';
        link.setAttribute('aria-busy', 'true');
        link.classList.add('disabled');
        link.style.pointerEvents = 'none';
        link.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Preparing…';

        return;
    }

    if (link.dataset.exportOriginalHtml) {
        link.innerHTML = link.dataset.exportOriginalHtml;
    }

    if (link.dataset.exportWasDisabled !== '1') {
        link.classList.remove('disabled');
        link.style.pointerEvents = '';
    }

    delete link.dataset.exportBusy;
    delete link.dataset.exportOriginalHtml;
    delete link.dataset.exportWasDisabled;
    link.removeAttribute('aria-busy');
};

document.addEventListener('click', async function(event) {
    const link = event.target.closest('[data-async-export]');

    if (!link) {
        return;
    }

    event.preventDefault();

    if (link.dataset.exportBusy === '1') {
        return;
    }

    const url = link.getAttribute('href');

    if (!url || url === '#') {
        return;
    }

    setBusy(link, true);

    try {
        let exportData = await startExport(url);
        exportData = await pollExportUntilReady(exportData);

        if (exportData.status === 'failed') {
            throw new Error(exportData.error || 'The export could not be generated.');
        }

        if (!exportData.download_url) {
            throw new Error('The export finished without a download link.');
        }

        window.showToast?.('Export ready. Starting download…', 'success');
        triggerDownload(exportData.download_url);
    } catch (error) {
        window.showToast?.(error.message || 'The export could not be generated.', 'danger', 8000);
    } finally {
        setBusy(link, false);
    }
});
