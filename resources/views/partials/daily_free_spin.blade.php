@php
    $freeSpinEnabled = \App\Models\Setting::get('free_spin_enabled', '1');
    $isFreeSpinActive = filter_var($freeSpinEnabled, FILTER_VALIDATE_BOOLEAN) || $freeSpinEnabled === '1';
    $authPlayer = Auth::guard('player')->user() ?? Auth::user();
@endphp

@if($isFreeSpinActive && $authPlayer)
<!-- ========================================== -->
<!-- DAILY FREE SPIN FLOATING LOGO & WHEEL MODAL -->
<!-- ========================================== -->
<div id="dailyFreeSpinRoot" style="display:none; font-family:'Outfit', 'Plus Jakarta Sans', sans-serif;">
    <!-- 1. Floating Spin Logo Button: Positioned Directly Above Support Icon -->
    <button id="freeSpinTriggerBtn" type="button" onclick="openFreeSpinWheelModal()" style="display:none; position:fixed; bottom:132px; right:10px; z-index:90; width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg, #b91c1c 0%, #dc2626 50%, #991b1b 100%); border:2px solid #ffd700; box-shadow:0 4px 16px rgba(220,38,38,0.5), 0 0 12px rgba(245,158,11,0.5), inset 0 1px 2px rgba(255,255,255,0.5); cursor:pointer; align-items:center; justify-content:center; padding:0; outline:none; transition:transform 0.25s ease;" title="{{ session('locale', 'bn') === 'bn' ? 'দৈনিক ফ্রি স্পিন' : 'Daily Free Spin' }}">
        <svg viewBox="0 0 100 100" style="width:30px; height:30px; display:block;">
            <circle cx="50" cy="50" r="48" fill="#dc2626" stroke="#ffd700" stroke-width="3"/>
            <circle cx="50" cy="5" r="2.5" fill="#fef08a"/>
            <circle cx="82" cy="18" r="2.5" fill="#fef08a"/>
            <circle cx="95" cy="50" r="2.5" fill="#fef08a"/>
            <circle cx="82" cy="82" r="2.5" fill="#fef08a"/>
            <circle cx="50" cy="95" r="2.5" fill="#fef08a"/>
            <circle cx="18" cy="82" r="2.5" fill="#fef08a"/>
            <circle cx="5" cy="50" r="2.5" fill="#fef08a"/>
            <circle cx="18" cy="18" r="2.5" fill="#fef08a"/>
            <path d="M50 50 L50 9 A41 41 0 0 1 79 21 Z" fill="#0284c7" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L79 21 A41 41 0 0 1 91 50 Z" fill="#db2777" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L91 50 A41 41 0 0 1 79 79 Z" fill="#f97316" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L79 79 A41 41 0 0 1 50 91 Z" fill="#10b981" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L50 91 A41 41 0 0 1 21 79 Z" fill="#ef4444" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L21 79 A41 41 0 0 1 9 50 Z" fill="#84cc16" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L9 50 A41 41 0 0 1 21 21 Z" fill="#eab308" stroke="#fff" stroke-width="1"/>
            <path d="M50 50 L21 21 A41 41 0 0 1 50 9 Z" fill="#6366f1" stroke="#fff" stroke-width="1"/>
            <polygon points="50,15 44,28 56,28" fill="#ffd700" stroke="#b45309" stroke-width="1"/>
            <circle cx="50" cy="50" r="14" fill="#f59e0b" stroke="#fff" stroke-width="2"/>
            <circle cx="50" cy="50" r="8" fill="#d97706"/>
        </svg>
        <span style="position:absolute; top:-4px; right:-4px; background:linear-gradient(135deg, #ffd700, #ff8008); color:#000; font-size:8px; font-weight:900; border-radius:10px; padding:1px 4px; border:1.5px solid #0f172a; box-shadow:0 2px 6px rgba(0,0,0,0.6); letter-spacing:0.3px; line-height:1.1;">
            {{ session('locale', 'bn') === 'bn' ? 'ফ্রি' : 'FREE' }}
        </span>
    </button>

    <!-- 2. Interactive Spin Wheel Modal -->
    <div id="freeSpinModalBackdrop" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(2,6,23,0.88); backdrop-filter:blur(8px); display:flex; align-items:center; justify-content:center; padding:12px;">
        <div style="position:relative; width:100%; max-width:380px; background:linear-gradient(180deg, #0f172a, #020617); border:2px solid rgba(245,158,11,0.5); border-radius:24px; padding:22px 18px; box-shadow:0 25px 60px rgba(0,0,0,0.95), 0 0 35px rgba(245,158,11,0.25); text-align:center; overflow:hidden;">
            <!-- Close Modal -->
            <button type="button" id="freeSpinCloseModalBtn" onclick="closeFreeSpinWheelModal()" style="position:absolute; top:12px; right:12px; width:32px; height:32px; border-radius:50%; background:rgba(255,255,255,0.08); border:none; color:#aaa; font-size:15px; cursor:pointer;">
                ✕
            </button>

            <!-- Title -->
            <div id="bladeSpinBadge" style="display:inline-block; padding:3px 12px; background:rgba(245,158,11,0.15); border:1px solid rgba(245,158,11,0.4); border-radius:20px; color:#ffd700; font-size:11px; font-weight:800; text-transform:uppercase; margin-bottom:6px;">
                🎡 {{ session('locale', 'bn') === 'bn' ? 'দৈনিক ফ্রি স্পিন' : 'Daily Free Spin' }}
            </div>
            <h3 id="bladeSpinTitle" style="color:#fff; font-size:19px; font-weight:900; margin:0 0 4px;">
                {{ session('locale', 'bn') === 'bn' ? 'চাকা ঘুরিয়ে পুরস্কার জিতুন!' : 'Spin & Win Daily Rewards!' }}
            </h3>
            <p id="bladeSpinSubtitle" style="color:#94a3b8; font-size:11px; margin:0 0 12px;">
                {{ session('locale', 'bn') === 'bn' ? 'প্রতিদিন ১টি ফ্রি স্পিন পাওয়া যায়।' : '1 free spin available every calendar day.' }}
            </p>

            <!-- Live Countdown Card When Already Claimed -->
            <div id="bladeSpinCountdownCard" style="display:none; margin:8px 0 12px 0; padding:10px 12px; background:linear-gradient(135deg, rgba(245,158,11,0.12) 0%, rgba(220,38,38,0.15) 100%); border:1.5px solid rgba(245,158,11,0.45); border-radius:16px; box-shadow:0 4px 16px rgba(0,0,0,0.4); text-align:center;">
                <div style="font-size:11px; color:#cbd5e1; margin-bottom:6px; font-weight:600;">
                    {{ session('locale', 'bn') === 'bn' ? 'পরবর্তী স্পিন আনলক হতে বাকি:' : 'Next spin unlocks in:' }}
                </div>
                <div style="display:flex; align-items:center; justify-content:center; gap:8px;">
                    <div style="background:#090d16; padding:5px 8px; border-radius:8px; border:1px solid rgba(245,158,11,0.35); min-width:44px;">
                        <div id="bladeCdHours" style="font-size:17px; font-weight:900; color:#ffd700; font-family:monospace; line-height:1;">00</div>
                        <div style="font-size:8.5px; color:#94a3b8; font-weight:700; margin-top:2px; text-transform:uppercase;">{{ session('locale', 'bn') === 'bn' ? 'ঘণ্টা' : 'Hrs' }}</div>
                    </div>
                    <span style="font-size:15px; font-weight:900; color:#f59e0b;">:</span>
                    <div style="background:#090d16; padding:5px 8px; border-radius:8px; border:1px solid rgba(245,158,11,0.35); min-width:44px;">
                        <div id="bladeCdMinutes" style="font-size:17px; font-weight:900; color:#ffd700; font-family:monospace; line-height:1;">00</div>
                        <div style="font-size:8.5px; color:#94a3b8; font-weight:700; margin-top:2px; text-transform:uppercase;">{{ session('locale', 'bn') === 'bn' ? 'মিনিট' : 'Min' }}</div>
                    </div>
                    <span style="font-size:15px; font-weight:900; color:#f59e0b;">:</span>
                    <div style="background:#090d16; padding:5px 8px; border-radius:8px; border:1px solid rgba(245,158,11,0.35); min-width:44px;">
                        <div id="bladeCdSeconds" style="font-size:17px; font-weight:900; color:#f97316; font-family:monospace; line-height:1;">00</div>
                        <div style="font-size:8.5px; color:#94a3b8; font-weight:700; margin-top:2px; text-transform:uppercase;">{{ session('locale', 'bn') === 'bn' ? 'সেকেন্ড' : 'Sec' }}</div>
                    </div>
                </div>
            </div>

            <!-- Wheel Canvas Container -->
            <div style="position:relative; width:290px; height:290px; margin:0 auto;">
                <!-- Pointer Indicator at Top (12 o'clock) -->
                <div style="position:absolute; top:-6px; left:50%; transform:translateX(-50%); z-index:20; filter:drop-shadow(0 4px 8px rgba(0,0,0,0.9));">
                    <svg width="32" height="38" viewBox="0 0 30 36" fill="none">
                        <path d="M15 34L3 8C1.5 5 3.5 2 6.5 2H23.5C26.5 2 28.5 5 27 8L15 34Z" fill="#ffd700" stroke="#ffffff" stroke-width="2"/>
                        <circle cx="15" cy="11" r="4" fill="#ffffff"/>
                    </svg>
                </div>

                <canvas id="bladeFreeSpinCanvas" width="290" height="290" style="border-radius:50%; box-shadow:0 0 35px rgba(220,38,38,0.4), 0 0 15px rgba(245,158,11,0.3); display:block;"></canvas>

                <!-- Center 3D SPIN Button Hub -->
                <button type="button" id="bladeSpinCenterBtn" onclick="executeBladeFreeSpin()" style="position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); z-index:15; width:64px; height:64px; border-radius:50%; background:linear-gradient(135deg, #ffd700 0%, #f59e0b 50%, #d97706 100%); color:#000; font-weight:900; border:3px solid #fff; box-shadow:0 0 25px rgba(245,158,11,0.85); cursor:pointer; display:flex; flex-direction:column; align-items:center; justify-content:center; text-transform:uppercase; font-size:11px;">
                    <span id="bladeSpinBtnText" style="font-weight:900; line-height:1.1;">SPIN</span>
                </button>
            </div>

            <div style="margin-top:12px; font-size:10.5px; color:#64748b;">
                🛡️ {{ session('locale', 'bn') === 'bn' ? '১০০% সুরক্ষিত ও ফেয়ার র্যান্ডম অ্যালগরিদম' : '100% Provably Fair & Cryptographically Verified' }}
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const isBn = "{{ session('locale', 'bn') }}" === 'bn';
    let spinEligibility = false;
    let hasDeposited = true;
    let isAlreadySpun = false;
    let nextAvailableAt = null;
    let spinRewards = [];
    let isSpinning = false;
    let currentAngle = 0;
    let countdownInterval = null;

    const segmentColors = ['#0284c7', '#db2777', '#f97316', '#10b981', '#ef4444', '#84cc16', '#eab308', '#6366f1'];

    function updateBladeCountdown() {
        let target = nextAvailableAt ? new Date(nextAvailableAt).getTime() : null;
        if (!target || isNaN(target)) {
            const now = new Date();
            const tomorrow = new Date(now);
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(0, 0, 0, 0);
            target = tomorrow.getTime();
        }
        const diff = target - Date.now();
        if (diff <= 0) {
            const hEl = document.getElementById('bladeCdHours');
            const mEl = document.getElementById('bladeCdMinutes');
            const sEl = document.getElementById('bladeCdSeconds');
            if (hEl) hEl.innerText = '00';
            if (mEl) mEl.innerText = '00';
            if (sEl) sEl.innerText = '00';
            return;
        }
        const h = Math.floor(diff / (1000 * 60 * 60));
        const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const s = Math.floor((diff % (1000 * 60)) / 1000);

        const pad = (n) => String(n).padStart(2, '0');
        const hEl = document.getElementById('bladeCdHours');
        const mEl = document.getElementById('bladeCdMinutes');
        const sEl = document.getElementById('bladeCdSeconds');
        if (hEl) hEl.innerText = pad(h);
        if (mEl) mEl.innerText = pad(m);
        if (sEl) sEl.innerText = pad(s);

        const centerBtnText = document.getElementById('bladeSpinBtnText');
        if (isAlreadySpun && centerBtnText) {
            centerBtnText.innerHTML = `<span style="font-size:11px; line-height:1;">🔒</span><span style="font-size:9px; font-family:monospace; color:#ffd700; line-height:1; margin-top:2px;">${pad(h)}h ${pad(m)}m</span><span style="font-size:7px; color:#94a3b8; line-height:1; margin-top:2px;">${isBn ? 'অপেক্ষা' : 'WAIT'}</span>`;
        }
    }

    function startBladeCountdown() {
        if (countdownInterval) clearInterval(countdownInterval);
        updateBladeCountdown();
        countdownInterval = setInterval(updateBladeCountdown, 1000);
    }

    function applyAlreadySpunUI() {
        const cdCard = document.getElementById('bladeSpinCountdownCard');
        if (cdCard) cdCard.style.display = 'block';

        const badge = document.getElementById('bladeSpinBadge');
        if (badge) badge.innerHTML = `⏳ ${isBn ? 'স্পিন সম্পন্ন' : 'SPIN CLAIMED'}`;

        const title = document.getElementById('bladeSpinTitle');
        if (title) title.innerText = isBn ? 'আজকের স্পিন সম্পন্ন হয়েছে' : 'Today\'s Spin Claimed';

        const sub = document.getElementById('bladeSpinSubtitle');
        if (sub) sub.innerText = isBn ? 'প্রতিদিন ১টি ফ্রি স্পিন পাওয়া যায়। পরবর্তী স্পিনের জন্য অপেক্ষা করুন।' : '1 free spin per day. Please wait for your next spin.';

        const btn = document.getElementById('bladeSpinCenterBtn');
        if (btn) {
            btn.style.background = 'linear-gradient(135deg, #334155 0%, #1e293b 50%, #0f172a 100%)';
            btn.style.border = '3px solid #f59e0b';
            btn.style.boxShadow = '0 0 20px rgba(245, 158, 11, 0.4)';
        }

        startBladeCountdown();
    }

    window.initDailyFreeSpin = async function() {
        try {
            const res = await fetch('/api/player/free-spin/status', {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const json = await res.json();
            if (json.success && json.data) {
                const data = json.data;
                const isEnabled = Boolean(data.enabled);
                isAlreadySpun = (data.reason === 'already_spun_today');
                nextAvailableAt = data.next_available_at || null;
                spinEligibility = Boolean(data.can_spin || data.eligible);
                hasDeposited = Boolean(data.has_deposited !== false);
                spinRewards = data.rewards || [];

                const root = document.getElementById('dailyFreeSpinRoot');
                if (root) root.style.display = 'block';

                // Always display floating trigger button regardless of spin state!
                if (isEnabled) {
                    const trigger = document.getElementById('freeSpinTriggerBtn');
                    if (trigger) trigger.style.display = 'flex';
                    drawBladeWheel(0);
                }
            }
        } catch(e) {
            console.warn('Free spin init error:', e);
        }
    };

    window.openFreeSpinWheelModal = function() {
        const modal = document.getElementById('freeSpinModalBackdrop');
        if (modal) {
            modal.style.display = 'flex';
            drawBladeWheel(currentAngle);
            if (isAlreadySpun) {
                applyAlreadySpunUI();
            }
        }
    };

    window.closeFreeSpinWheelModal = function() {
        if (isSpinning) return;
        const modal = document.getElementById('freeSpinModalBackdrop');
        if (modal) modal.style.display = 'none';
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
    };

    function drawBladeWheel(angle) {
        const canvas = document.getElementById('bladeFreeSpinCanvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const total = spinRewards.length || 8;
        const arc = (2 * Math.PI) / total;
        const radius = canvas.width / 2 - 12;
        const cx = canvas.width / 2;
        const cy = canvas.height / 2;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(angle);

        // 1. Red Outer Rim
        ctx.beginPath();
        ctx.arc(0, 0, radius + 8, 0, 2 * Math.PI);
        ctx.fillStyle = '#dc2626';
        ctx.fill();
        ctx.lineWidth = 4;
        ctx.strokeStyle = '#ffd700';
        ctx.stroke();

        // 2. Golden Studs
        for (let s = 0; s < 16; s++) {
            const studAngle = (s * 2 * Math.PI) / 16;
            const studX = (radius + 4) * Math.cos(studAngle);
            const studY = (radius + 4) * Math.sin(studAngle);
            ctx.beginPath();
            ctx.arc(studX, studY, 2.5, 0, 2 * Math.PI);
            ctx.fillStyle = '#fef08a';
            ctx.fill();
            ctx.lineWidth = 1;
            ctx.strokeStyle = '#b45309';
            ctx.stroke();
        }

        // 3. Segments
        for (let i = 0; i < total; i++) {
            const seg = spinRewards[i] || { label: 'Prize ' + (i+1), bg_color: segmentColors[i % segmentColors.length] };
            const a = i * arc;

            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.arc(0, 0, radius, a, a + arc);
            ctx.closePath();

            ctx.fillStyle = seg.bg_color || segmentColors[i % segmentColors.length];
            ctx.fill();

            ctx.lineWidth = 1.5;
            ctx.strokeStyle = '#ffffff';
            ctx.stroke();

            // Label
            ctx.save();
            ctx.rotate(a + arc / 2);
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = seg.text_color || '#ffffff';
            ctx.font = 'bold 12px sans-serif';
            ctx.shadowColor = 'rgba(0,0,0,0.9)';
            ctx.shadowBlur = 4;
            ctx.fillText(seg.label, radius - 18, 0);
            ctx.restore();
        }

        // 4. Center Gold Hub
        const goldGrad = ctx.createRadialGradient(0, -5, 3, 0, 0, 36);
        goldGrad.addColorStop(0, '#fef08a');
        goldGrad.addColorStop(0.4, '#f59e0b');
        goldGrad.addColorStop(1, '#78350f');

        ctx.beginPath();
        ctx.arc(0, 0, 36, 0, 2 * Math.PI);
        ctx.fillStyle = goldGrad;
        ctx.fill();
        ctx.lineWidth = 3;
        ctx.strokeStyle = '#ffffff';
        ctx.stroke();

        ctx.restore();
    }

    window.executeBladeFreeSpin = async function() {
        if (isSpinning) return;

        // If already spun, show countdown alert
        if (isAlreadySpun) {
            if (typeof Swal !== 'undefined') {
                const h = document.getElementById('bladeCdHours')?.innerText || '00';
                const m = document.getElementById('bladeCdMinutes')?.innerText || '00';
                const s = document.getElementById('bladeCdSeconds')?.innerText || '00';
                Swal.fire({
                    title: isBn ? '⏳ আজকের স্পিন সম্পন্ন হয়েছে' : '⏳ Today\'s Spin Claimed',
                    html: `
                        <div style="font-size:14px; color:#cbd5e1; margin-bottom:12px;">
                            ${isBn ? 'আপনি আজকের দৈনিক ফ্রি স্পিনটি ইতিমধ্যে গ্রহণ করেছেন।' : 'You have already claimed today\'s daily free spin.'}
                        </div>
                        <div style="margin:12px 0; padding:12px; background:rgba(245,158,11,0.12); border:1.5px solid rgba(245,158,11,0.35); border-radius:14px; text-align:center;">
                            <div style="font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase;">${isBn ? 'পরবর্তী স্পিন আনলক হতে বাকি' : 'Next Spin Unlocks In'}</div>
                            <div style="font-size:24px; font-weight:900; color:#ffd700; font-family:monospace; margin-top:4px;">${h}:${m}:${s}</div>
                        </div>
                        <div style="font-size:11px; color:#94a3b8;">${isBn ? 'প্রতিদিন রাত ১২:০০ টায় আপনার নতুন স্পিন আনলক হবে।' : 'New spin unlocks daily at midnight.'}</div>
                    `,
                    icon: 'info',
                    confirmButtonColor: '#f59e0b',
                    confirmButtonText: isBn ? 'ঠিক আছে' : 'OK',
                    background: 'linear-gradient(180deg, #0f172a 0%, #020617 100%)',
                    color: '#ffffff',
                });
            } else {
                alert(isBn ? 'আপনি আজকের দৈনিক ফ্রি স্পিনটি ইতিমধ্যে গ্রহণ করেছেন।' : 'You have already claimed today\'s daily free spin.');
            }
            return;
        }

        // Zero deposit guard
        if (!hasDeposited || !spinEligibility) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '🔒 ডিপোজিট প্রয়োজন',
                    text: 'ফ্রি স্পিন সুবিধাটি উপভোগ করতে অনুগ্রহ করে প্রথমে ডিপোজিট সম্পন্ন করুন।',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ডিপোজিট করুন',
                    cancelButtonText: 'পরে',
                    confirmButtonColor: '#f59e0b',
                }).then((r) => {
                    if (r.isConfirmed) {
                        window.location.href = '/deposit';
                    }
                });
            } else {
                alert('ফ্রি স্পিন সুবিধাটি উপভোগ করতে অনুগ্রহ করে প্রথমে ডিপোজিট সম্পন্ন করুন।');
            }
            return;
        }
        isSpinning = true;
        const btnText = document.getElementById('bladeSpinBtnText');
        if (btnText) btnText.innerText = '...';

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        try {
            const res = await fetch('/api/player/free-spin/spin', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf || '',
                }
            });
            const data = await res.json();

            if (!data || !data.success) {
                isSpinning = false;
                if (btnText) btnText.innerText = 'SPIN';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Spin Failed', text: data?.message || 'Error processing spin' });
                } else {
                    alert(data?.message || 'Error processing spin');
                }
                return;
            }

            const winIndex = data.reward_index ?? 0;
            const total = spinRewards.length || 8;
            const arc = (2 * Math.PI) / total;
            const pointer = (3 * Math.PI) / 2;
            const targetCenter = winIndex * arc + arc / 2;

            let delta = (pointer - targetCenter) - (currentAngle % (2 * Math.PI));
            while (delta < 0) delta += 2 * Math.PI;

            const totalAngle = delta + 6 * (2 * Math.PI);
            const duration = 5000;
            const start = performance.now();
            const startAngle = currentAngle;

            function animate(now) {
                const elapsed = now - start;
                const p = Math.min(1, elapsed / duration);
                const eased = 1 - Math.pow(1 - p, 4);
                currentAngle = startAngle + totalAngle * eased;
                drawBladeWheel(currentAngle);

                if (p < 1) {
                    requestAnimationFrame(animate);
                } else {
                    isSpinning = false;
                    spinEligibility = false;
                    isAlreadySpun = true;
                    if (data.next_available_at) {
                        nextAvailableAt = data.next_available_at;
                    }
                    applyAlreadySpunUI();

                    closeFreeSpinWheelModal();

                    if (typeof Swal !== 'undefined') {
                        let htmlContent = `<div style="font-size:14px; color:#cbd5e1; margin-top:8px;">${data.message}</div>`;
                        if (data.reward_type === 'balance' && data.reward_amount > 0) {
                            htmlContent += `<div style="margin:16px 0; padding:14px; background:rgba(16,185,129,0.12); border:1.5px solid rgba(16,185,129,0.35); border-radius:16px; text-align:center;"><div style="font-size:12px; color:#10b981; font-weight:700;">মূল ব্যালেন্সে যোগ করা হয়েছে</div><div style="font-size:28px; font-weight:900; color:#10b981; margin:4px 0;">৳ ${Number(data.reward_amount).toFixed(2)}</div></div>`;
                        } else if (data.reward_type === 'coupon' && data.voucher_code) {
                            htmlContent += `<div style="margin:16px 0; padding:14px; background:rgba(168,85,247,0.12); border:1.5px solid rgba(168,85,247,0.35); border-radius:16px; text-align:center;"><div style="font-size:12px; color:#c084fc; font-weight:700;">আপনার ভাউচার কোড</div><div style="font-family:monospace; font-size:20px; font-weight:900; color:#ffd700; margin:8px 0; padding:6px 12px; background:#070b18; border-radius:8px;">${data.voucher_code}</div></div>`;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: '🎉 অভিনন্দন!',
                            html: htmlContent,
                            background: 'linear-gradient(180deg, #0f172a 0%, #020617 100%)',
                            color: '#ffffff',
                            confirmButtonColor: '#f59e0b',
                            confirmButtonText: 'ঠিক আছে'
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        alert(data.message);
                        window.location.reload();
                    }
                }
            }
            requestAnimationFrame(animate);
        } catch(err) {
            isSpinning = false;
            if (btnText) btnText.innerText = 'SPIN';
            alert('Spin error: ' + err.message);
        }
    };

    document.addEventListener('DOMContentLoaded', initDailyFreeSpin);
})();
</script>
@endif
