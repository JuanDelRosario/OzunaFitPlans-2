document.addEventListener('DOMContentLoaded', () => {
    const authSection = document.getElementById('auth-section');
    const loginTab = document.getElementById('tab-login');
    const registerTab = document.getElementById('tab-register');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const navLogin = document.getElementById('nav-login');
    const heroRegister = document.getElementById('hero-register');

    if (!authSection || !loginTab || !registerTab || !loginForm || !registerForm) {
        return;
    }
    

    function switchTab(mode) {
        if (mode === 'register') {
            registerTab.classList.add('active');
            loginTab.classList.remove('active');
            registerForm.classList.remove('hidden');
            loginForm.classList.add('hidden');
        } else {
            loginTab.classList.add('active');
            registerTab.classList.remove('active');
            loginForm.classList.remove('hidden');
            registerForm.classList.add('hidden');
        }
    }

    function showAuth(mode = 'login') {
        authSection.classList.remove('hidden');
        switchTab(mode);
        authSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    loginTab.addEventListener('click', () => switchTab('login'));
    registerTab.addEventListener('click', () => switchTab('register'));

    navLogin?.addEventListener('click', (event) => {
        event.preventDefault();
        showAuth('login');
    });

    heroRegister?.addEventListener('click', (event) => {
        event.preventDefault();
        showAuth('register');
    });
});
