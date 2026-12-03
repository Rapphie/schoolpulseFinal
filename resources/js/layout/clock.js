// Live Philippine clock shown in the topbar.

// Function to update Philippine time and date
function updatePhilippineTime() {
    const options = {
        timeZone: 'Asia/Manila',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    };
    const dateOptions = {
        timeZone: 'Asia/Manila',
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    };
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-PH', options);
    const dateString = now.toLocaleDateString('en-PH', dateOptions);
    const timeElement = document.getElementById('ph-time');
    if (timeElement) {
        timeElement.innerHTML =
            '<div class="text-end">' + timeString + '</div>' +
            '<div class="small">' + dateString + ' (PHT)</div>';
    }
}

// Update time immediately and then every second
updatePhilippineTime();
setInterval(updatePhilippineTime, 1000);
