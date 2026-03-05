// Show notification toast
function showNotif(message, type = 'success') {
    // Remove existing notification if any
    let existingNotification = document.getElementById('notification');
    if (existingNotification) {
        existingNotification.remove();
    }

    // Define configuration for different notification types
    const config = {
        success: {
            icon: 'fa-circle-check',
            iconColor: 'text-green-500',
            borderColor: 'border-green-500',
            title: 'Success'
        },
        danger: {
            icon: 'fa-circle-xmark',
            iconColor: 'text-red-500',
            borderColor: 'border-red-500',
            title: 'Error'
        },
        warning: {
            icon: 'fa-triangle-exclamation',
            iconColor: 'text-yellow-500',
            borderColor: 'border-yellow-500',
            title: 'Warning'
        },
        info: {
            icon: 'fa-circle-info',
            iconColor: 'text-blue-500',
            borderColor: 'border-blue-500',
            title: 'Info'
        }
    };

    const notifConfig = config[type] || config.success;

    // Create the notification element
    let notificationDiv = document.createElement('div');
    notificationDiv.id = 'notification';
    notificationDiv.className = `fixed top-5 right-5 transform translate-x-full transition-transform duration-300 z-50 bg-[#1e162e] border-l-4 ${notifConfig.borderColor} text-white px-6 py-4 rounded shadow-2xl flex items-center gap-3 border border-purple-500/20`;
    
    notificationDiv.innerHTML = `
        <i class="fa-solid ${notifConfig.icon} ${notifConfig.iconColor} text-xl"></i>
        <div>
            <h4 class="font-bold text-sm">${notifConfig.title}</h4>
            <p class="text-xs text-gray-300">${message}</p>
        </div>
    `;

    // Append to body
    document.body.appendChild(notificationDiv);

    // Slide in animation (remove translate-x-full)
    setTimeout(() => {
        notificationDiv.classList.remove('translate-x-full');
    }, 10);

    // Auto remove after 5 seconds
    setTimeout(() => {
        notificationDiv.classList.add('translate-x-full');
        setTimeout(() => notificationDiv.remove(), 300);
    }, 5000);
}

// Show notification on URL parameters
const urlParams = new URLSearchParams(window.location.search);

if (urlParams.has('msg')) {
    let message = urlParams.get('msg');
    showNotif(message, 'success');
}
if (urlParams.has('error')) {
    let message = urlParams.get('error');
    showNotif(message, 'danger');
}
if (urlParams.has('info')) {
    let message = urlParams.get('info');
    showNotif(message, 'info');
}
if (urlParams.has('warning')) {
    let message = urlParams.get('warning');
    showNotif(message, 'warning');
}

// Clean URL
if (window.location.search) {
    window.history.replaceState({}, document.title, window.location.pathname);
}