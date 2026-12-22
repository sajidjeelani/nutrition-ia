/** Motion and navigation enhancements for the public website only. */
export function initMarketing(bootstrap) {
    if (!document.body.classList.contains('marketing-site')) return;

    document.documentElement.classList.add('marketing-document');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const header = document.querySelector('.marketing-header');
    let scrollScheduled = false;
    const updateHeader = () => {
        header?.classList.toggle('is-scrolled', window.scrollY > 12);
        scrollScheduled = false;
    };
    updateHeader();
    window.addEventListener('scroll', () => {
        if (scrollScheduled) return;
        scrollScheduled = true;
        window.requestAnimationFrame(updateHeader);
    }, { passive: true });

    const navigation = document.getElementById('marketing-navigation');
    navigation?.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!link || !navigation.classList.contains('show')) return;
        const destination = new URL(link.href);
        if (destination.origin !== window.location.origin || destination.pathname !== window.location.pathname) return;
        navigation.addEventListener('hidden.bs.collapse', () => {
            document.getElementById(destination.hash.slice(1))?.scrollIntoView({
                behavior: reducedMotion.matches ? 'instant' : 'smooth',
            });
        }, { once: true });
        bootstrap.Collapse.getOrCreateInstance(navigation, { toggle: false }).hide();
    });
    navigation?.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !navigation.classList.contains('show')) return;
        navigation.addEventListener('hidden.bs.collapse', () => {
            document.querySelector('[aria-controls="marketing-navigation"]')?.focus();
        }, { once: true });
        bootstrap.Collapse.getOrCreateInstance(navigation, { toggle: false }).hide();
    });

    function revealDestination() {
        const destination = document.getElementById(window.location.hash.slice(1));
        if (destination?.tagName === 'DETAILS') destination.open = true;
    }
    window.addEventListener('hashchange', revealDestination);
    revealDestination();

    if (!('IntersectionObserver' in window)) return;
    const targets = document.querySelectorAll('.marketing-section-heading, .marketing-centered-heading, .marketing-benefit, .marketing-feature, .marketing-workflow li, .marketing-start-steps li, .marketing-dashboard, .marketing-final-cta__inner, .marketing-product-frame, .marketing-plan-card, .marketing-journey-step, .marketing-processing > div, .marketing-value-strip > div');
    let observer;
    function reveal(element) {
        element.classList.add('is-revealed');
        observer?.unobserve(element);
    }
    function configureReveals() {
        observer?.disconnect();
        if (reducedMotion.matches) {
            targets.forEach(reveal);
            return;
        }
        observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) reveal(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -20px 0px' });
        targets.forEach((element) => {
            element.dataset.reveal = '';
            if (element.classList.contains('is-revealed') || element.getBoundingClientRect().top < window.innerHeight - 20) {
                reveal(element);
                return;
            }
            const siblings = [...element.parentElement.children];
            element.style.setProperty('--reveal-delay', `${(siblings.indexOf(element) % 3) * 55}ms`);
            element.classList.add('will-reveal');
            observer.observe(element);
        });
    }
    configureReveals();
    reducedMotion.addEventListener('change', configureReveals);
    document.addEventListener('focusin', (event) => {
        const target = event.target.closest('[data-reveal]');
        if (target) reveal(target);
    });
}
