import axios from "axios";
import { createS3UploadClient } from "./s3UploadClient.js";

const TYPE_CONFIG = {
    markdown: {
        accept: '.zip',
        ext: 'zip',
        maxBytes: 50 * 1024 * 1024,
        maxLabel: '50 MiB',
        errorExt: 'Please select a .zip file.',
    },
    csv: {
        accept: '.csv',
        ext: 'csv',
        maxBytes: 50 * 1024 * 1024,
        maxLabel: '50 MiB',
        errorExt: 'Please select a .csv file.',
    },
    backup: {
        accept: '.zip',
        ext: 'zip',
        maxBytes: 512 * 1024 * 1024,
        maxLabel: '512 MiB',
        errorExt: 'Please select a .zip file.',
    },
};

const initExport = () => {
    const form = document.getElementById('campaign-import-form');
    if (!form) {
        return;
    }

    const fileInput = document.getElementById('export-files');
    const limitationText = document.getElementById('import-limitation-text');
    const typeInputs = form.querySelectorAll('input[name="import_type"]');
    const fileProgress = document.querySelector('.progress');
    const progressBar = document.querySelector('[role="progressbar"]');
    const progressPercent = document.querySelector('.progress-percent');
    const progressUploading = document.querySelector('.progress-uploading');
    const progressValidating = document.querySelector('.progress-validating');

    const getSelectedType = () => {
        const checked = form.querySelector('input[name="import_type"]:checked');
        return checked ? checked.value : 'markdown';
    };

    const syncAccept = () => {
        const type = getSelectedType();
        const cfg = TYPE_CONFIG[type] || TYPE_CONFIG.markdown;
        if (fileInput) {
            fileInput.setAttribute('accept', cfg.accept);
        }
        if (limitationText) {
            const text = limitationText.dataset[`limitation${type.charAt(0).toUpperCase()}${type.slice(1)}`];
            if (text) {
                limitationText.textContent = text;
            }
        }
    };

    typeInputs.forEach((input) => {
        input.addEventListener('change', syncAccept);
    });
    syncAccept();

    const showError = (message) => {
        form.classList.remove('hidden');
        fileProgress.classList.add('hidden');
        window.showToast(message, 'error');
    };

    form.onsubmit = async (e) => {
        e.preventDefault();

        const type = getSelectedType();
        const cfg = TYPE_CONFIG[type] || TYPE_CONFIG.markdown;
        const file = fileInput.files[0];

        if (!file) {
            showError(cfg.errorExt);
            return;
        }

        const ext = file.name.toLowerCase().split('.').pop();
        if (ext !== cfg.ext) {
            showError(cfg.errorExt);
            return;
        }

        if (file.size > cfg.maxBytes) {
            showError(`File is too large. Maximum size is ${cfg.maxLabel}.`);
            return;
        }

        form.classList.add('hidden');
        fileProgress.classList.remove('hidden');
        progressUploading.classList.remove('hidden');
        progressValidating.classList.add('hidden');
        progressBar.style.width = '0%';
        progressPercent.innerHTML = '0';

        let presignData;
        try {
            const presignRes = await axios.post(form.dataset.presignUrl, { ext, type });
            presignData = presignRes.data;
        } catch {
            showError('Failed to prepare upload. Please try again.');
            return;
        }

        const s3Axios = createS3UploadClient(axios);

        try {
            await s3Axios.put(presignData.url, file, {
                headers: { 'Content-Type': file.type, ...presignData.headers },
                onUploadProgress: (progressEvent) => {
                    const percent = Math.round((progressEvent.loaded * 100) / progressEvent.total);
                    progressBar.style.width = percent + '%';
                    progressPercent.innerHTML = percent;

                    if (percent === 100) {
                        progressUploading.classList.add('hidden');
                        progressValidating.classList.remove('hidden');
                    }
                },
            });
        } catch {
            showError('Failed to upload file to storage.');
            return;
        }

        try {
            const confirmRes = await axios.post(form.dataset.confirmUrl);
            if (confirmRes.data.success) {
                window.location.reload();
            }
        } catch {
            showError('Failed to confirm upload. Please try again.');
        }
    };
};

initExport();
