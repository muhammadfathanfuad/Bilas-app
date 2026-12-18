(function () {
    // Toggle buka/tutup sidebar (tersimpan di localStorage)
    const appShell = document.getElementById('appShell');
    const sidebarToggle = document.getElementById('sidebarToggle');

    function syncSidebarToggleA11y() {
        if (!appShell || !sidebarToggle) return;
        const collapsed = appShell.classList.contains('sidebar-collapsed');
        sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Buka sidebar' : 'Tutup sidebar');
    }

    if (appShell && sidebarToggle) {
        syncSidebarToggleA11y();
        sidebarToggle.addEventListener('click', function () {
            const collapsed = appShell.classList.toggle('sidebar-collapsed');
            localStorage.setItem('bilas_sidebar_collapsed', collapsed ? '1' : '0');
            syncSidebarToggleA11y();
        });
    }

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    // Konfirmasi hapus data
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Kalkulasi estimasi biaya otomatis di form pesanan baru
    const layananSelect = document.getElementById('layanan_id');
    const kuantitasInput = document.getElementById('kuantitas');
    const satuanLabel = document.getElementById('satuan_label');
    const aturanLabel = document.getElementById('aturan_label');
    const outDasar = document.getElementById('est_dasar');
    const outTambahan = document.getElementById('est_tambahan');
    const outTotal = document.getElementById('est_total');
    const opsiCheckboxes = document.querySelectorAll('.opsi-checkbox');

    function hitungEstimasi() {
        if (!layananSelect || !kuantitasInput || !outTotal) return;

        const selected = layananSelect.options[layananSelect.selectedIndex];
        const harga = parseFloat(selected.dataset.harga || '0');
        const tipe = selected.dataset.tipe || 'kiloan';
        const satuan = selected.dataset.satuan || 'kg';
        const qtyRaw = parseFloat(kuantitasInput.value || '0');

        if (satuanLabel) satuanLabel.textContent = satuan;
        if (aturanLabel) {
            aturanLabel.textContent = tipe === 'kiloan'
                ? 'Pembulatan minimum 1 kg berlaku pada perhitungan akhir.'
                : 'Jumlah item dibulatkan ke atas per pcs.';
        }

        let qtyTagih = 0;
        if (qtyRaw > 0) {
            qtyTagih = tipe === 'kiloan' ? Math.max(1, qtyRaw) : Math.ceil(qtyRaw);
        }

        const hargaDasar = qtyTagih * harga;
        let biayaTambahan = 0;

        opsiCheckboxes.forEach(function (cb) {
            if (!cb.checked) return;
            const tipeBiaya = cb.dataset.tipe;
            const nilai = parseFloat(cb.dataset.nilai || '0');
            biayaTambahan += tipeBiaya === 'persentase' ? (hargaDasar * nilai / 100) : nilai;
        });

        outDasar.textContent = formatRupiah(hargaDasar);
        outTambahan.textContent = formatRupiah(biayaTambahan);
        outTotal.textContent = formatRupiah(hargaDasar + biayaTambahan);
    }

    if (layananSelect && kuantitasInput) {
        const draftKey = 'bilas_pesanan_draft';
        const addCustomerLink = document.getElementById('addCustomerFromOrder');
        const statusBayarSelect = document.getElementById('status_bayar');
        const catatanInput = document.getElementById('catatan');

        // Pulihkan isian pesanan sementara jika kembali dari tambah pelanggan baru
        const savedDraft = sessionStorage.getItem(draftKey);
        if (savedDraft) {
            try {
                const draft = JSON.parse(savedDraft);
                if (draft.layanan_id) layananSelect.value = draft.layanan_id;
                if (draft.kuantitas) kuantitasInput.value = draft.kuantitas;
                if (statusBayarSelect && draft.status_bayar) statusBayarSelect.value = draft.status_bayar;
                if (catatanInput && typeof draft.catatan === 'string') catatanInput.value = draft.catatan;
                if (Array.isArray(draft.opsi_ids)) {
                    opsiCheckboxes.forEach(function (cb) {
                        cb.checked = draft.opsi_ids.includes(cb.value);
                    });
                }
            } catch (_) {
                // Abaikan jika JSON tidak valid
            }
            sessionStorage.removeItem(draftKey);
        }

        if (addCustomerLink) {
            addCustomerLink.addEventListener('click', function () {
                const selectedOpsi = [];
                opsiCheckboxes.forEach(function (cb) {
                    if (cb.checked) selectedOpsi.push(cb.value);
                });
                sessionStorage.setItem(draftKey, JSON.stringify({
                    layanan_id: layananSelect.value,
                    kuantitas: kuantitasInput.value,
                    status_bayar: statusBayarSelect ? statusBayarSelect.value : '',
                    catatan: catatanInput ? catatanInput.value : '',
                    opsi_ids: selectedOpsi,
                }));
            });
        }

        layananSelect.addEventListener('change', hitungEstimasi);
        kuantitasInput.addEventListener('input', hitungEstimasi);
        opsiCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', hitungEstimasi);
        });
        hitungEstimasi();

        // Validasi inline kustom untuk form catat pesanan baru
        const orderCreateForm = document.getElementById('orderCreateForm');
        const pelangganSelect = document.getElementById('pelanggan_id');

        function setFieldError(el, message) {
            if (!el) return;
            const errorId = el.dataset.error || '';
            const errorEl = errorId ? document.getElementById(errorId) : null;
            const ids = (el.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter(function (id) { return id && id !== errorId; });

            if (message) {
                el.setAttribute('aria-invalid', 'true');
                if (errorEl) {
                    errorEl.textContent = message;
                    errorEl.hidden = false;
                    ids.push(errorId);
                }
            } else {
                el.setAttribute('aria-invalid', 'false');
                if (errorEl) {
                    errorEl.textContent = '';
                    errorEl.hidden = true;
                }
            }

            if (ids.length > 0) {
                el.setAttribute('aria-describedby', ids.join(' '));
            } else {
                el.removeAttribute('aria-describedby');
            }
        }

        function validatePelanggan() {
            if (!pelangganSelect) return true;
            if (pelangganSelect.value.trim() === '') {
                setFieldError(pelangganSelect, 'Silakan pilih pelanggan terlebih dahulu.');
                return false;
            }
            setFieldError(pelangganSelect, '');
            return true;
        }

        function validateKuantitas() {
            const raw = kuantitasInput.value.trim();
            if (raw === '') {
                setFieldError(kuantitasInput, 'Berat atau jumlah pakaian wajib diisi.');
                return false;
            }
            const val = parseFloat(raw);
            if (Number.isNaN(val) || val <= 0) {
                setFieldError(
                    kuantitasInput,
                    'Berat atau jumlah pakaian harus lebih dari 0 (minimal 0,1 kg / 1 pcs).'
                );
                return false;
            }
            setFieldError(kuantitasInput, '');
            return true;
        }

        if (pelangganSelect) {
            pelangganSelect.addEventListener('change', validatePelanggan);
            pelangganSelect.addEventListener('blur', function () {
                if (pelangganSelect.getAttribute('aria-invalid') === 'true') {
                    validatePelanggan();
                }
            });
        }

        kuantitasInput.addEventListener('blur', validateKuantitas);
        kuantitasInput.addEventListener('input', function () {
            if (kuantitasInput.getAttribute('aria-invalid') === 'true') {
                validateKuantitas();
            }
        });

        if (orderCreateForm) {
            orderCreateForm.addEventListener('submit', function (e) {
                const okPelanggan = validatePelanggan();
                const okKuantitas = validateKuantitas();

                if (!okPelanggan || !okKuantitas) {
                    e.preventDefault();
                    if (!okPelanggan && pelangganSelect) {
                        pelangganSelect.focus();
                    } else {
                        kuantitasInput.focus();
                    }
                }
            });
        }
    }

    // Render QR Code status pesanan pada halaman detail pesanan
    const qrBox = document.getElementById('orderQrBox');
    if (qrBox && typeof qrcode === 'function') {
        const qrUrl = qrBox.dataset.qrUrl || '';
        const qrCode = qrBox.dataset.qrCode || 'pesanan';
        if (qrUrl !== '') {
            const qr = qrcode(0, 'M');
            qr.addData(qrUrl);
            qr.make();

            const moduleCount = qr.getModuleCount();
            const cellSize = 6;
            const margin = 12;
            const size = moduleCount * cellSize + margin * 2;

            const canvas = document.createElement('canvas');
            canvas.width = size;
            canvas.height = size;
            canvas.setAttribute('role', 'img');
            canvas.setAttribute('aria-label', 'QR Code untuk melacak pesanan ' + qrCode);

            const ctx = canvas.getContext('2d');
            if (ctx) {
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.fillStyle = '#0f172a';

                for (let row = 0; row < moduleCount; row++) {
                    for (let col = 0; col < moduleCount; col++) {
                        if (qr.isDark(row, col)) {
                            ctx.fillRect(
                                margin + col * cellSize,
                                margin + row * cellSize,
                                cellSize,
                                cellSize
                            );
                        }
                    }
                }

                qrBox.appendChild(canvas);

                const downloadBtn = document.getElementById('downloadQrBtn');
                if (downloadBtn) {
                    downloadBtn.href = canvas.toDataURL('image/png');
                }
            }
        }

        const printBtn = document.getElementById('printQrBtn');
        if (printBtn) {
            printBtn.addEventListener('click', function () {
                window.print();
            });
        }
    }

    // Helper reusable untuk ekstraksi kode nota & kamera scanner QR Code
    function extractKodeFromQr(rawText) {
        const text = (rawText || '').trim();
        if (!text) return '';
        try {
            const parsed = new URL(text);
            const kodeParam = parsed.searchParams.get('kode');
            if (kodeParam) return kodeParam.trim();
        } catch (_) {
            // Bukan URL penuh, gunakan teks mentah sebagai kode nota
        }
        return text;
    }

    function initQrScanner(opts) {
        if (!opts.openBtn || !opts.area || !opts.video || typeof jsQR !== 'function') return;

        let activeStream = null;
        let scanFrameId = null;
        const scanCanvas = document.createElement('canvas');
        const scanCtx = scanCanvas.getContext('2d', { willReadFrequently: true });

        function stopScanner() {
            if (scanFrameId !== null) {
                cancelAnimationFrame(scanFrameId);
                scanFrameId = null;
            }
            if (activeStream) {
                activeStream.getTracks().forEach(function (track) {
                    track.stop();
                });
                activeStream = null;
            }
            opts.video.srcObject = null;
            opts.area.hidden = true;
            opts.openBtn.setAttribute('aria-expanded', 'false');
        }

        function scanLoop() {
            if (!scanCtx || !activeStream) return;
            if (opts.video.readyState === opts.video.HAVE_ENOUGH_DATA && opts.video.videoWidth > 0) {
                scanCanvas.width = opts.video.videoWidth;
                scanCanvas.height = opts.video.videoHeight;
                scanCtx.drawImage(opts.video, 0, 0, scanCanvas.width, scanCanvas.height);
                const imageData = scanCtx.getImageData(0, 0, scanCanvas.width, scanCanvas.height);
                const result = jsQR(imageData.data, imageData.width, imageData.height, {
                    inversionAttempts: 'dontInvert',
                });
                if (result) {
                    const kode = extractKodeFromQr(result.data);
                    if (kode) {
                        stopScanner();
                        opts.onDetected(kode);
                        return;
                    }
                }
            }
            scanFrameId = requestAnimationFrame(scanLoop);
        }

        opts.openBtn.addEventListener('click', async function () {
            if (!opts.area.hidden) {
                stopScanner();
                return;
            }

            opts.area.hidden = false;
            opts.openBtn.setAttribute('aria-expanded', 'true');
            if (opts.statusEl) opts.statusEl.textContent = 'Membuka kamera...';

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (opts.statusEl) {
                    opts.statusEl.textContent = 'Kamera tidak tersedia di browser/koneksi ini.';
                }
                return;
            }

            try {
                activeStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false,
                });
                opts.video.srcObject = activeStream;
                await opts.video.play();
                if (opts.statusEl) opts.statusEl.textContent = 'Mencari QR Code...';
                scanFrameId = requestAnimationFrame(scanLoop);
            } catch (_) {
                if (opts.statusEl) {
                    opts.statusEl.textContent = 'Izin kamera ditolak atau kamera tidak ditemukan.';
                }
            }
        });

        if (opts.closeBtn) {
            opts.closeBtn.addEventListener('click', stopScanner);
        }
    }

    // Scanner QR Code di halaman lacak pesanan publik
    const trackingForm = document.getElementById('trackingForm');
    const trackingKodeInput = document.getElementById('trackingKodeInput');
    if (trackingForm && trackingKodeInput) {
        initQrScanner({
            openBtn: document.getElementById('openQrScannerBtn'),
            closeBtn: document.getElementById('closeQrScannerBtn'),
            area: document.getElementById('qrScannerArea'),
            video: document.getElementById('qrVideo'),
            statusEl: document.getElementById('qrScannerStatus'),
            onDetected: function (kode) {
                window.location.href = '/lacak?kode=' + encodeURIComponent(kode) + '&from=scan';
            },
        });
    }
    // Polling otomatis di halaman admin: jika pelanggan scan QR di /lacak, arahkan admin ke detail pesanan
    if (appShell) {
        setInterval(async function () {
            if (document.visibilityState !== 'visible') return;
            try {
                const res = await fetch('/pesanan/scan-terbaru', { credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                if (data && data.found && data.redirect && window.location.pathname !== data.redirect) {
                    window.location.href = data.redirect;
                }
            } catch (_) {
                // Abaikan error jaringan sementara
            }
        }, 2000);
    }
})();