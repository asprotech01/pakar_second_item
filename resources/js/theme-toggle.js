// Theme Toggle Manager
(() => {
    const applyTheme = (isDark) => {
        if (isDark) {
            document.documentElement.classList.add('dark');
            document.cookie = 'dark-mode=1;path=/;max-age=31536000;SameSite=Lax';
            localStorage.setItem('theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark');
            document.cookie = 'dark-mode=0;path=/;max-age=31536000;SameSite=Lax';
            localStorage.setItem('theme', 'light');
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('theme-toggle');
        if (!toggleBtn) return;

        toggleBtn.addEventListener('click', () => {
            const isDark = document.documentElement.classList.contains('dark');
            applyTheme(!isDark);
        });
    });
})();
