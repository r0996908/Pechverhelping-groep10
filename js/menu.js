// Sluit het menu op een gsm na een klik op een link of met Escape.
const menu = document.querySelector('.site-menu');

if (menu) {
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            menu.open = false;
        }
    });

    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
}
