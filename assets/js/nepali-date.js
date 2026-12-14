(function (global) {
    'use strict';

    const MONTHS_NP = [
        'बैशाख', 'जेठ', 'असार', 'साउन', 'भदौ', 'असोज',
        'कार्तिक', 'मंसिर', 'पुस', 'माघ', 'फागुन', 'चैत'
    ];

    const WEEKDAYS_NP = [
        'आइतबार', 'सोमबार', 'मंगलबार', 'बुधबार',
        'बिहिबार', 'शुक्रबार', 'शनिबार'
    ];

    const DEVANAGARI_DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    const YEAR_DATA = {
        2075: ['2018-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2076: ['2019-04-14', [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30]],
        2077: ['2020-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]],
        2078: ['2021-04-14', [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30]],
        2079: ['2022-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2080: ['2023-04-14', [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30]],
        2081: ['2024-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31]],
        2082: ['2025-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2083: ['2026-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2084: ['2027-04-14', [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30]],
        2085: ['2028-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]],
        2086: ['2029-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2087: ['2030-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2088: ['2031-04-14', [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30]],
        2089: ['2032-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]],
        2090: ['2033-04-14', [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30]]
    };

    const FALLBACK_MONTH_DAYS = [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30];
    const YEAR_KEYS = Object.keys(YEAR_DATA).map(Number).sort((a, b) => a - b);
    const MS_PER_DAY = 86400000;

    function toDevanagariDigits(value) {
        return String(value == null ? '' : value).replace(/[0-9]/g, d => DEVANAGARI_DIGITS[Number(d)]);
    }

    function getYearDays(bsYear) {
        return YEAR_DATA[bsYear] ? YEAR_DATA[bsYear][1] : FALLBACK_MONTH_DAYS;
    }

    function parseUtcDayMs(ymd) {
        const parts = ymd.split('-').map(Number);
        return Date.UTC(parts[0], parts[1] - 1, parts[2]);
    }

    function getNepalDateParts(input) {
        let dt;
        if (!input) {
            dt = new Date();
        } else if (input instanceof Date) {
            dt = input;
        } else {
            const raw = String(input).trim();
            // Handle MySQL "YYYY-MM-DD HH:MM:SS" or ISO strings reliably
            const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::(\d{2}))?)?$/);
            if (m) {
                const y = Number(m[1]), mo = Number(m[2]), d = Number(m[3]);
                const hh = Number(m[4] || 0), mm = Number(m[5] || 0), ss = Number(m[6] || 0);
                const dayMs = Date.UTC(y, mo - 1, d);
                return {
                    dayMs,
                    weekday: new Date(dayMs).getUTCDay(),
                    hh: String(hh).padStart(2, '0'),
                    mm: String(mm).padStart(2, '0'),
                    ss: String(ss).padStart(2, '0')
                };
            }
            dt = new Date(raw);
        }

        if (isNaN(dt.getTime())) return null;

        // Convert timestamp into Nepal Time (UTC+05:45)
        const npt = new Date(dt.getTime() + (345 * 60000));
        const dayMs = Date.UTC(npt.getUTCFullYear(), npt.getUTCMonth(), npt.getUTCDate());
        return {
            dayMs,
            weekday: npt.getUTCDay(),
            hh: String(npt.getUTCHours()).padStart(2, '0'),
            mm: String(npt.getUTCMinutes()).padStart(2, '0'),
            ss: String(npt.getUTCSeconds()).padStart(2, '0')
        };
    }

    function adToBs(adInput) {
        const parts = getNepalDateParts(adInput);
        if (!parts) return null;

        const targetMs = parts.dayMs;
        let bsYear = null;
        let daysOffset = 0;

        for (let i = YEAR_KEYS.length - 1; i >= 0; i--) {
            const yr = YEAR_KEYS[i];
            const startMs = parseUtcDayMs(YEAR_DATA[yr][0]);
            if (targetMs >= startMs) {
                bsYear = yr;
                daysOffset = Math.round((targetMs - startMs) / MS_PER_DAY);
                break;
            }
        }

        if (bsYear === null) {
            bsYear = YEAR_KEYS[0];
            let cursorMs = parseUtcDayMs(YEAR_DATA[bsYear][0]);
            while (targetMs < cursorMs && bsYear > 1970) {
                bsYear--;
                const yrDays = getYearDays(bsYear).reduce((a, b) => a + b, 0);
                cursorMs -= yrDays * MS_PER_DAY;
            }
            daysOffset = Math.max(0, Math.round((targetMs - cursorMs) / MS_PER_DAY));
        }

        let monthDays = getYearDays(bsYear);
        let bsMonth = 1;
        while (daysOffset >= monthDays[bsMonth - 1]) {
            daysOffset -= monthDays[bsMonth - 1];
            bsMonth++;
            if (bsMonth > 12) {
                bsYear++;
                bsMonth = 1;
                monthDays = getYearDays(bsYear);
            }
        }

        const bsDay = daysOffset + 1;
        const timeHm = `${parts.hh}:${parts.mm}`;
        return {
            year: bsYear,
            month: bsMonth,
            day: bsDay,
            yearNp: toDevanagariDigits(bsYear),
            monthName: MONTHS_NP[bsMonth - 1] || '',
            dayNp: toDevanagariDigits(bsDay),
            weekday: WEEKDAYS_NP[parts.weekday] || '',
            weekdayIndex: parts.weekday,
            hh: parts.hh,
            mm: parts.mm,
            ss: parts.ss,
            timeHm,
            timeHmNp: toDevanagariDigits(timeHm)
        };
    }

    function bsToAd(bsYear, bsMonth, bsDay) {
        const y = Number(bsYear), m = Number(bsMonth), d = Number(bsDay);
        if (!y || m < 1 || m > 12 || d < 1 || d > 32) return null;

        let startMs;
        const firstYr = YEAR_KEYS[0];
        const lastYr = YEAR_KEYS[YEAR_KEYS.length - 1];

        if (YEAR_DATA[y]) {
            startMs = parseUtcDayMs(YEAR_DATA[y][0]);
        } else if (y < firstYr) {
            startMs = parseUtcDayMs(YEAR_DATA[firstYr][0]);
            for (let yr = firstYr - 1; yr >= y; yr--) {
                startMs -= getYearDays(yr).reduce((a, b) => a + b, 0) * MS_PER_DAY;
            }
        } else {
            startMs = parseUtcDayMs(YEAR_DATA[lastYr][0]);
            for (let yr = lastYr; yr < y; yr++) {
                startMs += getYearDays(yr).reduce((a, b) => a + b, 0) * MS_PER_DAY;
            }
        }

        const monthDays = getYearDays(y);
        let offset = 0;
        for (let idx = 1; idx < m; idx++) {
            offset += monthDays[idx - 1];
        }
        offset += Math.min(d, monthDays[m - 1]) - 1;

        const out = new Date(startMs + offset * MS_PER_DAY);
        const yy = out.getUTCFullYear();
        const mm = String(out.getUTCMonth() + 1).padStart(2, '0');
        const dd = String(out.getUTCDate()).padStart(2, '0');
        return `${yy}-${mm}-${dd}`;
    }

    function format(adInput, options) {
        if (adInput === null || adInput === undefined || adInput === '') return '';
        const opts = options || {};
        const bs = adToBs(adInput);
        if (!bs) return '';

        let text = `${bs.yearNp} ${bs.monthName} ${bs.dayNp}`;
        if (opts.weekday && bs.weekday) {
            text = `${bs.weekday}, ${text}`;
        }
        if (opts.time) {
            text += ` • ${bs.timeHmNp}`;
        }
        return text;
    }

    function currentBsDate(withWeekday) {
        return format(new Date(), { weekday: withWeekday !== false });
    }

    function attachPicker(inputEl) {
        if (!inputEl || inputEl.dataset.bsAttached) return;
        inputEl.dataset.bsAttached = '1';

        const wrap = document.createElement('div');
        wrap.className = 'mt-2 rounded-lg border border-slate-700/70 bg-slate-900/70 p-2.5 space-y-2';

        const badge = document.createElement('div');
        badge.className = 'text-xs font-semibold text-emerald-400';

        const row = document.createElement('div');
        row.className = 'grid grid-cols-3 gap-1.5';

        const ySel = document.createElement('select');
        ySel.className = 'select !py-1 !px-2 !text-xs';
        YEAR_KEYS.forEach(yr => {
            const opt = document.createElement('option');
            opt.value = String(yr);
            opt.textContent = toDevanagariDigits(yr);
            ySel.appendChild(opt);
        });

        const mSel = document.createElement('select');
        mSel.className = 'select !py-1 !px-2 !text-xs';
        MONTHS_NP.forEach((mName, idx) => {
            const opt = document.createElement('option');
            opt.value = String(idx + 1);
            opt.textContent = mName;
            mSel.appendChild(opt);
        });

        const dSel = document.createElement('select');
        dSel.className = 'select !py-1 !px-2 !text-xs';

        function fillDays(yr, mo, selectedDay) {
            const maxDays = getYearDays(Number(yr))[Number(mo) - 1] || 30;
            dSel.innerHTML = '';
            for (let d = 1; d <= maxDays; d++) {
                const opt = document.createElement('option');
                opt.value = String(d);
                opt.textContent = toDevanagariDigits(d);
                dSel.appendChild(opt);
            }
            dSel.value = String(Math.min(selectedDay || 1, maxDays));
        }

        function syncFromAd() {
            const val = inputEl.value;
            const bs = adToBs(val || new Date());
            if (!bs) return;
            if (!YEAR_DATA[bs.year]) {
                ySel.value = String(YEAR_KEYS[0]);
            } else {
                ySel.value = String(bs.year);
            }
            mSel.value = String(bs.month);
            fillDays(ySel.value, mSel.value, bs.day);
            badge.textContent = val
                ? `बि.सं. मिति: ${bs.weekday}, ${bs.yearNp} ${bs.monthName} ${bs.dayNp}`
                : `आज (बि.सं.): ${bs.weekday}, ${bs.yearNp} ${bs.monthName} ${bs.dayNp}`;
        }

        function pushToAd() {
            const adYmd = bsToAd(ySel.value, mSel.value, dSel.value);
            if (!adYmd) return;
            if (inputEl.type === 'datetime-local') {
                const timePart = (inputEl.value && inputEl.value.includes('T'))
                    ? inputEl.value.split('T')[1].slice(0, 5)
                    : '12:00';
                inputEl.value = `${adYmd}T${timePart}`;
            } else {
                inputEl.value = adYmd;
            }
            syncFromAd();
        }

        ySel.addEventListener('change', () => {
            fillDays(ySel.value, mSel.value, Number(dSel.value) || 1);
            pushToAd();
        });
        mSel.addEventListener('change', () => {
            fillDays(ySel.value, mSel.value, Number(dSel.value) || 1);
            pushToAd();
        });
        dSel.addEventListener('change', pushToAd);
        inputEl.addEventListener('change', syncFromAd);

        row.appendChild(ySel);
        row.appendChild(mSel);
        row.appendChild(dSel);
        wrap.appendChild(badge);
        wrap.appendChild(row);
        inputEl.insertAdjacentElement('afterend', wrap);
        syncFromAd();
    }

    global.NepaliDate = {
        months: MONTHS_NP,
        weekdays: WEEKDAYS_NP,
        yearKeys: YEAR_KEYS,
        getYearDays,
        toDevanagariDigits,
        adToBs,
        bsToAd,
        format,
        currentBsDate,
        attachPicker
    };
})(window);
