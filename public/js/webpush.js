/**
 * Web Push Notification Client Manager
 * Sistem Presensi Digital
 */

(function () {
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    const csrfToken = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    };

    window.WebPushManager = {
        isSupported: function () {
            return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        },

        getRegistration: async function () {
            if (!this.isSupported()) return null;
            return await navigator.serviceWorker.register('/sw.js');
        },

        getSubscription: async function () {
            const reg = await this.getRegistration();
            if (!reg) return null;
            return await reg.pushManager.getSubscription();
        },

        subscribe: async function () {
            if (!this.isSupported()) {
                throw new Error('Browser Anda tidak mendukung Web Push Notification.');
            }

            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                throw new Error('Izin notifikasi ditolak oleh pengguna pada browser.');
            }

            const reg = await this.getRegistration();
            if (!reg) throw new Error('Gagal mendaftarkan Service Worker.');

            // Ambil VAPID Public Key dari backend
            const keyRes = await fetch('/push-notification/vapid-key', {
                headers: { 'Accept': 'application/json' }
            });
            const keyData = await keyRes.json();
            if (!keyData.publicKey) {
                throw new Error('Kunci VAPID belum dikonfigurasi di server.');
            }

            const applicationServerKey = urlBase64ToUint8Array(keyData.publicKey);

            const subscription = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: applicationServerKey
            });

            const subJson = subscription.toJSON();

            // Simpan subscription ke server
            const saveRes = await fetch('/push-notification/subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                },
                body: JSON.stringify({
                    endpoint: subJson.endpoint,
                    keys: subJson.keys,
                    contentEncoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0]
                })
            });

            const saveData = await saveRes.json();
            if (!saveRes.ok || !saveData.success) {
                throw new Error(saveData.message || 'Gagal menyimpan langganan notifikasi ke server.');
            }

            return saveData;
        },

        unsubscribe: async function () {
            const sub = await this.getSubscription();
            if (sub) {
                const endpoint = sub.endpoint;
                await sub.unsubscribe();

                await fetch('/push-notification/unsubscribe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken()
                    },
                    body: JSON.stringify({ endpoint: endpoint })
                });
            }
            return true;
        },

        sendTest: async function () {
            const res = await fetch('/push-notification/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken()
                }
            });
            return await res.json();
        },

        initUI: async function () {
            const btnEnable = document.getElementById('btn-enable-push');
            const btnDisable = document.getElementById('btn-disable-push');
            const btnTest = document.getElementById('btn-test-push');
            const badge = document.getElementById('push-badge');
            const msg = document.getElementById('push-status-msg');

            if (!btnEnable) return;

            if (!this.isSupported()) {
                if (badge) {
                    badge.textContent = 'Tidak Didukung Browser';
                    badge.className = 'inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-600';
                }
                if (msg) {
                    msg.textContent = 'Perangkat / browser Anda saat ini tidak mendukung Web Push Notification.';
                }
                btnEnable.disabled = true;
                btnEnable.classList.add('opacity-50', 'cursor-not-allowed');
                return;
            }

            const updateState = async () => {
                const sub = await this.getSubscription();
                const isSubscribed = sub !== null && Notification.permission === 'granted';

                if (isSubscribed) {
                    if (badge) {
                        badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Notifikasi Aktif';
                        badge.className = 'inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
                    }
                    if (btnEnable) btnEnable.classList.add('hidden');
                    if (btnDisable) btnDisable.classList.remove('hidden');
                    if (btnTest) btnTest.classList.remove('hidden');
                    if (msg) msg.textContent = 'Perangkat ini siap menerima notifikasi instan langsung dari sistem.';
                } else {
                    if (badge) {
                        badge.textContent = 'Belum Aktif';
                        badge.className = 'inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700';
                    }
                    if (btnEnable) btnEnable.classList.remove('hidden');
                    if (btnDisable) btnDisable.classList.add('hidden');
                    if (btnTest) btnTest.classList.add('hidden');
                    if (msg) {
                        if (Notification.permission === 'denied') {
                            msg.textContent = 'Izin notifikasi diblokir di browser. Silakan izinkan notifikasi pada ikon gembok di sebelah alamat web.';
                            msg.className = 'text-[11px] text-rose-600 font-medium';
                        } else {
                            msg.textContent = 'Klik tombol di bawah untuk mengaktifkan notifikasi tanpa aplikasi tambahan.';
                            msg.className = 'text-[11px] text-slate-500';
                        }
                    }
                }
            };

            await updateState();

            btnEnable.addEventListener('click', async () => {
                btnEnable.disabled = true;
                const originalText = btnEnable.innerHTML;
                btnEnable.innerHTML = 'Memproses...';
                try {
                    await this.subscribe();
                    await updateState();
                    if (msg) {
                        msg.textContent = '✅ Notifikasi berhasil diaktifkan!';
                        msg.className = 'text-[11px] text-emerald-600 font-bold';
                    }
                } catch (err) {
                    alert('Gagal mengaktifkan notifikasi: ' + err.message);
                    await updateState();
                } finally {
                    btnEnable.disabled = false;
                    btnEnable.innerHTML = originalText;
                }
            });

            if (btnDisable) {
                btnDisable.addEventListener('click', async () => {
                    if (!confirm('Apakah Anda yakin ingin menonaktifkan notifikasi di perangkat ini?')) return;
                    btnDisable.disabled = true;
                    try {
                        await this.unsubscribe();
                        await updateState();
                    } catch (err) {
                        alert('Gagal menonaktifkan: ' + err.message);
                    } finally {
                        btnDisable.disabled = false;
                    }
                });
            }

            if (btnTest) {
                btnTest.addEventListener('click', async () => {
                    btnTest.disabled = true;
                    const orig = btnTest.innerHTML;
                    btnTest.innerHTML = 'Mengirim tes...';
                    try {
                        const res = await this.sendTest();
                        if (res.success) {
                            if (msg) {
                                msg.textContent = '🚀 Pesan tes telah dikirim! Cek status bar HP / layar notifikasi Anda.';
                                msg.className = 'text-[11px] text-emerald-600 font-bold';
                            }
                        } else {
                            alert(res.message || 'Gagal mengirim pesan tes.');
                        }
                    } catch (err) {
                        alert('Error saat mengirim tes: ' + err.message);
                    } finally {
                        btnTest.disabled = false;
                        btnTest.innerHTML = orig;
                    }
                });
            }
        },

        initToggleUI: async function () {
            const toggleBtn = document.getElementById('btn-toggle-push');
            if (!toggleBtn) return;

            const iconOff = document.getElementById('push-icon-off');
            const iconOn = document.getElementById('push-icon-on');
            const iconLoading = document.getElementById('push-icon-loading');

            const setLoading = (loading) => {
                if (iconLoading) iconLoading.classList.toggle('hidden', !loading);
                if (loading) {
                    if (iconOff) iconOff.classList.add('hidden');
                    if (iconOn) iconOn.classList.add('hidden');
                    toggleBtn.disabled = true;
                } else {
                    toggleBtn.disabled = false;
                }
            };

            const updateToggleState = async () => {
                if (!this.isSupported()) {
                    toggleBtn.title = 'Browser tidak mendukung notifikasi web push';
                    toggleBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    if (iconOff) iconOff.classList.remove('hidden');
                    if (iconOn) iconOn.classList.add('hidden');
                    if (iconLoading) iconLoading.classList.add('hidden');
                    return;
                }

                try {
                    const sub = await this.getSubscription();
                    const isSubscribed = sub !== null && Notification.permission === 'granted';

                    if (iconLoading) iconLoading.classList.add('hidden');

                    if (isSubscribed) {
                        if (iconOn) iconOn.classList.remove('hidden');
                        if (iconOff) iconOff.classList.add('hidden');
                        toggleBtn.title = 'Notifikasi Aktif (Klik untuk menonaktifkan)';
                        toggleBtn.setAttribute('data-subscribed', 'true');
                        toggleBtn.classList.add('border-amber-300', 'bg-amber-50/80', 'text-amber-600');
                        toggleBtn.classList.remove('border-slate-200/90', 'bg-white/90', 'text-slate-500');
                    } else {
                        if (iconOff) iconOff.classList.remove('hidden');
                        if (iconOn) iconOn.classList.add('hidden');
                        toggleBtn.title = 'Notifikasi Mati (Klik untuk mengaktifkan)';
                        toggleBtn.setAttribute('data-subscribed', 'false');
                        toggleBtn.classList.remove('border-amber-300', 'bg-amber-50/80', 'text-amber-600');
                        toggleBtn.classList.add('border-slate-200/90', 'bg-white/90', 'text-slate-500');
                    }
                } catch (e) {
                    console.debug('Error status notifikasi:', e);
                }
            };

            await updateToggleState();

            toggleBtn.addEventListener('click', async () => {
                if (!this.isSupported()) {
                    alert('Browser atau perangkat Anda tidak mendukung notifikasi web push.');
                    return;
                }

                const isSubscribed = toggleBtn.getAttribute('data-subscribed') === 'true';

                if (!isSubscribed) {
                    // Aktifkan notifikasi
                    setLoading(true);
                    try {
                        await this.subscribe();
                        await updateToggleState();
                        alert('✅ Notifikasi web berhasil diaktifkan di perangkat ini!');
                    } catch (err) {
                        alert('Gagal mengaktifkan notifikasi: ' + err.message);
                    } finally {
                        setLoading(false);
                        await updateToggleState();
                    }
                } else {
                    // Nonaktifkan notifikasi
                    if (!confirm('Apakah Anda ingin menonaktifkan notifikasi web di perangkat ini?')) {
                        return;
                    }
                    setLoading(true);
                    try {
                        await this.unsubscribe();
                        await updateToggleState();
                    } catch (err) {
                        alert('Gagal menonaktifkan notifikasi: ' + err.message);
                    } finally {
                        setLoading(false);
                        await updateToggleState();
                    }
                }
            });
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        if (window.WebPushManager) {
            window.WebPushManager.initUI();
            window.WebPushManager.initToggleUI();
        }
    });
})();
