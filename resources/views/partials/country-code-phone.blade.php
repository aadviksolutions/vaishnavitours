<style>
    .cc-phone-wrap {
        display: flex;
        align-items: stretch;
        width: 100%;
        position: relative;
        background: #ffffff;
        border: 1.5px solid var(--slate-300, #cbd5e1);
        border-radius: 6px;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        box-sizing: border-box;
        overflow: visible;
    }
    .cc-phone-wrap:focus-within {
        border-color: var(--primary, #2563eb);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .cc-phone-wrap.cc-sm {
        min-height: 32px;
    }
    .cc-code-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 0 9px;
        background: #f8fafc;
        border: none;
        border-right: 1px solid #e2e8f0;
        border-radius: 5px 0 0 5px;
        color: #0f172a;
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background 0.15s ease;
        min-width: 58px;
        user-select: none;
        line-height: 1;
    }
    .cc-phone-wrap.cc-sm .cc-code-btn {
        font-size: 0.78rem;
        padding: 0 7px;
        min-width: 52px;
    }
    .cc-code-btn:hover {
        background: #f1f5f9;
    }
    .cc-code-caret {
        color: #64748b;
        flex-shrink: 0;
        transition: transform 0.15s ease;
    }
    .cc-code-btn[aria-expanded="true"] .cc-code-caret {
        transform: rotate(180deg);
    }
    .cc-phone-wrap .cc-phone-field {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        width: 100% !important;
        border: none !important;
        box-shadow: none !important;
        outline: none !important;
        background: transparent !important;
        border-radius: 0 5px 5px 0 !important;
        margin: 0 !important;
    }
    .cc-dropdown-portal {
        position: fixed;
        z-index: 100060;
        width: 280px;
        max-width: calc(100vw - 24px);
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.22), 0 4px 10px -2px rgba(15, 23, 42, 0.1);
        display: none;
        flex-direction: column;
        overflow: hidden;
        font-family: inherit;
    }
    .cc-dropdown-portal.open {
        display: flex;
    }
    .cc-search-box {
        padding: 8px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .cc-search-input {
        width: 100%;
        height: 32px;
        padding: 4px 10px;
        font-size: 0.8125rem;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        outline: none;
        box-sizing: border-box;
        background: #ffffff;
        color: #0f172a;
    }
    .cc-search-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
    }
    .cc-list {
        max-height: 230px;
        overflow-y: auto;
        padding: 4px;
    }
    .cc-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        font-size: 0.8125rem;
        color: #1e293b;
        border-radius: 5px;
        cursor: pointer;
        user-select: none;
        transition: background 0.1s ease;
    }
    .cc-option:hover,
    .cc-option.active {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .cc-option-name {
        flex: 1 1 auto;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-weight: 500;
    }
    .cc-option-dial {
        font-weight: 700;
        color: #475569;
        font-variant-numeric: tabular-nums;
        flex-shrink: 0;
    }
    .cc-option.active .cc-option-dial {
        color: #1d4ed8;
    }
    .cc-empty {
        padding: 14px 10px;
        text-align: center;
        font-size: 0.8rem;
        color: #94a3b8;
    }
</style>

<script>
(function() {
    if (window.__vaishnaviCountryPhoneInit) return;
    window.__vaishnaviCountryPhoneInit = true;

    // Complete World Countries & Territories Dial Code Directory (India default at top)
    const WORLD_COUNTRIES = [
        ["India", "+91"],
        ["Afghanistan", "+93"],
        ["Albania", "+355"],
        ["Algeria", "+213"],
        ["American Samoa", "+1684"],
        ["Andorra", "+376"],
        ["Angola", "+244"],
        ["Anguilla", "+1264"],
        ["Antarctica", "+672"],
        ["Antigua and Barbuda", "+1268"],
        ["Argentina", "+54"],
        ["Armenia", "+374"],
        ["Aruba", "+297"],
        ["Australia", "+61"],
        ["Austria", "+43"],
        ["Azerbaijan", "+994"],
        ["Bahamas", "+1242"],
        ["Bahrain", "+973"],
        ["Bangladesh", "+880"],
        ["Barbados", "+1246"],
        ["Belarus", "+375"],
        ["Belgium", "+32"],
        ["Belize", "+501"],
        ["Benin", "+229"],
        ["Bermuda", "+1441"],
        ["Bhutan", "+975"],
        ["Bolivia", "+591"],
        ["Bosnia and Herzegovina", "+387"],
        ["Botswana", "+267"],
        ["Brazil", "+55"],
        ["British Indian Ocean Territory", "+246"],
        ["British Virgin Islands", "+1284"],
        ["Brunei", "+673"],
        ["Bulgaria", "+359"],
        ["Burkina Faso", "+226"],
        ["Burundi", "+257"],
        ["Cambodia", "+855"],
        ["Cameroon", "+237"],
        ["Canada", "+1"],
        ["Cape Verde", "+238"],
        ["Cayman Islands", "+1345"],
        ["Central African Republic", "+236"],
        ["Chad", "+235"],
        ["Chile", "+56"],
        ["China", "+86"],
        ["Christmas Island", "+61"],
        ["Cocos Islands", "+61"],
        ["Colombia", "+57"],
        ["Comoros", "+269"],
        ["Cook Islands", "+682"],
        ["Costa Rica", "+506"],
        ["Croatia", "+385"],
        ["Cuba", "+53"],
        ["Curacao", "+599"],
        ["Cyprus", "+357"],
        ["Czech Republic", "+420"],
        ["Democratic Republic of the Congo", "+243"],
        ["Denmark", "+45"],
        ["Djibouti", "+253"],
        ["Dominica", "+1767"],
        ["Dominican Republic", "+1809"],
        ["East Timor", "+670"],
        ["Ecuador", "+593"],
        ["Egypt", "+20"],
        ["El Salvador", "+503"],
        ["Equatorial Guinea", "+240"],
        ["Eritrea", "+291"],
        ["Estonia", "+372"],
        ["Eswatini", "+268"],
        ["Ethiopia", "+251"],
        ["Falkland Islands", "+500"],
        ["Faroe Islands", "+298"],
        ["Fiji", "+679"],
        ["Finland", "+358"],
        ["France", "+33"],
        ["French Guiana", "+594"],
        ["French Polynesia", "+689"],
        ["Gabon", "+241"],
        ["Gambia", "+220"],
        ["Georgia", "+995"],
        ["Germany", "+49"],
        ["Ghana", "+233"],
        ["Gibraltar", "+350"],
        ["Greece", "+30"],
        ["Greenland", "+299"],
        ["Grenada", "+1473"],
        ["Guadeloupe", "+590"],
        ["Guam", "+1671"],
        ["Guatemala", "+502"],
        ["Guernsey", "+44"],
        ["Guinea", "+224"],
        ["Guinea-Bissau", "+245"],
        ["Guyana", "+592"],
        ["Haiti", "+509"],
        ["Honduras", "+504"],
        ["Hong Kong", "+852"],
        ["Hungary", "+36"],
        ["Iceland", "+354"],
        ["Indonesia", "+62"],
        ["Iran", "+98"],
        ["Iraq", "+964"],
        ["Ireland", "+353"],
        ["Isle of Man", "+44"],
        ["Israel", "+972"],
        ["Italy", "+39"],
        ["Ivory Coast", "+225"],
        ["Jamaica", "+1876"],
        ["Japan", "+81"],
        ["Jersey", "+44"],
        ["Jordan", "+962"],
        ["Kazakhstan", "+7"],
        ["Kenya", "+254"],
        ["Kiribati", "+686"],
        ["Kosovo", "+383"],
        ["Kuwait", "+965"],
        ["Kyrgyzstan", "+996"],
        ["Laos", "+856"],
        ["Latvia", "+371"],
        ["Lebanon", "+961"],
        ["Lesotho", "+266"],
        ["Liberia", "+231"],
        ["Libya", "+218"],
        ["Liechtenstein", "+423"],
        ["Lithuania", "+370"],
        ["Luxembourg", "+352"],
        ["Macau", "+853"],
        ["Madagascar", "+261"],
        ["Malawi", "+265"],
        ["Malaysia", "+60"],
        ["Maldives", "+960"],
        ["Mali", "+223"],
        ["Malta", "+356"],
        ["Marshall Islands", "+692"],
        ["Martinique", "+596"],
        ["Mauritania", "+222"],
        ["Mauritius", "+230"],
        ["Mayotte", "+262"],
        ["Mexico", "+52"],
        ["Micronesia", "+691"],
        ["Moldova", "+373"],
        ["Monaco", "+377"],
        ["Mongolia", "+976"],
        ["Montenegro", "+382"],
        ["Montserrat", "+1664"],
        ["Morocco", "+212"],
        ["Mozambique", "+258"],
        ["Myanmar", "+95"],
        ["Namibia", "+264"],
        ["Nauru", "+674"],
        ["Nepal", "+977"],
        ["Netherlands", "+31"],
        ["New Caledonia", "+687"],
        ["New Zealand", "+64"],
        ["Nicaragua", "+505"],
        ["Niger", "+227"],
        ["Nigeria", "+234"],
        ["Niue", "+683"],
        ["Norfolk Island", "+672"],
        ["North Korea", "+850"],
        ["North Macedonia", "+389"],
        ["Northern Mariana Islands", "+1670"],
        ["Norway", "+47"],
        ["Oman", "+968"],
        ["Pakistan", "+92"],
        ["Palau", "+680"],
        ["Palestine", "+970"],
        ["Panama", "+507"],
        ["Papua New Guinea", "+675"],
        ["Paraguay", "+595"],
        ["Peru", "+51"],
        ["Philippines", "+63"],
        ["Poland", "+48"],
        ["Portugal", "+351"],
        ["Puerto Rico", "+1787"],
        ["Qatar", "+974"],
        ["Republic of the Congo", "+242"],
        ["Reunion", "+262"],
        ["Romania", "+40"],
        ["Russia", "+7"],
        ["Rwanda", "+250"],
        ["Saint Barthelemy", "+590"],
        ["Saint Helena", "+290"],
        ["Saint Kitts and Nevis", "+1869"],
        ["Saint Lucia", "+1758"],
        ["Saint Martin", "+590"],
        ["Saint Pierre and Miquelon", "+508"],
        ["Saint Vincent and the Grenadines", "+1784"],
        ["Samoa", "+685"],
        ["San Marino", "+378"],
        ["Sao Tome and Principe", "+239"],
        ["Saudi Arabia", "+966"],
        ["Senegal", "+221"],
        ["Serbia", "+381"],
        ["Seychelles", "+248"],
        ["Sierra Leone", "+232"],
        ["Singapore", "+65"],
        ["Sint Maarten", "+1721"],
        ["Slovakia", "+421"],
        ["Slovenia", "+386"],
        ["Solomon Islands", "+677"],
        ["Somalia", "+252"],
        ["South Africa", "+27"],
        ["South Korea", "+82"],
        ["South Sudan", "+211"],
        ["Spain", "+34"],
        ["Sri Lanka", "+94"],
        ["Sudan", "+249"],
        ["Suriname", "+597"],
        ["Sweden", "+46"],
        ["Switzerland", "+41"],
        ["Syria", "+963"],
        ["Taiwan", "+886"],
        ["Tajikistan", "+992"],
        ["Tanzania", "+255"],
        ["Thailand", "+66"],
        ["Togo", "+228"],
        ["Tokelau", "+690"],
        ["Tonga", "+676"],
        ["Trinidad and Tobago", "+1868"],
        ["Tunisia", "+216"],
        ["Turkey", "+90"],
        ["Turkmenistan", "+993"],
        ["Turks and Caicos Islands", "+1649"],
        ["Tuvalu", "+688"],
        ["U.S. Virgin Islands", "+1340"],
        ["Uganda", "+256"],
        ["Ukraine", "+380"],
        ["United Arab Emirates", "+971"],
        ["United Kingdom", "+44"],
        ["United States", "+1"],
        ["Uruguay", "+598"],
        ["Uzbekistan", "+998"],
        ["Vanuatu", "+678"],
        ["Vatican City", "+379"],
        ["Venezuela", "+58"],
        ["Vietnam", "+84"],
        ["Wallis and Futuna", "+681"],
        ["Western Sahara", "+212"],
        ["Yemen", "+967"],
        ["Zambia", "+260"],
        ["Zimbabwe", "+263"]
    ];

    // Dial codes sorted longest-first for unambiguous prefix detection on prefilled values
    const DIAL_CODES_BY_LEN = Array.from(new Set(WORLD_COUNTRIES.map(c => c[1])))
        .sort((a, b) => b.length - a.length);

    function parsePhoneWithCode(rawVal) {
        const str = (rawVal || '').toString().trim();
        if (!str) {
            return { code: '+91', local: '', detected: false };
        }

        if (str.startsWith('+')) {
            const digitsOnly = '+' + str.replace(/\D/g, '');
            for (const code of DIAL_CODES_BY_LEN) {
                if (digitsOnly.startsWith(code)) {
                    return {
                        code: code,
                        local: digitsOnly.slice(code.length),
                        detected: true
                    };
                }
            }
            return { code: '+91', local: str.replace(/\D/g, '').slice(0, 15), detected: false };
        }

        const bare = str.replace(/\D/g, '');
        if (bare.length === 12 && bare.startsWith('91')) {
            return { code: '+91', local: bare.slice(2), detected: true };
        }
        if (bare.length === 11 && bare.startsWith('0')) {
            return { code: '+91', local: bare.slice(1), detected: true };
        }

        return { code: '+91', local: bare.slice(0, 15), detected: false };
    }

    // Shared floating portal dropdown (single instance reused across all phone inputs)
    let portalEl = null;
    let searchInputEl = null;
    let listEl = null;
    let activeTarget = null;

    function ensurePortal() {
        if (portalEl) return;
        portalEl = document.createElement('div');
        portalEl.className = 'cc-dropdown-portal';
        portalEl.innerHTML = `
            <div class="cc-search-box">
                <input type="text" class="cc-search-input" placeholder="Search country or +code..." autocomplete="off">
            </div>
            <div class="cc-list"></div>
        `;
        document.body.appendChild(portalEl);
        searchInputEl = portalEl.querySelector('.cc-search-input');
        listEl = portalEl.querySelector('.cc-list');

        searchInputEl.addEventListener('input', function() {
            renderCountryList(this.value);
        });
        searchInputEl.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePortal();
                if (activeTarget) activeTarget.input.focus();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const firstOpt = listEl.querySelector('.cc-option');
                if (firstOpt) firstOpt.click();
            }
        });

        document.addEventListener('mousedown', function(e) {
            if (!portalEl.classList.contains('open')) return;
            if (portalEl.contains(e.target)) return;
            if (activeTarget && activeTarget.btn.contains(e.target)) return;
            closePortal();
        });

        window.addEventListener('resize', () => { if (portalEl.classList.contains('open')) positionPortal(); });
        window.addEventListener('scroll', () => { if (portalEl.classList.contains('open')) positionPortal(); }, true);
    }

    function renderCountryList(query) {
        const q = (query || '').trim().toLowerCase();
        const currentCode = activeTarget ? activeTarget.getCode() : '+91';
        listEl.innerHTML = '';

        let matches = 0;
        const frag = document.createDocumentFragment();
        for (let i = 0; i < WORLD_COUNTRIES.length; i++) {
            const [name, dial] = WORLD_COUNTRIES[i];
            if (q && !name.toLowerCase().includes(q) && !dial.toLowerCase().includes(q)) {
                continue;
            }
            const opt = document.createElement('div');
            opt.className = 'cc-option' + (dial === currentCode && (!q || i === 0 || dial !== '+91' || name === 'India') ? ' active' : '');
            opt.innerHTML = `<span class="cc-option-name"></span><span class="cc-option-dial"></span>`;
            opt.querySelector('.cc-option-name').textContent = name;
            opt.querySelector('.cc-option-dial').textContent = dial;
            opt.addEventListener('click', function() {
                if (activeTarget) {
                    activeTarget.setCode(dial, true);
                }
                closePortal();
            });
            frag.appendChild(opt);
            matches++;
        }

        if (matches === 0) {
            const empty = document.createElement('div');
            empty.className = 'cc-empty';
            empty.textContent = 'No matching country found';
            frag.appendChild(empty);
        }
        listEl.appendChild(frag);
    }

    function positionPortal() {
        if (!activeTarget || !portalEl) return;
        const rect = activeTarget.wrap.getBoundingClientRect();
        const spaceBelow = window.innerHeight - rect.bottom;
        const portalWidth = Math.min(280, Math.max(220, window.innerWidth - 24));
        let left = rect.left;
        if (left + portalWidth > window.innerWidth - 12) {
            left = Math.max(12, window.innerWidth - portalWidth - 12);
        }

        portalEl.style.width = portalWidth + 'px';
        portalEl.style.left = left + 'px';

        if (spaceBelow < 280 && rect.top > 280) {
            portalEl.style.top = 'auto';
            portalEl.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
        } else {
            portalEl.style.bottom = 'auto';
            portalEl.style.top = (rect.bottom + 4) + 'px';
        }
    }

    function closePortal() {
        if (!portalEl) return;
        portalEl.classList.remove('open');
        if (activeTarget) {
            activeTarget.btn.setAttribute('aria-expanded', 'false');
        }
        activeTarget = null;
    }

    function openPortal(target) {
        ensurePortal();
        if (activeTarget === target && portalEl.classList.contains('open')) {
            closePortal();
            return;
        }
        if (activeTarget) {
            activeTarget.btn.setAttribute('aria-expanded', 'false');
        }
        activeTarget = target;
        target.btn.setAttribute('aria-expanded', 'true');
        searchInputEl.value = '';
        renderCountryList('');
        portalEl.classList.add('open');
        positionPortal();
        setTimeout(() => searchInputEl.focus(), 10);
    }

    function isPhoneInput(el) {
        if (!el || !el.tagName || el.tagName.toLowerCase() !== 'input') return false;
        if (el.dataset.noCountryCode === 'true') return false;

        const type = (el.type || '').toLowerCase();
        const name = (el.name || '').toLowerCase();
        const id = (el.id || '').toLowerCase();

        if (['hidden', 'checkbox', 'radio', 'email', 'password', 'number', 'date', 'time', 'file', 'submit', 'button'].includes(type)) {
            return false;
        }
        if (name === 'search' || name.includes('search') || id.includes('search') || el.classList.contains('topbar-search-input') || el.classList.contains('cc-search-input')) {
            return false;
        }
        if (name === 'email' || id === 'loginemail') {
            return false;
        }

        return type === 'tel' ||
               name === 'mobile' ||
               name === 'phone' ||
               name.includes('mobile') ||
               name.includes('phone') ||
               id === 'mobile' ||
               id === 'phone' ||
               el.classList.contains('phone-input');
    }

    const nativeValueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

    function enhancePhoneInput(el) {
        if (!isPhoneInput(el) || el.dataset.ccEnhanced === 'true') return;
        el.dataset.ccEnhanced = 'true';

        // Remove inline JS truncation attribute that restricts foreign lengths
        if (el.hasAttribute('oninput')) {
            el.removeAttribute('oninput');
        }
        const isSmall = el.classList.contains('form-control-sm');

        // Parse initial value (supports "+971501234567" and "9876543210")
        const initialRaw = nativeValueDesc.get.call(el);
        const initialParsed = parsePhoneWithCode(initialRaw);
        let currentCode = initialParsed.code || '+91';

        const wrap = document.createElement('div');
        wrap.className = 'cc-phone-wrap' + (isSmall ? ' cc-sm' : '');

        // Preserve inline display/width context safely
        if (el.parentNode) {
            el.parentNode.insertBefore(wrap, el);
        }

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cc-code-btn';
        btn.setAttribute('aria-expanded', 'false');
        btn.title = 'Select Country Code';

        const codeTextSpan = document.createElement('span');
        codeTextSpan.textContent = currentCode;

        const caretSpan = document.createElement('span');
        caretSpan.className = 'cc-code-caret';
        caretSpan.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';

        btn.appendChild(codeTextSpan);
        btn.appendChild(caretSpan);

        let hiddenCodeInput = null;
        if (el.name) {
            hiddenCodeInput = document.createElement('input');
            hiddenCodeInput.type = 'hidden';
            hiddenCodeInput.name = `country_codes[${el.name}]`;
            hiddenCodeInput.value = currentCode;
        }

        el.classList.add('cc-phone-field');
        el.setAttribute('inputmode', 'numeric');
        el.dataset.countryCode = currentCode;

        wrap.appendChild(btn);
        wrap.appendChild(el);
        if (hiddenCodeInput) {
            wrap.appendChild(hiddenCodeInput);
        }

        function syncConstraints() {
            const isIndia = currentCode === '+91';
            const maxLen = isIndia ? 10 : 15;
            el.setAttribute('maxlength', String(maxLen));

            if (el.hasAttribute('pattern')) {
                el.setAttribute('pattern', isIndia ? '[0-9]{10}' : '[0-9]{6,15}');
                el.title = isIndia
                    ? 'Please enter a valid 10-digit mobile number'
                    : 'Please enter a valid 6 to 15 digit mobile number';
            }

            let val = nativeValueDesc.get.call(el).replace(/\D/g, '');
            if (isIndia && val.length > 10) {
                val = val.slice(0, 10);
            } else if (!isIndia && val.length > 15) {
                val = val.slice(0, 15);
            }
            if (nativeValueDesc.get.call(el) !== val) {
                nativeValueDesc.set.call(el, val);
            }

            // Update friendly placeholder if placeholder mentions 10-digit
            const origPh = el.dataset.origPlaceholder ?? (el.getAttribute('placeholder') || '');
            if (!el.dataset.origPlaceholder) {
                el.dataset.origPlaceholder = origPh;
            }
            if (isIndia) {
                if (origPh) el.setAttribute('placeholder', origPh);
            } else if (origPh.toLowerCase().includes('10-digit')) {
                el.setAttribute('placeholder', 'Mobile number');
            }
        }

        function setCode(newCode, focusInput = false) {
            currentCode = newCode || '+91';
            codeTextSpan.textContent = currentCode;
            el.dataset.countryCode = currentCode;
            if (hiddenCodeInput) {
                hiddenCodeInput.value = currentCode;
            }
            syncConstraints();
            if (focusInput) {
                el.focus();
            }
        }

        // Apply initial parsed value & constraints
        if (initialRaw) {
            nativeValueDesc.set.call(el, initialParsed.local);
        }
        syncConstraints();

        // Intercept programmatic .value updates (e.g. autofill from travel partner / customer click)
        Object.defineProperty(el, 'value', {
            configurable: true,
            get() {
                return nativeValueDesc.get.call(this);
            },
            set(newVal) {
                const strVal = (newVal ?? '').toString();
                if (strVal.trim().startsWith('+') || strVal.replace(/\D/g, '').length > 10) {
                    const p = parsePhoneWithCode(strVal);
                    if (p.detected) {
                        setCode(p.code, false);
                    }
                    nativeValueDesc.set.call(this, p.local);
                } else {
                    const digits = strVal.replace(/\D/g, '');
                    nativeValueDesc.set.call(this, digits);
                }
                syncConstraints();
            }
        });

        const controllerObj = {
            wrap,
            btn,
            input: el,
            getCode: () => currentCode,
            setCode
        };

        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openPortal(controllerObj);
        });
    }

    // Global digits-only enforcement respecting current country code max length (10 for India, 15 for international)
    document.addEventListener('input', function(e) {
        if (isPhoneInput(e.target)) {
            const maxLen = (e.target.dataset.countryCode || '+91') === '+91' ? 10 : 15;
            const raw = e.target.value;
            if (raw.trim().startsWith('+')) {
                const parsed = parsePhoneWithCode(raw);
                if (parsed.detected && e.target.dataset.ccEnhanced === 'true') {
                    // Use setter to switch code & extract local digits
                    e.target.value = raw;
                    return;
                }
            }
            const clean = raw.replace(/[^0-9]/g, '').slice(0, maxLen);
            if (raw !== clean) {
                e.target.value = clean;
            }
        }
    }, true);

    document.addEventListener('keypress', function(e) {
        if (isPhoneInput(e.target)) {
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            const maxLen = (e.target.dataset.countryCode || '+91') === '+91' ? 10 : 15;
            if (e.key && e.key.length === 1 && !/[0-9]/.test(e.key)) {
                e.preventDefault();
                return false;
            }
            if (e.target.value.length >= maxLen && e.target.selectionStart === e.target.selectionEnd) {
                e.preventDefault();
                return false;
            }
        }
    }, true);

    document.addEventListener('paste', function(e) {
        if (isPhoneInput(e.target)) {
            setTimeout(function() {
                const val = e.target.value;
                if (val.trim().startsWith('+')) {
                    e.target.value = val;
                    return;
                }
                const maxLen = (e.target.dataset.countryCode || '+91') === '+91' ? 10 : 15;
                e.target.value = val.replace(/[^0-9]/g, '').slice(0, maxLen);
            }, 10);
        }
    }, true);

    // Helper for JS fetch modals (returns clean 10-digit for +91, or +<code><number> for international)
    window.vaishnaviGetFullPhone = function(elOrId) {
        const el = typeof elOrId === 'string' ? document.getElementById(elOrId) : elOrId;
        if (!el) return '';
        const digits = (el.value || '').replace(/\D/g, '');
        if (!digits) return '';
        const code = el.dataset.countryCode || '+91';
        if (code === '+91') {
            if (digits.length === 12 && digits.startsWith('91')) return digits.slice(2);
            if (digits.length === 11 && digits.startsWith('0')) return digits.slice(1);
            return digits;
        }
        return code + digits.replace(/^0+/, '');
    };

    window.vaishnaviInitCountryPhones = function(root = document) {
        root.querySelectorAll('input').forEach(enhancePhoneInput);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => window.vaishnaviInitCountryPhones());
    } else {
        window.vaishnaviInitCountryPhones();
    }

    // Observe dynamically inserted phone inputs
    if (window.MutationObserver && document.body) {
        const observer = new MutationObserver(function(mutations) {
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType === 1) {
                        if (node.tagName === 'INPUT') {
                            enhancePhoneInput(node);
                        } else if (node.querySelectorAll) {
                            node.querySelectorAll('input').forEach(enhancePhoneInput);
                        }
                    }
                }
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }
})();
</script>
