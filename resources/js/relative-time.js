const timezone = 'Asia/Jakarta';
const monthNames = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const dayNames = [
    'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu',
];

const formatter = new Intl.DateTimeFormat('en-CA', {
    timeZone: timezone,
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: 'numeric',
    minute: 'numeric',
    second: 'numeric',
});

function parts(date) {
    return Object.fromEntries(formatter.formatToParts(date).map(({ type, value }) => [type, Number(value)]));
}

function jakartaDate(date) {
    const value = parts(date);
    return new Date(Date.UTC(value.year, value.month - 1, value.day, value.hour, value.minute, value.second));
}

function titleFor(date) {
    const value = parts(date);
    const local = jakartaDate(date);
    return `${dayNames[local.getUTCDay()]}, ${String(value.day).padStart(2, '0')} ${monthNames[value.month - 1]} ${value.year} · ${String(value.hour).padStart(2, '0')}.${String(value.minute).padStart(2, '0')} WIB`;
}

function labelFor(date) {
    const now = jakartaDate(new Date());
    const value = jakartaDate(date);
    const seconds = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));

    if (seconds < 60) return 'Baru saja';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes} menit yang lalu`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours} jam yang lalu`;
    const days = Math.floor(hours / 24);
    if (days <= 7) return `${days} hari yang lalu`;
    if (value.getUTCFullYear() === now.getUTCFullYear()) {
        return `${value.getUTCDate()} ${monthNames[value.getUTCMonth()]}`;
    }
    return `${value.getUTCDate()} ${monthNames[value.getUTCMonth()]} ${value.getUTCFullYear()}`;
}

export function refreshRelativeTimes() {
    document.querySelectorAll('[data-relative-time]').forEach((element) => {
        const date = new Date(element.dateTime);
        if (Number.isNaN(date.getTime())) return;
        element.textContent = labelFor(date);
        element.title = titleFor(date);
    });
}

refreshRelativeTimes();
window.setInterval(refreshRelativeTimes, 60_000);
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') refreshRelativeTimes();
});
