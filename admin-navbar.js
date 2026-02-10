// admin-navbar.js
// Handles live IST time display and lightweight weather fetch

function updateAdminTime() {
    try {
        const now = new Date();
        const opts = { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: 'Asia/Kolkata' };
        const formatter = new Intl.DateTimeFormat('en-GB', opts);
        const formatted = formatter.format(now);
        const timeEl = document.getElementById('admin-time');
        if (timeEl) timeEl.textContent = formatted.replace(',', ' |');
    } catch (e) {
        // silent fallback
    }
}

function setProfileFallbacks() {
    document.querySelectorAll('#admin-profile-image').forEach(img => {
        img.addEventListener('error', function () {
            this.removeEventListener('error', arguments.callee);
            this.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"><rect width="100%" height="100%" fill="%23e9ecef"/><text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" font-size="36" fill="%23888">👤</text></svg>';
        });
    });
}

function fetchWeather() {
    const weatherEl = document.getElementById('admin-weather');
    if (!weatherEl) return;

    // Non-blocking fetch to wttr.in (lightweight, no API key)
    fetch('https://wttr.in/Kolkata?format=j1')
        .then(r => r.json())
        .then(data => {
            try {
                const current = data.current_condition && data.current_condition[0];
                if (!current) throw new Error('no-data');
                const tempC = current.temp_C;
                const icon = (current.weatherIconUrl && current.weatherIconUrl[0] && current.weatherIconUrl[0].value) || '';
                weatherEl.innerHTML = (icon ? '<img src="' + icon + '" alt="w" class="weather-icon"> ' : '') + tempC + '°C, Kolkata';
            } catch (e) {
                weatherEl.textContent = 'Weather unavailable';
            }
        })
        .catch(() => {
            weatherEl.textContent = 'Weather unavailable';
        });
}

document.addEventListener('DOMContentLoaded', function () {
    updateAdminTime();
    setInterval(updateAdminTime, 1000);
    setProfileFallbacks();
    // fetch weather after short delay to avoid blocking
    setTimeout(fetchWeather, 500);
});
