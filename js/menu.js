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

// Startpagina: zodra de hero uit beeld schuift, toont de header de amberkleurige hulpknop.
const hero = document.querySelector('.has-hero .hero');

if (hero) {
    const header = document.querySelector('.site-header');

    new IntersectionObserver(
        ([entry]) => header.classList.toggle('is-scrolled', !entry.isIntersecting),
        { rootMargin: '-80px 0px 0px' },
    ).observe(hero);
}
