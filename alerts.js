document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const message = params.get('message');
    const type = params.get('type') || 'success';

    if (!message) return;
    

    const modal = document.createElement('div');
    modal.className = `alert-popup ${type}`;
    modal.innerHTML = `
        <div class="alert-popup-content">
            <strong>${message}</strong>
            <button type="button" class="alert-popup-close">×</button>
        </div>
    `;

    document.body.appendChild(modal);

    const closeBtn = modal.querySelector('.alert-popup-close');
    closeBtn.addEventListener('click', () => modal.remove());

    setTimeout(() => modal.remove(), 3200);
});
