const pad = (n) => String(n).padStart(2, '0');

export function toYmd(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function addDays(date, days) {
    const result = new Date(date);
    result.setDate(result.getDate() + days);

    return result;
}

export function parseDateTime(value) {
    // 'YYYY-MM-DD HH:mm:ss' → Date lokal
    const [date, time = '00:00:00'] = value.split(' ');
    const [y, m, d] = date.split('-').map(Number);
    const [h, i, s] = time.split(':').map(Number);

    return new Date(y, m - 1, d, h, i, s);
}

export function formatDate(ymd) {
    const [y, m, d] = ymd.split('-').map(Number);

    return new Date(y, m - 1, d).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

export function formatDateTime(value) {
    const [date, time] = value.split(' ');

    return `${formatDate(date)}, ${time.slice(0, 5)}`;
}