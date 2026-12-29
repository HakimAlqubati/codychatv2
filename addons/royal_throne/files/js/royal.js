
        let vaultCardsOpen = false;
        function toggleVaultCards() {
            vaultCardsOpen = !vaultCardsOpen;
            const collapse = document.getElementById('vault-cards-collapse');
            const btn = document.getElementById('vault-toggle-btn');
            const label = document.getElementById('vault-toggle-label');
            const icon = document.getElementById('vault-toggle-icon');
            if (!collapse || !btn || !label || !icon) return;
            collapse.classList.toggle('is-open', vaultCardsOpen);
            btn.setAttribute('aria-expanded', String(vaultCardsOpen));
            label.textContent = vaultCardsOpen ? 'اضغط لإغلاق أوامر الخزينة' : 'اضغط لفتح أوامر الخزينة';
            icon.style.transform = vaultCardsOpen ? 'rotate(180deg)' : 'rotate(0deg)';
        }

        let rankCardExpanded = false;
        let rankAutoCollapseTimer = null;

        function setRankCardState(expanded) {
            rankCardExpanded = expanded;
            const scroller = document.getElementById('rank-rules-scroll');
            const badge = document.getElementById('rank-expand-badge');
            const hint = document.getElementById('rank-rules-hint');
            if (!scroller || !badge || !hint) return;
            scroller.classList.toggle('is-expanded', expanded);
            badge.textContent = expanded ? 'طي' : 'فتح';
            hint.textContent = expanded
                ? 'تم فتح جميع الطرق — اضغط أو اخرج من البطاقة للطي'
                : 'تظهر بطاقة واحدة — مرّر لاستعراض الطرق أو اضغط للفتح';
        }

        function handleRankCardClick(event) {
            if (event.target.closest('.rank-rules-scroll') && !rankCardExpanded) {
                setRankCardState(true);
                return;
            }
            setRankCardState(!rankCardExpanded);
            clearTimeout(rankAutoCollapseTimer);
            if (rankCardExpanded) {
                rankAutoCollapseTimer = setTimeout(() => collapseRankCard(), 9000);
            }
        }

        function handleRankScroll() {
            const scroller = document.getElementById('rank-rules-scroll');
            if (!scroller || !rankCardExpanded) return;
            if (scroller.scrollTop <= 2) {
                collapseRankCard();
            }
        }

        function collapseRankCard() {
            clearTimeout(rankAutoCollapseTimer);
            const scroller = document.getElementById('rank-rules-scroll');
            if (scroller) scroller.scrollTop = 0;
            setRankCardState(false);
        }

        function getCrownSVG(fill = '#C59B27', stroke = '#8C6B10', size = 'w-3.5 h-3.5') {
            return `<svg class="${size} shrink-0" viewBox="0 0 24 24" fill="none"><path d="M2.5 17.8L4.2 7.2L8.8 11.4L12 4.6L15.2 11.4L19.8 7.2L21.5 17.8H2.5Z" fill="${fill}" stroke="${stroke}" stroke-width="1.2"/><rect x="2.5" y="17.8" width="19" height="2.2" rx="1.1" fill="${stroke}"/></svg>`;
        }

        function getFishSVG(color = '#0F766E', fin = '#5EEAD4', size = 34) {
            return `<svg width="${size}" height="${Math.round(size * 0.56)}" viewBox="0 0 64 36" fill="none">
                <path d="M6 18 L18 7 L15 18 L18 29 Z" fill="${fin}"/>
                <path d="M16 18 C24 5, 44 5, 58 18 C44 31, 24 31, 16 18 Z" fill="${color}"/>
                <path d="M30 11 L36 3 L42 12 Z" fill="${fin}"/>
                <circle cx="48" cy="15" r="2.6" fill="#FFFFFF"/>
                <circle cx="49" cy="15" r="1.2" fill="#0F172A"/>
            </svg>`;
        }

        function getKingdomCastleSVG(theme, heightClass = 'w-full h-full') {
            const fill = theme.castleFill || '#0F172A';
            const glow = theme.castleAccent || theme.accent || '#C084FC';
            const arch = theme.castleArch || theme.driftPrimary || '#FFFFFF';

            switch (theme.castleStyle) {
                case 'horror':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,126 L42,126 L42,90 L68,90 L68,62 L85,32 L102,62 L102,90 L124,90 L124,142 L175,142 L175,78 L200,42 L225,78 L225,134 L330,134 L330,102 L352,102 L352,66 L375,24 L398,66 L398,102 L420,102 L420,144 L525,144 L525,86 L555,48 L585,86 L585,122 L680,122 L680,74 L708,36 L736,74 L736,134 L860,134 L860,92 L888,58 L916,92 L916,140 L1030,140 L1030,82 L1062,40 L1094,82 L1094,122 L1200,122 L1200,220 Z" fill="${fill}"/>
                        <rect class="horror-window" x="191" y="92" width="18" height="26" rx="4" fill="#FDE047" style="animation-delay:0.1s"/>
                        <rect class="horror-window" x="366" y="84" width="18" height="26" rx="4" fill="#F3E8FF" style="animation-delay:0.5s"/>
                        <rect class="horror-window" x="546" y="96" width="18" height="24" rx="4" fill="#FDE047" style="animation-delay:0.9s"/>
                        <rect class="horror-window" x="699" y="88" width="18" height="26" rx="4" fill="#E879F9" style="animation-delay:0.3s"/>
                        <rect class="horror-window" x="879" y="102" width="18" height="22" rx="4" fill="#FDE047" style="animation-delay:1.2s"/>
                        <rect class="horror-window" x="1053" y="90" width="18" height="24" rx="4" fill="#F3E8FF" style="animation-delay:0.7s"/>
                    </svg>`;
                case 'ocean':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,152 L80,152 L96,104 L118,62 L140,104 L156,152 L280,152 L310,118 Q360,52 410,118 L435,152 L570,152 L592,98 L618,46 L644,98 L666,152 L810,152 L836,112 Q885,58 934,112 L958,152 L1200,152 L1200,220 Z" fill="${fill}" fill-opacity="0.88"/>
                        <path class="ocean-wave-a" d="M-120,220 L-120,148 Q60,102 240,148 T600,148 T960,148 T1320,148 L1320,220 Z" fill="${arch}" fill-opacity="0.72"/>
                        <path class="ocean-wave-b" d="M-120,220 L-120,168 Q120,126 360,168 T840,168 T1320,168 L1320,220 Z" fill="${glow}" fill-opacity="0.62"/>
                    </svg>`;
                case 'ice':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,148 L50,112 L82,148 L120,76 L154,148 L220,148 L264,58 L302,16 L340,58 L384,142 L480,142 L532,44 L584,142 L680,142 L726,64 L764,22 L802,64 L848,146 L960,146 L1008,74 L1056,146 L1200,146 L1200,220 Z" fill="${fill}" fill-opacity="0.88"/>
                        <polygon points="302,16 322,62 282,62" fill="${arch}" fill-opacity="0.9"/>
                        <polygon points="764,22 786,68 742,68" fill="${arch}" fill-opacity="0.9"/>
                    </svg>`;
                case 'desert':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 Q160,110 340,160 T740,148 T1200,162 L1200,220 Z" fill="${fill}" fill-opacity="0.84"/>
                        <path d="M180,165 L180,112 Q235,54 290,112 L290,165 Z" fill="${fill}" fill-opacity="0.94"/>
                        <path d="M620,158 L620,98 Q695,28 770,98 L770,158 Z" fill="${fill}" fill-opacity="0.94"/>
                        <path d="M214,165 L214,126 Q235,104 256,126 L256,165 Z" fill="${arch}" fill-opacity="0.85"/>
                        <path d="M670,158 L670,114 Q695,90 720,114 L720,158 Z" fill="${arch}" fill-opacity="0.85"/>
                    </svg>`;
                case 'fire':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,144 L55,144 L55,94 L82,58 L109,94 L109,138 L220,138 L252,70 L286,18 L320,70 L352,136 L470,136 L505,82 L542,30 L579,82 L614,142 L740,142 L776,66 L812,14 L848,66 L884,138 L1010,138 L1045,88 L1080,144 L1200,144 L1200,220 Z" fill="${fill}" fill-opacity="0.92"/>
                        <circle cx="286" cy="96" r="14" fill="${glow}" fill-opacity="0.92"/>
                        <circle cx="542" cy="100" r="16" fill="${glow}" fill-opacity="0.95"/>
                        <circle cx="812" cy="94" r="14" fill="${glow}" fill-opacity="0.92"/>
                    </svg>`;
                case 'neon':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,140 L70,140 L70,74 L110,74 L110,140 L210,140 L210,48 L260,48 L260,140 L390,140 L390,88 L450,88 L450,140 L580,140 L580,34 L630,34 L630,140 L770,140 L770,66 L830,66 L830,140 L970,140 L970,84 L1030,84 L1030,140 L1200,140 L1200,220 Z" fill="${fill}" fill-opacity="0.9"/>
                        <line x1="235" y1="48" x2="235" y2="140" stroke="${glow}" stroke-width="4" opacity="0.85"/>
                        <line x1="605" y1="34" x2="605" y2="140" stroke="${glow}" stroke-width="4" opacity="0.9"/>
                        <line x1="800" y1="66" x2="800" y2="140" stroke="${glow}" stroke-width="4" opacity="0.85"/>
                    </svg>`;
                case 'galaxy':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 Q240,120 480,164 T960,146 L1200,164 L1200,220 Z" fill="${fill}" fill-opacity="0.88"/>
                        <circle cx="240" cy="110" r="36" fill="${glow}" fill-opacity="0.35"/>
                        <circle cx="620" cy="86" r="46" fill="${arch}" fill-opacity="0.45"/>
                        <circle cx="960" cy="106" r="38" fill="${glow}" fill-opacity="0.35"/>
                        <path d="M560,165 L590,94 L620,52 L650,94 L680,165 Z" fill="${fill}"/>
                    </svg>`;
                case 'sakura':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,152 L140,152 L160,104 L210,104 L230,152 L430,152 L460,84 L540,84 L570,152 L790,152 L815,100 L875,100 L900,152 L1200,152 L1200,220 Z" fill="${fill}" fill-opacity="0.84"/>
                        <ellipse cx="210" cy="96" rx="92" ry="30" fill="${glow}" fill-opacity="0.72"/>
                        <ellipse cx="500" cy="76" rx="135" ry="38" fill="${glow}" fill-opacity="0.78"/>
                        <ellipse cx="845" cy="92" rx="98" ry="32" fill="${glow}" fill-opacity="0.72"/>
                    </svg>`;
                case 'steel':
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,136 L65,136 L65,92 L95,92 L95,136 L190,136 L220,76 L310,76 L340,136 L470,136 L500,62 L620,62 L650,136 L810,136 L840,82 L930,82 L960,136 L1200,136 L1200,220 Z" fill="${fill}" fill-opacity="0.9"/>
                        <rect x="245" y="96" width="42" height="10" rx="3" fill="${glow}" opacity="0.75"/>
                        <rect x="538" y="84" width="48" height="10" rx="3" fill="${glow}" opacity="0.85"/>
                    </svg>`;
                default:
                    return `<svg viewBox="0 0 1200 220" preserveAspectRatio="none" class="${heightClass}">
                        <path d="M0,220 L0,148 L70,148 L70,104 L95,78 L120,104 L120,142 L250,142 L275,92 Q315,44 355,92 L380,138 L520,138 L545,86 L580,44 L615,86 L640,140 L790,140 L815,96 Q855,48 895,96 L920,142 L1060,142 L1085,100 L1110,76 L1135,100 L1135,148 L1200,148 L1200,220 Z" fill="${fill}" fill-opacity="0.84"/>
                        <circle cx="315" cy="108" r="9" fill="${glow}" fill-opacity="0.75"/>
                        <circle cx="580" cy="104" r="11" fill="${glow}" fill-opacity="0.85"/>
                        <circle cx="855" cy="108" r="9" fill="${glow}" fill-opacity="0.75"/>
                    </svg>`;
            }
        }

        const KINGDOMS = (window.ROYAL_BOOTSTRAP && Array.isArray(window.ROYAL_BOOTSTRAP.kingdoms)) ? window.ROYAL_BOOTSTRAP.kingdoms : [];

        const STORAGE_KEYS = { fxLevel: 'royal_fx_level_v2' };
        let savedFX = 100;
        try { savedFX = parseInt(localStorage.getItem(STORAGE_KEYS.fxLevel) || '100', 10); } catch (_) {}
        let visualFXLevel = Number.isFinite(savedFX) ? Math.max(0, Math.min(150, savedFX)) : 100;
        let currentKingdomId = (window.ROYAL_BOOTSTRAP && window.ROYAL_BOOTSTRAP.theme_id) || 'white-kingdom';

        function getFXMultiplier() {
            return Math.max(0, Math.min(1.5, visualFXLevel / 100));
        }

        function computeCSSVars(theme, fxLevel) {
            const mult = Math.max(0, Math.min(1.5, fxLevel / 100));
            return {
                '--bg-alabaster': theme.bg,
                '--surface-white': theme.surface,
                '--ink-royal': theme.ink,
                '--frame-bg': theme.frameBg,
                '--frame-border': theme.frameBorder,
                '--card-border-theme': theme.cardBorder,
                '--edge-glow': theme.edgeGlow,
                '--vault-bg': theme.vaultBg,
                '--accent-primary': theme.accent,
                '--accent-badge-bg': theme.badgeBg,
                '--accent-badge-border': theme.badgeBorder,
                '--accent-badge-text': theme.badgeText,
                '--card-tint': theme.cardTint,
                '--drift-primary': theme.driftPrimary,
                '--drift-secondary': theme.driftSecondary,
                '--castle-fill': theme.castleFill || '#090312',
                '--castle-accent': theme.castleAccent || '#C084FC',
                '--flash-color': theme.flashColor || 'rgba(243, 232, 255, 0.96)',
                '--flash-glow': theme.flashGlow || 'rgba(168, 85, 247, 0.82)',
                '--fx-intensity': String(0.2 + mult * 1.45),
                '--fx-opacity-scale': String(Math.min(1.25, mult))
            };
        }

        function commitRootVars(vars) {
            const root = document.documentElement;
            const style = root.style;
            for (const [prop, val] of Object.entries(vars)) {
                style.setProperty(prop, val);
            }
        }

        function updateFXSliderBadge() {
            const slider = document.getElementById('visual-fx-slider');
            const badge = document.getElementById('visual-fx-badge');
            if (!slider || !badge) return;
            slider.value = String(visualFXLevel);
            let label = 'متوازن';
            if (visualFXLevel === 0) label = 'متوقف (سلس جداً)';
            else if (visualFXLevel <= 50) label = 'مخفض (مرن)';
            else if (visualFXLevel >= 130) label = 'قصوى (قوي جداً)';
            badge.textContent = `${visualFXLevel}% — ${label}`;
        }

        function setVisualFXLevel(val) {
            const parsed = parseInt(val, 10);
            visualFXLevel = Number.isFinite(parsed) ? Math.max(0, Math.min(150, parsed)) : 100;
            try { localStorage.setItem(STORAGE_KEYS.fxLevel, String(visualFXLevel)); } catch (_) {}
            const theme = KINGDOMS.find(k => k.id === currentKingdomId) || KINGDOMS[0];
            applyKingdom(theme.id, { silentFXRebuild: false });
        }

        function buildParticlesHTML(theme, count) {
            const mult = getFXMultiplier();
            if (theme.fx === 'none' || mult === 0) return '';
            const scaledCount = Math.max(1, Math.round(count * mult));

            if (theme.fx === 'horror') {
                return Array.from({ length: Math.round(scaledCount * 2.4) }).map((_, i) => {
                    const left = (i * 4.2 + 1.5) % 98.5;
                    const delay = (i * 0.12) % 1.3;
                    const dur = 0.48 + (i % 4) * 0.14;
                    return `<span class="fx-rain" style="left:${left}%; animation-delay:${delay}s; animation-duration:${dur}s;"></span>`;
                }).join('');
            }
            if (theme.fx === 'ocean') {
                const rain = Array.from({ length: Math.round(scaledCount * 1.6) }).map((_, i) => {
                    const left = (i * 5.6 + 1.2) % 98.5;
                    const delay = (i * 0.16) % 1.6;
                    const dur = 0.65 + (i % 4) * 0.18;
                    return `<span class="fx-ocean-rain" style="left:${left}%; animation-delay:${delay}s; animation-duration:${dur}s;"></span>`;
                }).join('');
                const fishCount = count >= 24 ? Math.max(2, Math.round(5 * mult)) : Math.max(1, Math.round(2 * mult));
                const fish = Array.from({ length: fishCount }).map((_, i) => {
                    const left = 6 + (i * 19) % 72;
                    const delay = i * 1.15;
                    const dur = 3.8 + (i % 3) * 0.7;
                    const sz = (count >= 24 ? 42 : 28) * (0.85 + mult * 0.35);
                    const palette = i % 2 === 0 ? ['#0F766E', '#67E8F9'] : ['#0369A1', '#BAE6FD'];
                    return `<div class="fx-fish-arc" style="left:${left}%; animation-delay:${delay}s; animation-duration:${dur}s;">${getFishSVG(palette[0], palette[1], Math.round(sz))}</div>`;
                }).join('');
                return rain + fish;
            }
            if (theme.fx === 'snow') {
                return Array.from({ length: Math.round(scaledCount * 1.25) }).map((_, i) => {
                    const left = (i * 8.5 + 3) % 96.5;
                    const delay = (i * 0.34) % 4;
                    const dur = 2.9 + (i % 4) * 0.85;
                    const r = (2.6 + (i % 3) * 1.5) * (0.85 + mult * 0.3);
                    return `<svg class="fx-snow" style="left:${left}%; animation-delay:${delay}s; animation-duration:${dur}s;" width="${r*3.2}" height="${r*3.2}" viewBox="0 0 12 12"><circle cx="6" cy="6" r="${r}" fill="#FFFFFF" stroke="${theme.driftSecondary}" stroke-width="0.95"/></svg>`;
                }).join('');
            }
            if (theme.fx === 'wind') {
                return Array.from({ length: Math.max(2, Math.round(scaledCount * 0.85)) }).map((_, i) => {
                    const top = 10 + (i * 14) % 82;
                    const delay = (i * 0.44) % 3;
                    const dur = 2.1 + (i % 3) * 0.65;
                    const w = (75 + (i % 3) * 48) * (0.8 + mult * 0.45);
                    return `<div class="fx-wind" style="top:${top}%; width:${w}px; animation-delay:${delay}s; animation-duration:${dur}s;"></div>`;
                }).join('');
            }
            if (theme.fx === 'ember') {
                return Array.from({ length: Math.round(scaledCount * 1.4) }).map((_, i) => {
                    const left = (i * 7.8 + 2.5) % 96;
                    const delay = (i * 0.25) % 3.2;
                    const dur = 2.4 + (i % 4) * 0.6;
                    const sz = (4.5 + (i % 3) * 2.8) * (0.8 + mult * 0.45);
                    return `<span class="fx-ember" style="left:${left}%; width:${sz}px; height:${sz}px; background:${theme.driftSecondary}; box-shadow:0 0 ${Math.round(12 * mult)}px ${theme.accent}; animation-delay:${delay}s; animation-duration:${dur}s;"></span>`;
                }).join('');
            }
            if (theme.fx === 'meteor') {
                return Array.from({ length: Math.max(1, Math.round(scaledCount * 0.35)) }).map((_, i) => {
                    const left = 25 + (i * 22) % 70;
                    const top = 5 + (i * 19) % 45;
                    const delay = i * 1.1;
                    const dur = 2.2 + (i % 3) * 0.5;
                    return `<div class="fx-meteor" style="left:${left}%; top:${top}%; width:${Math.round(68 * (0.8 + mult * 0.4))}px; animation-delay:${delay}s; animation-duration:${dur}s;"></div>`;
                }).join('');
            }
            return Array.from({ length: Math.round(scaledCount * 1.2) }).map((_, i) => {
                const left = (i * 9.5 + 4) % 95;
                const top = 8 + (i * 17) % 82;
                const delay = (i * 0.32) % 2.5;
                const dur = 1.6 + (i % 3) * 0.55;
                const sz = (5.5 + (i % 3) * 3.2) * (0.8 + mult * 0.45);
                return `<span class="fx-spark" style="left:${left}%; top:${top}%; width:${sz}px; height:${sz}px; background:${theme.driftSecondary}; box-shadow:0 0 ${Math.round(12 * mult)}px ${theme.accent}; animation-delay:${delay}s; animation-duration:${dur}s;"></span>`;
            }).join('');
        }

        function injectVisualFX(theme) {
            const pageFX = document.getElementById('page-fx-layer');
            const castleBackdrop = document.getElementById('castle-backdrop');
            const pageFlash = document.getElementById('page-flash-overlay');
            const mult = getFXMultiplier();

            const pageFXFrag = document.createDocumentFragment();
            const pageFXTemp = document.createElement('div');
            pageFXTemp.innerHTML = buildParticlesHTML(theme, 28);
            while (pageFXTemp.firstChild) pageFXFrag.appendChild(pageFXTemp.firstChild);
            pageFX.replaceChildren(pageFXFrag);

            if (theme.fx === 'none' || mult === 0) {
                castleBackdrop.replaceChildren();
                castleBackdrop.classList.remove('active');
            } else {
                const cTemp = document.createElement('div');
                cTemp.innerHTML = getKingdomCastleSVG(theme);
                castleBackdrop.replaceChildren(...cTemp.childNodes);
                castleBackdrop.classList.add('active');
                castleBackdrop.style.transform = `scaleY(${0.75 + mult * 0.35})`;
                castleBackdrop.style.transformOrigin = 'bottom center';
            }

            pageFlash.classList.remove('page-flash-active', 'page-pulse-active');
            if (mult > 0) {
                if (theme.fx === 'horror') pageFlash.classList.add('page-flash-active');
                else if (theme.fx !== 'none') pageFlash.classList.add('page-pulse-active');
            }

            document.querySelectorAll('.card-fx-layer, .card-flash-layer, .card-castle-layer, .card-drift-bottom').forEach(el => el.remove());

            if (theme.fx === 'none' || mult === 0) return;

            const isOcean = theme.fx === 'ocean';
            const waveClassA = isOcean ? 'ocean-wave-a' : 'drift-wave-static';
            const waveClassB = isOcean ? 'ocean-wave-b' : 'drift-wave-static';

            document.querySelectorAll('.royal-surface, .royal-gold-frame').forEach(card => {
                const batch = [];
                if (mult >= 0.35) {
                    const castle = document.createElement('div');
                    castle.className = 'card-castle-layer';
                    castle.style.height = `${Math.round(92 + mult * 24)}px`;
                    castle.innerHTML = getKingdomCastleSVG(theme);
                    batch.push(castle);
                }

                const fx = document.createElement('div');
                fx.className = 'card-fx-layer';
                fx.innerHTML = buildParticlesHTML(theme, theme.fx === 'horror' ? 18 : 12);
                batch.push(fx);

                const flash = document.createElement('div');
                flash.className = 'card-flash-layer ' + (theme.fx === 'horror' ? 'card-flash-active' : 'card-pulse-active');
                batch.push(flash);

                const drift = document.createElement('div');
                drift.className = 'card-drift-bottom';
                drift.innerHTML = `<svg viewBox="0 0 800 46" preserveAspectRatio="none" class="w-full h-full">
                    <path class="${waveClassA}" d="M0,46 L0,24 Q90,8 190,26 Q330,44 470,18 Q620,2 730,24 Q775,32 800,20 L800,46 Z" fill="${theme.driftPrimary}" fill-opacity="0.96"/>
                    <path class="${waveClassB}" d="M0,46 L0,33 Q170,22 360,36 Q580,44 800,31 L800,46 Z" fill="${theme.driftSecondary}" fill-opacity="0.52"/>
                </svg>`;
                batch.push(drift);

                card.append(...batch);
            });
        }

        function applyKingdom(kingdomId) {
            const theme = KINGDOMS.find(k => k.id === kingdomId) || KINGDOMS[0];
            currentKingdomId = theme.id;

            const root = document.documentElement;
            root.classList.add('is-switching');

            document.body.classList.toggle('is-horror', theme.fx === 'horror');
            document.body.classList.toggle('is-ocean', theme.fx === 'ocean');

            commitRootVars(computeCSSVars(theme, visualFXLevel));

            const titleEl = document.getElementById('header-theme-title');
            if (titleEl) titleEl.textContent = theme.name;

            updateFXSliderBadge();
            injectVisualFX(theme);

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    root.classList.remove('is-switching');
                });
            });
        }

        function openThemeDrawer() {
            updateFXSliderBadge();
            const drawer = document.getElementById('theme-drawer');
            const backdrop = document.getElementById('theme-backdrop');
            const panel = document.getElementById('theme-panel');
            drawer.classList.remove('hidden');
            requestAnimationFrame(() => { backdrop.classList.remove('opacity-0'); panel.classList.remove('-translate-x-full'); });
        }

        function closeThemeDrawer() {
            const drawer = document.getElementById('theme-drawer');
            const backdrop = document.getElementById('theme-backdrop');
            const panel = document.getElementById('theme-panel');
            backdrop.classList.add('opacity-0');
            panel.classList.add('-translate-x-full');
            setTimeout(() => drawer.classList.add('hidden'), 260);
        }

        // All account, treasury and competition data comes from the CodyChat server.
        let royalState = null;
        let treasury = { level: 0, coins: 0, gems: 0 };
        let members = [];
        let podiumPeople = [];
        let top3Logs = [];
        let leaderboardOffset = 10;
        const assetMeta = {
            level: { title: 'المستوى الملكي', icon: 'fa-shield-halved', badge: 'bg-indigo-50 border-indigo-200 text-indigo-600', btn: 'bg-indigo-600 hover:bg-indigo-700', unit: 'مستوى', resource: 'level' },
            coins: { title: 'النقود / الذهب', icon: 'fa-coins', badge: 'bg-[#FBF6E6] border-[#E5CE87] text-[#C59B27]', btn: 'bg-[#C59B27] hover:bg-[#AE861C]', unit: 'عملة', resource: 'gold' },
            gems: { title: 'الجواهر الملكية', icon: 'fa-gem', badge: 'bg-fuchsia-50 border-fuchsia-200 text-fuchsia-600', btn: 'bg-fuchsia-600 hover:bg-fuchsia-700', unit: 'جوهرة', resource: 'ruby' }
        };
        let activeAsset = null;
        let pendingSendRequest = null;
        function htmlEscape(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
        }
        function royalRequest(action, data = {}) {
            return $.ajax({ url: window.ROYAL_BOOTSTRAP.api, type: 'POST', dataType: 'json', data: Object.assign({ token: window.ROYAL_BOOTSTRAP.token, action }, data) });
        }
        function updateTreasuryUI() {
            const total = treasury.level + treasury.coins + treasury.gems;
            const safeTotal = total > 0 ? total : 1;
            document.getElementById('vault-grand-total').textContent = total.toLocaleString('en-US');
            document.getElementById('val-level').textContent = treasury.level.toLocaleString('en-US');
            document.getElementById('val-coins').textContent = treasury.coins.toLocaleString('en-US');
            document.getElementById('val-gems').textContent = treasury.gems.toLocaleString('en-US');
            ['level', 'coins', 'gems'].forEach(k => {
                const pct = (treasury[k] / safeTotal) * 100;
                const pctEl = document.getElementById(`pct-${k}`);
                const shareEl = document.getElementById(`share-${k}`);
                const barEl = document.getElementById(`bar-${k}`);
                if (pctEl) pctEl.textContent = `${pct.toFixed(2)}%`;
                if (shareEl) shareEl.textContent = `${pct.toFixed(2)}%`;
                if (barEl) barEl.style.width = `${pct > 0 ? Math.max(pct, 1.5) : 0}%`;
            });
        }
        function renderTop3Logs() {
            const count = document.getElementById('logs-count');
            const list = document.getElementById('top3-logs-list');
            if (count) count.textContent = String(top3Logs.length);
            if (!list) return;
            if (!top3Logs.length) {
                list.innerHTML = '<p class="modal-font-300 text-xs text-slate-500 text-center py-5">لا توجد عمليات مسجلة بعد.</p>';
                return;
            }
            list.innerHTML = top3Logs.map(log => `
                <div class="bg-[#FAF9F6] border border-slate-100 rounded-2xl p-3 flex items-start justify-between gap-3">
                    <div><p class="modal-font-600 text-xs text-[#1E2430]">${htmlEscape(log.target_name || 'عضو')}</p>
                    <p class="modal-font-400 text-[11px] text-emerald-700">${htmlEscape('+' + Number(log.amount).toLocaleString('en-US') + ' ' + log.resource_label)}</p>
                    <p class="modal-font-300 text-[10px] text-slate-500">${htmlEscape(log.operation === 'prize' ? 'صرف مكافأة' : 'إرسال من الخزينة')}</p></div>
                    <span class="modal-font-300 text-[10px] text-slate-400 shrink-0">${htmlEscape(log.time_label)}</span>
                </div>`).join('');
        }
        function openLogsModal() { renderTop3Logs(); const m = document.getElementById('logs-modal'); m.classList.remove('hidden'); m.classList.add('flex'); }
        function closeLogsModal() { const m = document.getElementById('logs-modal'); m.classList.add('hidden'); m.classList.remove('flex'); }
        function initPodium() {
            [1,2,3].forEach((rank, index) => {
                const member = podiumPeople[index];
                const avatar = document.getElementById(`avatar-${rank}`);
                const name = document.getElementById(`podium-name-${rank}`);
                if (avatar) { avatar.src = member ? member.avatar : ''; avatar.style.visibility = member ? 'visible' : 'hidden'; }
                if (name) name.textContent = member ? member.name : 'لا يوجد صاحب منصب';
            });
        }
        function renderAchievements() {
            const box = document.getElementById('achievements-container');
            if (!box) return;
            const top = members.slice(0,3);
            if (!top.length) { box.innerHTML = '<p class="card-sub-almarai-300 text-xs opacity-70 text-center py-4">لا توجد نقاط مسجلة في هذه المسابقة حتى الآن.</p>'; return; }
            const leader = Math.max(1, Number(top[0].points));
            box.innerHTML = top.map(m => {
                const pct = Math.max(0, Math.round((Number(m.points) / leader) * 100));
                return `<div class="theme-card-bg border border-current/15 rounded-2xl p-3 space-y-2"><div class="flex items-center justify-between gap-2"><div class="flex items-center gap-2.5 min-w-0"><img src="${htmlEscape(m.avatar)}" alt="${htmlEscape(m.name)}" class="w-9 h-9 rounded-full border border-white shrink-0"><div class="min-w-0"><span class="card-title-almarai-600 text-xs sm:text-sm truncate block">${htmlEscape(m.name)}</span><span class="card-sub-almarai-300 text-[10px] opacity-75 block">نسبة التقدم ${pct}%</span></div></div><div class="inline-flex items-center gap-1.5 font-num-almarai text-xs sm:text-sm tabular-nums"><span>${Number(m.points).toLocaleString('en-US')}</span>${getCrownSVG()}</div></div><div class="w-full h-2 rounded-full bg-black/15 overflow-hidden"><div class="h-full bg-gradient-to-l from-[#E5C158] to-[#C59B27] rounded-full" style="width:${pct}%;"></div></div></div>`;
            }).join('');
        }
        let leaderboardItems = [];
        function renderLeaderboard() {
            const list = document.getElementById('leaderboard-list');
            if (!list) return;
            const rest = leaderboardItems.slice(3);
            const visible = rest;
            if (!visible.length) { list.innerHTML = '<p class="card-sub-almarai-300 text-xs opacity-70 text-center py-4">لا يوجد متنافسون إضافيون حتى الآن.</p>'; }
            else list.innerHTML = visible.map(m => `<div class="py-2.5 px-2.5 sm:px-3 flex items-center justify-between gap-3 rounded-xl"><div class="flex items-center gap-2.5 min-w-0"><span class="w-7 h-7 rounded-full bg-black/10 border border-current/20 font-num-almarai text-[11px] tabular-nums flex items-center justify-center shrink-0">${m.rank}</span><img src="${htmlEscape(m.avatar)}" alt="${htmlEscape(m.name)}" class="w-9 h-9 rounded-full border border-white shrink-0"><div class="min-w-0"><p class="card-title-almarai-600 text-xs sm:text-sm truncate">${htmlEscape(m.name)}</p><p class="card-sub-almarai-300 text-[10px] opacity-70 truncate">مرتبة #${m.rank} في سلم العرش</p></div></div><div class="inline-flex items-center gap-1.5 theme-pill border font-num-almarai text-xs tabular-nums px-2.5 py-1 rounded-full shrink-0"><span>${Number(m.points).toLocaleString('en-US')}</span>${getCrownSVG()}</div></div>`).join('');
            const wrap = document.getElementById('load-more-wrapper');
            if (wrap) wrap.classList.toggle('hidden', !window.royalHasMore);
        }
        function loadNextLeaderboardBatch() {
            const btn = document.getElementById('load-more-btn'); if (btn) btn.disabled = true;
            royalRequest('leaderboard', { offset: leaderboardOffset }).done(resp => {
                if (resp && resp.ok && resp.data && Array.isArray(resp.data.items)) {
                    leaderboardItems = leaderboardItems.concat(resp.data.items);
                    leaderboardOffset += resp.data.items.length;
                    window.royalHasMore = resp.data.items.length === 10;
                    renderLeaderboard();
                } else { showToast('تعذر التحميل', resp.message || 'حدث خطأ في قراءة الترتيب.'); }
            }).fail(() => showToast('تعذر الاتصال','لم يتم تحميل بقية المتنافسين.')).always(() => { if (btn) btn.disabled = false; });
        }
        function openAssetModal(key) {
            const meta = assetMeta[key];
            if (!meta) return;
            const role = royalState && royalState.active_role ? royalState.active_role.role_key : '';
            const perms = { king:['gold','ruby','level'], minister:['gold','ruby'], prince:['level'] };
            if (!role || !perms[role] || !perms[role].includes(meta.resource)) {
                showToast('غير متاح','لا يملك منصبك صلاحية إرسال هذا المورد.'); return;
            }
            activeAsset = key;
            document.getElementById('modal-title').textContent = `إرسال ${meta.title}`;
            document.getElementById('modal-badge').className = `w-10 h-10 rounded-xl flex items-center justify-center border ${meta.badge}`;
            document.getElementById('modal-icon').className = `fa-solid ${meta.icon} text-base`;
            document.getElementById('modal-submit-btn').className = `flex-1 modal-font-600 py-2.5 rounded-xl text-xs sm:text-sm text-white ${meta.btn}`;
            document.getElementById('input-user').value = '';
            document.getElementById('input-amount').value = '';
            document.getElementById('modal-error').classList.add('hidden');
            const m = document.getElementById('asset-modal'); m.classList.remove('hidden'); m.classList.add('flex');
        }
        function closeAssetModal() { const m=document.getElementById('asset-modal');m.classList.add('hidden');m.classList.remove('flex');activeAsset=null; }
        function showModalError(msg) { const err=document.getElementById('modal-error');err.textContent=msg;err.classList.remove('hidden'); }
        function submitAssetUpdate(e) {
            e.preventDefault(); if (!activeAsset) return;
            const user=document.getElementById('input-user').value.trim();
            const val=parseInt(document.getElementById('input-amount').value,10);
            if(user.length<2){showModalError('أدخل اسم العضو كما يظهر في الشات.');return;}
            if(!Number.isSafeInteger(val)||val<1){showModalError('أدخل كمية صحيحة أكبر من صفر.');return;}
            const meta=assetMeta[activeAsset];
            const fingerprint=[activeAsset,user,val].join('|');
            if(!pendingSendRequest || pendingSendRequest.fingerprint!==fingerprint){
                pendingSendRequest={fingerprint:fingerprint,key:(window.crypto&&crypto.randomUUID)?crypto.randomUUID().replace(/-/g,''):'rt'+Date.now()+Math.random().toString(36).slice(2)};
            }
            const key=pendingSendRequest.key;
            const submit=document.getElementById('modal-submit-btn');submit.disabled=true;
            royalRequest('send_asset',{username:user,amount:val,resource:meta.resource,request_key:key}).done(resp=>{
                if(resp&&resp.ok){pendingSendRequest=null;showToast('تم الإرسال',`${resp.data.recipient} | ${val.toLocaleString('en-US')} ${meta.unit}`);closeAssetModal();loadRoyalState();}
                else showModalError(resp.message||'تعذرت العملية.');
            }).fail(()=>showModalError('تعذر الاتصال بالخادم. لم يتم تأكيد تنفيذ العملية.')).always(()=>{submit.disabled=false;});
        }
        function applyRoyalState(state) {
            royalState=state||{};
            const b=state.treasury||{};
            treasury={level:Number(b.level_balance||0),coins:Number(b.gold_balance||0),gems:Number(b.ruby_balance||0)};
            members=Array.isArray(state.top3)?state.top3.map((m,i)=>({rank:i+1,name:m.user_name,points:Number(m.points||0),avatar:m.avatar})):[];
            const eventStatus=state.event&&state.event.status?state.event.status:'';
            const liveCompetition=eventStatus==='running'||eventStatus==='scheduled';
            const office=state.active_role&&state.active_role.role_key?state.active_role.role_key:'';
            const allowedResources={king:['gold','ruby','level'],minister:['gold','ruby'],prince:['level']};
            document.querySelectorAll('[data-royal-resource]').forEach(btn=>{
                btn.style.display=(allowedResources[office]||[]).includes(btn.dataset.royalResource)?'':'none';
            });
            const officialRoles=Array.isArray(state.roles)?state.roles:[];
            const roleOrder=['king','minister','prince'];
            const officialPeople=roleOrder.map(role=>{const r=officialRoles.find(x=>x.role_key===role);return r&&Number(r.is_active)===1?{name:r.user_name,avatar:r.avatar}:null;});
            podiumPeople=liveCompetition?members:officialPeople;
            const podiumLabels=liveCompetition?['متصدر مؤقت — المركز الأول','متصدر مؤقت — المركز الثاني','متصدر مؤقت — المركز الثالث']:['ملك/ملكة العرش','الوزير المالي','الأمير الملكي'];
            podiumLabels.forEach((label,i)=>{const el=document.getElementById(`podium-label-${i+1}`);if(el)el.textContent=label;});
            const podiumSubtitle=document.getElementById('podium-subtitle');
            if(podiumSubtitle)podiumSubtitle.textContent=liveCompetition?'المراكز مؤقتة حتى انتهاء المسابقة':'أصحاب المناصب الملكية الحالية';
            leaderboardItems=Array.isArray(state.leaderboard)?state.leaderboard:[];
            leaderboardOffset=10;window.royalHasMore=leaderboardItems.length===10;
            top3Logs=Array.isArray(state.logs)?state.logs:[];
            updateTreasuryUI();initPodium();renderAchievements();renderLeaderboard();renderTop3Logs();
            const count=document.getElementById('active-members-count');if(count)count.textContent=Number(state.online_count||0).toLocaleString('en-US')+' عضو نشط';
            const theme=KINGDOMS.find(k=>k.id===state.theme_id)||KINGDOMS[0];
            if(theme){currentKingdomId=theme.id;applyKingdom(theme.id);}
            const eventLabel=document.getElementById('header-subtitle');
            if(eventLabel){
                if(eventStatus==='running'){eventLabel.textContent='الحدث الجاري: المسابقة الملكية';}
                else if(eventStatus==='scheduled'){eventLabel.textContent='المسابقة الملكية مجدولة — تبدأ '+new Date(Number(state.event.starts_at||0)*1000).toLocaleString('ar');}
                else if(eventStatus==='finished'){eventLabel.textContent='انتهت المسابقة الملكية';}
                else {eventLabel.textContent='لا يوجد حدث ملكي جارٍ';}
            }
        }
        function loadRoyalState() {
            return royalRequest('state').done(resp=>{
                if(resp&&resp.ok){applyRoyalState(resp.data);}
                else showToast('تعذر تحميل العرش',resp.message||'لم تصل بيانات من الخادم.');
            }).fail(()=>showToast('تعذر الاتصال','لم يتم تحميل بيانات الخزينة والمتنافسين.'));
        }
                function showToast(title, message) {
            const c = document.getElementById('toast-container');
            const t = document.createElement('div');
            t.className = 'event-toast-card';
            const icon = document.createElement('div'); icon.className = 'event-toast-icon';
            const glyph = document.createElement('i'); glyph.className = 'fa-solid fa-crown text-xs'; icon.appendChild(glyph);
            const content = document.createElement('div');
            const heading = document.createElement('p'); heading.className = 'toast-title-almarai-600 text-xs'; heading.textContent = String(title || '');
            const body = document.createElement('p'); body.className = 'card-sub-almarai-300 text-[11px] opacity-80'; body.textContent = String(message || '');
            content.appendChild(heading); content.appendChild(body); t.appendChild(icon); t.appendChild(content);
            c.appendChild(t);
            setTimeout(() => t.remove(), 3400);
        }

        document.getElementById('asset-modal').addEventListener('click', e => { if (e.target.id === 'asset-modal') closeAssetModal(); });
        document.getElementById('logs-modal').addEventListener('click', e => { if (e.target.id === 'logs-modal') closeLogsModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeAssetModal(); closeLogsModal(); closeThemeDrawer(); collapseRankCard(); } });

        window.addEventListener('DOMContentLoaded', () => {
            const fx = document.getElementById('themes-list'); if (fx) fx.style.display = 'none';
            loadRoyalState();
            window.royalStateTimer = window.setInterval(loadRoyalState, 60000);
            applyKingdom(currentKingdomId);
        });
    