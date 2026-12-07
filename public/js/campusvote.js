(() => {
    const STORAGE_KEY = 'campusvote_sound_enabled';
    let audioCtx = null;
    let clickNoiseBuffer = null;
    let lastSoundAt = 0;

    const isSoundEnabled = () => {
        try {
            return localStorage.getItem(STORAGE_KEY) === '1';
        } catch {
            return false;
        }
    };

    const setSoundEnabled = (enabled) => {
        try {
            localStorage.setItem(STORAGE_KEY, enabled ? '1' : '0');
        } catch {
        }
        document.querySelectorAll('[data-sound-toggle]').forEach((btn) => {
            btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            const label = btn.querySelector('[data-sound-label]');
            if (label) {
                label.textContent = enabled ? 'Sound: On' : 'Sound: Off';
            }
        });
    };

    const ensureNoiseBuffer = (ctx) => {
        if (clickNoiseBuffer && clickNoiseBuffer.sampleRate === ctx.sampleRate) {
            return clickNoiseBuffer;
        }
        const length = Math.max(1, Math.floor(ctx.sampleRate * 0.01));
        const buffer = ctx.createBuffer(1, length, ctx.sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < length; i++) {
            const env = Math.pow(1 - i / length, 2.5);
            data[i] = (Math.random() * 2 - 1) * env;
        }
        clickNoiseBuffer = buffer;
        return buffer;
    };

    const playClickSound = () => {
        if (!isSoundEnabled()) {
            return;
        }

        const nowMs = Date.now();
        if (nowMs - lastSoundAt < 65) {
            return;
        }
        lastSoundAt = nowMs;

        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            return;
        }

        try {
            if (!audioCtx) {
                audioCtx = new AudioContextClass();
            }
            if (audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }

            const now = audioCtx.currentTime;

            const noise = audioCtx.createBufferSource();
            noise.buffer = ensureNoiseBuffer(audioCtx);
            const bandpass = audioCtx.createBiquadFilter();
            bandpass.type = 'bandpass';
            bandpass.frequency.setValueAtTime(2200, now);
            bandpass.Q.setValueAtTime(1.5, now);

            const noiseGain = audioCtx.createGain();
            noiseGain.gain.setValueAtTime(0.085, now);
            noiseGain.gain.exponentialRampToValueAtTime(0.0001, now + 0.009);

            noise.connect(bandpass);
            bandpass.connect(noiseGain);
            noiseGain.connect(audioCtx.destination);
            noise.start(now);

            const bodyOsc = audioCtx.createOscillator();
            const bodyGain = audioCtx.createGain();
            bodyOsc.type = 'sine';
            bodyOsc.frequency.setValueAtTime(160, now);
            bodyOsc.frequency.exponentialRampToValueAtTime(75, now + 0.005);

            bodyGain.gain.setValueAtTime(0.035, now);
            bodyGain.gain.exponentialRampToValueAtTime(0.0001, now + 0.006);

            bodyOsc.connect(bodyGain);
            bodyGain.connect(audioCtx.destination);
            bodyOsc.start(now);
            bodyOsc.stop(now + 0.007);
        } catch {
        }
    };

    setSoundEnabled(isSoundEnabled());

    document.querySelectorAll('[data-sound-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = !isSoundEnabled();
            setSoundEnabled(next);
            if (next) {
                playClickSound();
            }
        });
    });

    const pressableSelector = '.btn:not(:disabled), .nav-pill';

    document.addEventListener('pointerdown', (e) => {
        const el = e.target.closest(pressableSelector);
        if (el) {
            el.classList.add('is-pressed');
        }
    });

    const clearPressed = () => {
        document.querySelectorAll('.is-pressed').forEach((el) => el.classList.remove('is-pressed'));
    };

    document.addEventListener('pointerup', clearPressed);
    document.addEventListener('pointercancel', clearPressed);
    document.addEventListener('pointerleave', clearPressed);
    window.addEventListener('blur', clearPressed);

    document.addEventListener('keydown', (e) => {
        if (e.key !== ' ' && e.key !== 'Enter') {
            return;
        }
        const el = document.activeElement?.closest?.(pressableSelector);
        if (el) {
            el.classList.add('is-pressed');
        }
    });

    document.addEventListener('keyup', (e) => {
        if (e.key === ' ' || e.key === 'Enter') {
            clearPressed();
        }
    });

    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-sound-toggle]');
        if (toggle) {
            return;
        }
        const el = e.target.closest('.btn:not(:disabled), .nav-pill, .ballot-option');
        if (el) {
            playClickSound();
        }
    });

    const mobileBtn = document.querySelector('[data-mobile-menu-btn]');
    const mobileDrawer = document.querySelector('[data-mobile-drawer]');
    if (mobileBtn && mobileDrawer) {
        mobileBtn.addEventListener('click', () => {
            const open = mobileDrawer.classList.toggle('open');
            mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mobileDrawer.classList.contains('open')) {
                mobileDrawer.classList.remove('open');
                mobileBtn.setAttribute('aria-expanded', 'false');
                mobileBtn.focus();
            }
        });
    }

    const modal = document.getElementById('cv-confirm-modal');
    if (modal) {
        const titleEl = modal.querySelector('[data-modal-title]');
        const bodyEl = modal.querySelector('[data-modal-body]');
        const confirmBtn = modal.querySelector('[data-modal-confirm]');
        const cancelBtn = modal.querySelector('[data-modal-cancel]');
        let pendingCallback = null;

        const closeModal = () => {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            pendingCallback = null;
        };

        const openModal = ({ title, body, confirmLabel, onConfirm }) => {
            titleEl.textContent = title || 'Confirm Action';
            bodyEl.textContent = body || 'Are you sure you want to proceed?';
            confirmBtn.textContent = confirmLabel || 'Confirm';
            pendingCallback = onConfirm;
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            confirmBtn.focus();
        };

        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                closeModal();
            }
        });

        confirmBtn.addEventListener('click', () => {
            const cb = pendingCallback;
            closeModal();
            if (typeof cb === 'function') {
                cb();
            }
        });

        document.querySelectorAll('form[data-confirm-body]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === '1') {
                    return;
                }
                e.preventDefault();
                openModal({
                    title: form.dataset.confirmTitle || 'Confirm Action',
                    body: form.dataset.confirmBody,
                    confirmLabel: form.dataset.confirmLabel || 'Proceed',
                    onConfirm: () => {
                        form.dataset.confirmed = '1';
                        form.submit();
                    },
                });
            });
        });

        const ballotForm = document.querySelector('form[data-ballot-form]');
        const reviewBtn = document.querySelector('[data-ballot-review]');
        const reviewError = document.querySelector('[data-ballot-client-error]');
        if (ballotForm && reviewBtn) {
            reviewBtn.addEventListener('click', () => {
                const selected = ballotForm.querySelector('input[name="candidate_id"]:checked');
                if (!selected) {
                    if (reviewError) {
                        reviewError.textContent = 'Please select a candidate before reviewing your ballot.';
                        reviewError.hidden = false;
                    }
                    return;
                }
                if (reviewError) {
                    reviewError.hidden = true;
                }
                const candidateName = selected.dataset.candidateName || 'Selected Candidate';
                openModal({
                    title: 'Confirm Final Ballot',
                    body: `You selected: ${candidateName}. Once submitted, your vote cannot be changed or resubmitted.`,
                    confirmLabel: 'Submit Final Vote',
                    onConfirm: () => {
                        reviewBtn.disabled = true;
                        reviewBtn.setAttribute('aria-busy', 'true');
                        ballotForm.submit();
                    },
                });
            });
        }
    }

    document.querySelectorAll('form[data-loading-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.setAttribute('aria-busy', 'true');
            }
        });
    });

    document.querySelectorAll('[data-print-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.print();
        });
    });

    const clockTimeEl = document.querySelector('[data-clock-time]');
    const clockDateEl = document.querySelector('[data-clock-date]');
    if (clockTimeEl && clockDateEl) {
        const timeFormatter = new Intl.DateTimeFormat('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
        });
        const dateFormatter = new Intl.DateTimeFormat('en-IN', {
            timeZone: 'Asia/Kolkata',
            weekday: 'short',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
        const isoPartsFormatter = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Kolkata',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        });

        const updateClock = () => {
            const now = new Date();
            const parts = {};
            for (const part of isoPartsFormatter.formatToParts(now)) {
                if (part.type !== 'literal') {
                    parts[part.type] = part.value;
                }
            }
            const isoDate = `${parts.year}-${parts.month}-${parts.day}`;
            const isoDateTime = `${isoDate}T${parts.hour}:${parts.minute}:${parts.second}+05:30`;

            clockTimeEl.textContent = timeFormatter.format(now).toUpperCase();
            clockTimeEl.setAttribute('datetime', isoDateTime);
            clockDateEl.textContent = dateFormatter.format(now);
            clockDateEl.setAttribute('datetime', isoDate);
        };

        updateClock();
        window.setInterval(updateClock, 1000);
    }
})();
