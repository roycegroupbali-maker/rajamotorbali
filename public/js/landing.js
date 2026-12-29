document.documentElement.classList.add('js');

// Muncul bertahap saat di-scroll.
const observer = new IntersectionObserver(entries => entries.forEach(entry => {
    if (entry.isIntersecting) {
        entry.target.classList.add('show');
        observer.unobserve(entry.target);
    }
}), { threshold: 0.1 });
document.querySelectorAll('section h2, section .grid > *, section > .box').forEach((el, i) => {
    // Bungkus animasi terpisah dari efek hover.
    el.classList.add('reveal');
    el.style.transitionDelay = (i % 4) * 90 + 'ms';
    el.addEventListener('transitionend', () => { el.classList.remove('reveal', 'show'); el.style.transitionDelay = ''; }, { once: true });
    observer.observe(el);
});

document.querySelectorAll('[data-map]').forEach(button => button.onclick = () => {
    document.getElementById('map').src = button.dataset.map;
    document.querySelectorAll('[data-map]').forEach(b => b.classList.toggle('on', b === button));
});
