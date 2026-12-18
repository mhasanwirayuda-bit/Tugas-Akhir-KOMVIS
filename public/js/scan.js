/**
 * AksaraScan — Modul Halaman Scan Aksara
 * Menangani Upload Gambar (drag & drop / file picker) dan Kamera Langsung
 * (MediaDevices API + Canvas capture), validasi file, pratinjau,
 * serta inferensi nyata melalui Laravel -> Python Flask (OpenCV + CNN).
 */
(function () {
    'use strict';

    const characters = Array.isArray(window.AKSARA_CHARACTERS) ? window.AKSARA_CHARACTERS : [];
    const config = window.AKSARA_SCAN_CONFIG || {
        predictUrl: '/scan/predict',
        statusUrl: '/scan/status',
        timeoutMs: 20000
    };

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // Status Banner Layanan Flask / Model
    const serviceStatusAlert = document.getElementById('serviceStatusAlert');
    const serviceStatusIcon = document.getElementById('serviceStatusIcon');
    const serviceStatusTitle = document.getElementById('serviceStatusTitle');
    const serviceStatusDesc = document.getElementById('serviceStatusDesc');

    // Tabs Metode Input
    const tabMethodUpload = document.getElementById('tabMethodUpload');
    const tabMethodCamera = document.getElementById('tabMethodCamera');
    const uploadPanel = document.getElementById('uploadPanel');
    const cameraPanel = document.getElementById('cameraPanel');

    // Elemen Upload
    const dropzone = document.getElementById('dropzoneArea');
    const imageInput = document.getElementById('imageInput');
    const btnChoose = document.getElementById('btnChooseImage');
    const btnSample = document.getElementById('btnSampleImage');
    const btnStart = document.getElementById('btnStartScan');
    const btnReset = document.getElementById('btnResetScan');
    const errorBox = document.getElementById('uploadErrorBox');

    // Elemen Kamera
    const cameraStatusText = document.getElementById('cameraStatusText');
    const cameraDeviceBadge = document.getElementById('cameraDeviceBadge');
    const btnStartCamera = document.getElementById('btnStartCamera');
    const btnCapturePhoto = document.getElementById('btnCapturePhoto');
    const btnSwitchCamera = document.getElementById('btnSwitchCamera');
    const btnRetakePhoto = document.getElementById('btnRetakePhoto');
    const btnUseCapturedPhoto = document.getElementById('btnUseCapturedPhoto');
    const btnStopCamera = document.getElementById('btnStopCamera');
    const cameraErrorBox = document.getElementById('cameraErrorBox');
    const cameraErrorText = document.getElementById('cameraErrorText');
    const btnFallbackUpload = document.getElementById('btnFallbackUpload');

    const cameraViewport = document.getElementById('cameraViewport');
    const cameraVideo = document.getElementById('cameraVideo');
    const cameraCaptureCanvas = document.getElementById('cameraCaptureCanvas');

    // Elemen Preview Bersama
    const previewStage = document.getElementById('previewStage');
    const previewEmpty = document.getElementById('previewEmptyState');
    const previewEmptyTitle = document.getElementById('previewEmptyTitle');
    const previewEmptySubtitle = document.getElementById('previewEmptySubtitle');
    const imagePreview = document.getElementById('imagePreview');
    const fileMetaBar = document.getElementById('fileMetaBar');
    const metaFileName = document.getElementById('metaFileName');
    const metaFileDetails = document.getElementById('metaFileDetails');

    // Elemen Hasil Prediksi
    const scanModeBadge = document.getElementById('scanModeBadge');
    const resultEmpty = document.getElementById('resultEmptyState');
    const resultLoading = document.getElementById('resultLoadingState');
    const resultErrorState = document.getElementById('resultErrorState');
    const resultErrorTitle = document.getElementById('resultErrorTitle');
    const resultErrorDesc = document.getElementById('resultErrorDesc');
    const resultContent = document.getElementById('resultContentState');

    const lowConfidenceWarning = document.getElementById('lowConfidenceWarning');
    const lowConfidenceText = document.getElementById('lowConfidenceText');
    const resStatusBadge = document.getElementById('resStatusBadge');
    const resCharName = document.getElementById('resCharName');
    const resCharCode = document.getElementById('resCharCode');
    const resRefImage = document.getElementById('resRefImage');
    const resConfidenceText = document.getElementById('resConfidenceText');
    const resConfidenceBar = document.getElementById('resConfidenceBar');
    const resThresholdLabel = document.getElementById('resThresholdLabel');
    const resProbabilitiesList = document.getElementById('resProbabilitiesList');
    const resReading = document.getElementById('resReading');
    const resGroup = document.getElementById('resGroup');
    const resExample = document.getElementById('resExample');
    const resDescription = document.getElementById('resDescription');
    const savedNotice = document.getElementById('savedNotice');
    const btnLearnCharacter = document.getElementById('btnLearnCharacter');

    // Elemen Visualisasi Preprocessing Debug
    const preprocessDebugBox = document.getElementById('preprocessDebugBox');
    const debugMetricsText = document.getElementById('debugMetricsText');
    const dbgGrayImg = document.getElementById('dbgGrayImg');
    const dbgNormImg = document.getElementById('dbgNormImg');
    const dbgInputImg = document.getElementById('dbgInputImg');

    let activeMethod = 'upload';
    let selectedFile = null;
    let currentDataUrl = null;
    let isProcessing = false;

    let mediaStream = null;
    let videoDevices = [];
    let currentDeviceIndex = 0;
    let selectedDeviceId = null;

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.classList.add('d-none');
    }

    function showCameraError(message) {
        cameraErrorText.textContent = message;
        cameraErrorBox.classList.remove('d-none');
    }

    function clearCameraError() {
        cameraErrorText.textContent = '';
        cameraErrorBox.classList.add('d-none');
    }

    function formatBytes(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function checkServiceStatus() {
        if (!config.statusUrl || !serviceStatusAlert) return;
        try {
            const res = await fetch(config.statusUrl, { headers: { Accept: 'application/json' } });
            const data = await res.json();

            if (res.ok && data.model_loaded) {
                serviceStatusAlert.style.background = '#ecfdf5';
                serviceStatusAlert.style.color = '#065f46';
                serviceStatusIcon.className = 'bi bi-check-circle-fill fs-4 mt-1 text-success';
                serviceStatusTitle.textContent = 'Model CNN & Layanan Flask Aktif';
                serviceStatusDesc.innerHTML =
                    `Terhubung ke backend OpenCV + CNN (${data.num_classes || 20} kelas, input 100×100). ` +
                    'Sistem ini mengenali <strong>satu karakter Aksara Lampung per gambar</strong>.';
            } else {
                serviceStatusAlert.style.background = '#fffbeb';
                serviceStatusAlert.style.color = '#92400e';
                serviceStatusIcon.className = 'bi bi-exclamation-triangle-fill fs-4 mt-1 text-warning';
                serviceStatusTitle.textContent = data.status === 'model_unavailable'
                    ? 'Model Pengenalan Belum Tersedia'
                    : 'Layanan Pengenalan Tidak Tersedia';
                serviceStatusDesc.textContent = data.message || 'Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu.';
            }
        } catch (err) {
            serviceStatusAlert.style.background = '#fef2f2';
            serviceStatusAlert.style.color = '#991b1b';
            serviceStatusIcon.className = 'bi bi-plug-fill fs-4 mt-1 text-danger';
            serviceStatusTitle.textContent = 'Layanan Pengenalan Sedang Tidak Tersedia';
            serviceStatusDesc.textContent = 'Tidak dapat terhubung ke server pengenalan. Pastikan layanan Python Flask sedang berjalan.';
        }
    }

    function updateEmptyPreviewHint() {
        if (!previewEmptyTitle || !previewEmptySubtitle) return;
        if (activeMethod === 'camera') {
            previewEmptyTitle.textContent = 'Kamera Belum Diaktifkan';
            previewEmptySubtitle.textContent = 'Klik tombol "Mulai Kamera" di atas untuk menyalakan pratinjau langsung.';
        } else {
            previewEmptyTitle.textContent = 'Pratinjau Gambar Belum Tersedia';
            previewEmptySubtitle.textContent = 'Pilih atau seret gambar satu karakter Aksara Lampung untuk dipindai.';
        }
    }

    function hideResultPanels() {
        resultContent.classList.add('d-none');
        resultLoading.classList.add('d-none');
        resultErrorState.classList.add('d-none');
        resultEmpty.classList.remove('d-none');
        savedNotice.classList.add('d-none');
        preprocessDebugBox.classList.add('d-none');
    }

    function handleSelectedFile(file) {
        clearError();
        if (!file) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showError('Format file tidak didukung. Gunakan gambar JPG, PNG, atau WEBP.');
            return;
        }

        const maxSize = 5 * 1024 * 1024;
        if (file.size > maxSize) {
            showError('Ukuran gambar melebihi batas maksimal 5 MB.');
            return;
        }

        selectedFile = file;

        const reader = new FileReader();
        reader.onload = (event) => {
            currentDataUrl = event.target.result;
            imagePreview.src = currentDataUrl;
            imagePreview.classList.remove('d-none');
            previewEmpty.classList.add('d-none');
            if (cameraViewport) cameraViewport.classList.add('d-none');

            imagePreview.onload = () => {
                metaFileName.textContent = file.name;
                metaFileDetails.textContent = `${imagePreview.naturalWidth}×${imagePreview.naturalHeight} px · ${formatBytes(file.size)}`;
                fileMetaBar.classList.remove('d-none');
            };

            btnStart.disabled = false;
            btnReset.disabled = false;
            scanModeBadge.textContent = 'Gambar Siap Dipindai';
            scanModeBadge.className = 'badge rounded-pill bg-info-subtle text-dark';

            hideResultPanels();
        };
        reader.readAsDataURL(file);
    }

    function clearSelectedPreviewOnly() {
        selectedFile = null;
        currentDataUrl = null;
        imageInput.value = '';
        imagePreview.src = '';
        imagePreview.classList.add('d-none');
        fileMetaBar.classList.add('d-none');

        hideResultPanels();
        resConfidenceBar.style.width = '0%';
        btnStart.disabled = true;
        scanModeBadge.textContent = 'Menunggu Gambar';
        scanModeBadge.className = 'badge rounded-pill bg-secondary-subtle text-dark';
    }

    function stopMediaTracksOnly() {
        if (mediaStream) {
            mediaStream.getTracks().forEach((track) => {
                try {
                    track.stop();
                } catch (err) {
                    console.warn('Gagal menghentikan track kamera:', err);
                }
            });
            mediaStream = null;
        }
        if (cameraVideo) {
            cameraVideo.pause();
            cameraVideo.srcObject = null;
        }
    }

    function setCameraControlsState(state) {
        btnStartCamera.classList.toggle('d-none', state !== 'idle');
        btnCapturePhoto.classList.toggle('d-none', state !== 'live');
        btnCapturePhoto.disabled = state !== 'live';

        const showSwitch = state === 'live' && videoDevices.length > 1;
        btnSwitchCamera.classList.toggle('d-none', !showSwitch);

        btnRetakePhoto.classList.toggle('d-none', state !== 'captured');
        btnUseCapturedPhoto.classList.toggle('d-none', state !== 'captured');
        btnStopCamera.classList.toggle('d-none', state !== 'live' && state !== 'captured');

        if (state === 'idle') {
            cameraDeviceBadge.textContent = 'Nonaktif';
            cameraDeviceBadge.className = 'badge rounded-pill bg-secondary-subtle text-dark';
        } else if (state === 'starting') {
            cameraDeviceBadge.textContent = 'Menghubungkan...';
            cameraDeviceBadge.className = 'badge rounded-pill bg-warning-subtle text-dark';
        } else if (state === 'live') {
            cameraDeviceBadge.textContent = 'Aktif';
            cameraDeviceBadge.className = 'badge rounded-pill bg-success-subtle text-success';
        } else if (state === 'captured') {
            cameraDeviceBadge.textContent = 'Foto Diambil';
            cameraDeviceBadge.className = 'badge rounded-pill bg-info-subtle text-dark';
        }
    }

    function mapCameraError(err) {
        const name = err && err.name ? err.name : '';
        if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
            return 'Izin akses kamera ditolak. Aktifkan izin kamera pada peramban Anda lalu coba lagi, atau gunakan Upload Gambar secara manual.';
        }
        if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            return 'Kamera tidak ditemukan pada perangkat ini. Anda tetap dapat mengunggah citra secara manual melalui tab Upload Gambar.';
        }
        if (name === 'NotReadableError' || name === 'TrackStartError' || name === 'AbortError') {
            return 'Kamera sedang digunakan oleh aplikasi lain atau gagal diakses perangkat keras. Tutup aplikasi lain yang menggunakan kamera lalu coba lagi.';
        }
        if (name === 'OverconstrainedError' || name === 'ConstraintNotSatisfiedError') {
            return 'Konfigurasi kamera yang diminta tidak didukung perangkat ini.';
        }
        return 'Kamera gagal dinyalakan. Silakan periksa perangkat atau gunakan Upload Gambar secara manual.';
    }

    async function refreshVideoDevices() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            videoDevices = devices.filter((d) => d.kind === 'videoinput');
            if (mediaStream) {
                const activeTrack = mediaStream.getVideoTracks()[0];
                const settings = activeTrack && activeTrack.getSettings ? activeTrack.getSettings() : {};
                if (settings.deviceId) {
                    const idx = videoDevices.findIndex((d) => d.deviceId === settings.deviceId);
                    if (idx >= 0) currentDeviceIndex = idx;
                }
            }
        } catch (err) {
            console.warn('Tidak dapat membaca daftar perangkat kamera:', err);
        }
    }

    async function startCamera() {
        clearCameraError();
        clearError();

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            const reason = !window.isSecureContext
                ? 'Akses kamera memerlukan koneksi aman (HTTPS atau localhost). Silakan gunakan Upload Gambar secara manual.'
                : 'Browser Anda tidak mendukung akses kamera (MediaDevices API). Gunakan Upload Gambar secara manual.';
            showCameraError(reason);
            cameraStatusText.textContent = 'Kamera tidak didukung';
            setCameraControlsState('idle');
            return;
        }

        stopMediaTracksOnly();
        setCameraControlsState('starting');
        cameraStatusText.textContent = 'Meminta izin akses kamera...';

        const primaryConstraints = selectedDeviceId
            ? { video: { deviceId: { exact: selectedDeviceId } }, audio: false }
            : { video: { facingMode: { ideal: 'environment' } }, audio: false };

        try {
            try {
                mediaStream = await navigator.mediaDevices.getUserMedia(primaryConstraints);
            } catch (constraintErr) {
                if (
                    constraintErr &&
                    (constraintErr.name === 'OverconstrainedError' || constraintErr.name === 'ConstraintNotSatisfiedError')
                ) {
                    mediaStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                } else {
                    throw constraintErr;
                }
            }

            cameraVideo.srcObject = mediaStream;
            await cameraVideo.play();
            await refreshVideoDevices();

            imagePreview.classList.add('d-none');
            previewEmpty.classList.add('d-none');
            fileMetaBar.classList.add('d-none');
            cameraViewport.classList.remove('d-none');

            const activeTrack = mediaStream.getVideoTracks()[0];
            const label = activeTrack && activeTrack.label ? activeTrack.label : 'Kamera aktif';
            cameraStatusText.textContent = label;
            setCameraControlsState('live');
            btnReset.disabled = false;
        } catch (err) {
            stopMediaTracksOnly();
            cameraViewport.classList.add('d-none');
            if (!selectedFile) {
                previewEmpty.classList.remove('d-none');
            }
            cameraStatusText.textContent = 'Gagal mengaktifkan kamera';
            setCameraControlsState('idle');
            showCameraError(mapCameraError(err));
        }
    }

    function stopCamera(options = { clearPreviewIfLive: false }) {
        stopMediaTracksOnly();
        if (cameraViewport) cameraViewport.classList.add('d-none');
        if (options.clearPreviewIfLive && !selectedFile) {
            previewEmpty.classList.remove('d-none');
        }
        if (cameraStatusText) {
            cameraStatusText.textContent = 'Kamera dimatikan';
        }
        setCameraControlsState('idle');
    }

    async function switchCamera() {
        if (videoDevices.length <= 1) return;
        currentDeviceIndex = (currentDeviceIndex + 1) % videoDevices.length;
        selectedDeviceId = videoDevices[currentDeviceIndex].deviceId;
        await startCamera();
    }

    function capturePhoto() {
        if (!mediaStream || !cameraVideo || cameraVideo.readyState < 2) {
            showCameraError('Video kamera belum siap. Tunggu sesaat lalu coba ambil foto lagi.');
            return;
        }

        clearCameraError();
        const width = cameraVideo.videoWidth || 640;
        const height = cameraVideo.videoHeight || 480;

        cameraCaptureCanvas.width = width;
        cameraCaptureCanvas.height = height;
        const ctx = cameraCaptureCanvas.getContext('2d');
        ctx.drawImage(cameraVideo, 0, 0, width, height);

        cameraCaptureCanvas.toBlob((blob) => {
            if (!blob) {
                showCameraError('Gagal mengambil gambar dari frame kamera.');
                return;
            }

            const file = new File([blob], `kamera-aksara-${Date.now()}.jpg`, { type: 'image/jpeg' });
            cameraVideo.pause();
            cameraViewport.classList.add('d-none');

            handleSelectedFile(file);

            if (selectedFile) {
                cameraStatusText.textContent = 'Foto diambil — tinjau atau ulangi foto';
                setCameraControlsState('captured');
            }
        }, 'image/jpeg', 0.92);
    }

    async function retakePhoto() {
        clearCameraError();
        clearError();
        clearSelectedPreviewOnly();

        const hasLiveTrack =
            mediaStream &&
            mediaStream.getVideoTracks().some((track) => track.readyState === 'live');

        if (hasLiveTrack) {
            previewEmpty.classList.add('d-none');
            cameraViewport.classList.remove('d-none');
            await cameraVideo.play();
            cameraStatusText.textContent = 'Kamera aktif — arahkan ke aksara';
            setCameraControlsState('live');
            btnReset.disabled = false;
        } else {
            await startCamera();
        }
    }

    function useCapturedPhoto() {
        if (!selectedFile) return;
        stopMediaTracksOnly();
        cameraViewport.classList.add('d-none');
        cameraStatusText.textContent = 'Foto kamera siap dipindai';
        setCameraControlsState('idle');
        btnStart.disabled = false;
        btnStart.focus();
    }

    function switchMethod(method) {
        if (activeMethod === method) return;
        activeMethod = method;

        const isUpload = method === 'upload';
        tabMethodUpload.classList.toggle('active', isUpload);
        tabMethodUpload.setAttribute('aria-selected', String(isUpload));
        tabMethodCamera.classList.toggle('active', !isUpload);
        tabMethodCamera.setAttribute('aria-selected', String(!isUpload));

        uploadPanel.classList.toggle('d-none', !isUpload);
        cameraPanel.classList.toggle('d-none', isUpload);
        clearCameraError();
        clearError();

        if (isUpload) {
            stopCamera({ clearPreviewIfLive: true });
        }

        updateEmptyPreviewHint();
    }

    function createThumbnailDataUrl(sourceDataUrl) {
        return new Promise((resolve) => {
            const img = new Image();
            img.onload = () => {
                const maxDim = 340;
                const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.width * scale));
                canvas.height = Math.max(1, Math.round(img.height * scale));
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#0b1c36';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                resolve(canvas.toDataURL('image/jpeg', 0.78));
            };
            img.onerror = () => resolve(sourceDataUrl);
            img.src = sourceDataUrl;
        });
    }

    function renderPreprocessDebug(debug) {
        if (!debug || !debug.visualizations) {
            preprocessDebugBox.classList.add('d-none');
            return;
        }
        const vis = debug.visualizations;
        if (vis.grayscale) dbgGrayImg.src = vis.grayscale;
        if (vis.normalized) dbgNormImg.src = vis.normalized;
        if (vis.model_input) dbgInputImg.src = vis.model_input;

        debugMetricsText.textContent =
            `Blur: ${debug.blur_score ?? '-'} · Kontras: ${debug.contrast_range ?? '-'} · Ink: ${((debug.ink_ratio || 0) * 100).toFixed(1)}%`;
        preprocessDebugBox.classList.remove('d-none');
    }

    /**
     * Memanggil backend Laravel -> Python Flask (OpenCV + CNN) tanpa dummy fallback.
     */
    async function requestPrediction(file) {
        const formData = new FormData();
        formData.append('image', file);

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), config.timeoutMs || 20000);

        try {
            const response = await fetch(config.predictUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData,
                signal: controller.signal
            });
            clearTimeout(timer);

            const payload = await response.json();
            return { httpStatus: response.status, ok: response.ok, payload };
        } catch (err) {
            clearTimeout(timer);
            if (err && err.name === 'AbortError') {
                throw new Error('Waktu tunggu layanan pengenalan habis. Coba lagi.');
            }
            throw new Error('Layanan pengenalan sedang tidak tersedia.');
        }
    }

    async function runRecognition() {
        if (!selectedFile || isProcessing) return;

        isProcessing = true;
        clearError();
        btnStart.disabled = true;
        btnReset.disabled = true;
        previewStage.classList.add('is-scanning');

        resultEmpty.classList.add('d-none');
        resultContent.classList.add('d-none');
        resultErrorState.classList.add('d-none');
        preprocessDebugBox.classList.add('d-none');
        resultLoading.classList.remove('d-none');
        scanModeBadge.textContent = 'Memproses CNN...';
        scanModeBadge.className = 'badge rounded-pill bg-warning-subtle text-dark';

        try {
            const { ok, payload } = await requestPrediction(selectedFile);

            if (payload && payload.debug) {
                renderPreprocessDebug(payload.debug);
            }

            if (!ok || !payload || !payload.predicted_class) {
                resultLoading.classList.add('d-none');
                resultErrorState.classList.remove('d-none');

                const status = payload && payload.status ? payload.status : 'error';
                if (status === 'model_unavailable') {
                    resultErrorTitle.textContent = 'Model Pengenalan Belum Tersedia';
                    resultErrorDesc.textContent = payload.message || 'Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu.';
                    scanModeBadge.textContent = 'Model Belum Tersedia';
                } else if (status === 'service_unavailable') {
                    resultErrorTitle.textContent = 'Layanan Pengenalan Tidak Tersedia';
                    resultErrorDesc.textContent = payload.message || 'Layanan pengenalan sedang tidak tersedia.';
                    scanModeBadge.textContent = 'Layanan Mati';
                } else if (status === 'unclear_image') {
                    resultErrorTitle.textContent = 'Gambar Tidak Jelas';
                    resultErrorDesc.textContent = payload.message || 'Karakter tidak terlihat jelas atau terlalu buram.';
                    scanModeBadge.textContent = 'Gambar Kurang Jelas';
                } else {
                    resultErrorTitle.textContent = 'Gagal Memproses Gambar';
                    resultErrorDesc.textContent = (payload && payload.message) || 'Terjadi kendala saat memproses gambar.';
                    scanModeBadge.textContent = 'Gagal';
                }
                scanModeBadge.className = 'badge rounded-pill bg-danger-subtle text-danger';
                return;
            }

            const char = payload.character || characters.find((c) => c.slug === payload.predicted_class) || null;
            const confidence = Number(payload.confidence || 0);
            const isLowConfidence = payload.status === 'low_confidence';

            if (isLowConfidence) {
                lowConfidenceText.textContent = payload.message || 'Hasil belum meyakinkan.';
                lowConfidenceWarning.classList.remove('d-none');
                resStatusBadge.textContent = 'Hasil Belum Meyakinkan';
                resStatusBadge.className = 'badge bg-warning text-dark mb-1';
                scanModeBadge.textContent = 'Confidence Rendah';
                scanModeBadge.className = 'badge rounded-pill bg-warning-subtle text-dark';
            } else {
                lowConfidenceWarning.classList.add('d-none');
                resStatusBadge.textContent = 'Prediksi Model CNN';
                resStatusBadge.className = 'badge bg-info text-dark mb-1';
                scanModeBadge.textContent = 'CNN Aktif';
                scanModeBadge.className = 'badge rounded-pill bg-success-subtle text-success';
            }

            const displayLabel = payload.predicted_label || (char ? char.name : payload.predicted_class);
            resCharName.textContent = `Huruf "${displayLabel}"`;
            resCharCode.textContent = char
                ? `Kode Kelas: ${char.code} · Kategori ${char.group}`
                : `Kelas Model: ${payload.predicted_class}`;

            if (resRefImage && char && char.image_path) {
                resRefImage.src = `/${char.image_path}`;
                resRefImage.alt = `Referensi dataset Aksara ${displayLabel}`;
            }

            resConfidenceText.textContent = `${confidence.toFixed(1)}%`;
            resConfidenceBar.style.width = '0%';
            resConfidenceBar.setAttribute('aria-valuenow', String(Math.round(confidence)));
            resThresholdLabel.textContent = payload.confidence_threshold
                ? `Ambang validasi: ${payload.confidence_threshold}%`
                : 'Probabilitas softmax model CNN';

            const probs = Array.isArray(payload.probabilities) ? payload.probabilities : [];
            resProbabilitiesList.innerHTML = probs.map((p, idx) => `
                <div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="${idx === 0 ? 'fw-bold text-dark' : 'text-muted'}">${escapeHtml(p.label || p.class)} (${escapeHtml(p.code || p.class)})</span>
                        <span class="${idx === 0 ? 'fw-bold text-dark' : 'text-muted'}">${Number(p.probability || 0).toFixed(2)}%</span>
                    </div>
                    <div class="as-progress" style="height: 6px;">
                        <div class="as-progress-bar h-100" style="width: ${Math.min(100, Math.max(0, Number(p.probability || 0)))}%; opacity: ${idx === 0 ? 1 : 0.45};"></div>
                    </div>
                </div>
            `).join('');

            if (char) {
                resReading.textContent = char.reading;
                resGroup.textContent = char.group;
                resExample.textContent = char.example_word;
                resDescription.textContent = char.description;
                btnLearnCharacter.href = `/belajar?q=${encodeURIComponent(char.name)}`;
            } else {
                resReading.textContent = '-';
                resGroup.textContent = '-';
                resExample.textContent = '-';
                resDescription.textContent = 'Metadata bacaan tidak ditemukan.';
            }

            resultLoading.classList.add('d-none');
            resultContent.classList.remove('d-none');

            requestAnimationFrame(() => {
                setTimeout(() => {
                    resConfidenceBar.style.width = `${Math.min(100, Math.max(0, confidence))}%`;
                }, 60);
            });

            if (window.AksaraStorage && currentDataUrl && char) {
                const thumbnail = await createThumbnailDataUrl(currentDataUrl);
                window.AksaraStorage.saveItem({
                    id: `scan_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`,
                    characterName: char.name,
                    characterCode: char.code,
                    reading: char.reading,
                    confidence: Number(confidence.toFixed(1)),
                    mode: isLowConfidence ? 'CNN (Kurang Meyakinkan)' : 'CNN Model',
                    fileName: selectedFile.name,
                    imageDataUrl: thumbnail,
                    createdAt: new Date().toISOString()
                });
                savedNotice.classList.remove('d-none');
            }
        } catch (err) {
            resultLoading.classList.add('d-none');
            resultErrorState.classList.remove('d-none');
            resultErrorTitle.textContent = 'Layanan Pengenalan Tidak Tersedia';
            resultErrorDesc.textContent = err.message || 'Layanan pengenalan sedang tidak tersedia.';
            scanModeBadge.textContent = 'Layanan Mati';
            scanModeBadge.className = 'badge rounded-pill bg-danger-subtle text-danger';
        } finally {
            isProcessing = false;
            previewStage.classList.remove('is-scanning');
            btnStart.disabled = false;
            btnReset.disabled = false;
        }
    }

    function resetScanner() {
        stopCamera({ clearPreviewIfLive: false });
        clearError();
        clearCameraError();
        clearSelectedPreviewOnly();

        previewEmpty.classList.remove('d-none');
        previewStage.classList.remove('is-scanning');
        updateEmptyPreviewHint();
        btnReset.disabled = true;
    }

    async function generateSampleImageFile() {
        if (characters.length === 0) return;
        if (activeMethod !== 'upload') {
            switchMethod('upload');
        }
        const sampleChar = characters[Math.floor(Math.random() * characters.length)];
        try {
            const response = await fetch(`/${sampleChar.image_path}`);
            if (!response.ok) throw new Error('Gagal memuat sampel gambar dataset.');
            const blob = await response.blob();
            const file = new File([blob], `sampel-${sampleChar.slug}.png`, { type: 'image/png' });
            handleSelectedFile(file);
        } catch (err) {
            showError(err.message);
        }
    }

    // Event Listeners
    if (tabMethodUpload) tabMethodUpload.addEventListener('click', () => switchMethod('upload'));
    if (tabMethodCamera) tabMethodCamera.addEventListener('click', () => switchMethod('camera'));
    if (btnFallbackUpload) btnFallbackUpload.addEventListener('click', () => switchMethod('upload'));

    if (btnChoose) {
        btnChoose.addEventListener('click', (e) => {
            e.stopPropagation();
            imageInput.click();
        });
    }

    if (dropzone) {
        dropzone.addEventListener('click', () => imageInput.click());
        dropzone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                imageInput.click();
            }
        });

        ['dragenter', 'dragover'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            const file = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files[0] : null;
            if (file) handleSelectedFile(file);
        });
    }

    if (imageInput) {
        imageInput.addEventListener('change', (e) => {
            const file = e.target.files ? e.target.files[0] : null;
            if (file) handleSelectedFile(file);
        });
    }

    if (btnStartCamera) btnStartCamera.addEventListener('click', startCamera);
    if (btnCapturePhoto) btnCapturePhoto.addEventListener('click', capturePhoto);
    if (btnSwitchCamera) btnSwitchCamera.addEventListener('click', switchCamera);
    if (btnRetakePhoto) btnRetakePhoto.addEventListener('click', retakePhoto);
    if (btnUseCapturedPhoto) btnUseCapturedPhoto.addEventListener('click', useCapturedPhoto);
    if (btnStopCamera) btnStopCamera.addEventListener('click', () => stopCamera({ clearPreviewIfLive: true }));

    if (btnSample) btnSample.addEventListener('click', generateSampleImageFile);
    if (btnStart) btnStart.addEventListener('click', runRecognition);
    if (btnReset) btnReset.addEventListener('click', resetScanner);

    window.addEventListener('pagehide', () => stopMediaTracksOnly());
    window.addEventListener('beforeunload', () => stopMediaTracksOnly());

    document.addEventListener('DOMContentLoaded', checkServiceStatus);
})();
