(function () {
    'use strict';

    var badge = document.querySelector('.wsb-verified-badge');
    if (!badge) return;

    var tooltip = badge.querySelector('.wsb-verified-badge__tooltip');
    if (!tooltip) return;

    badge.addEventListener('mouseenter', function () {
        tooltip.style.opacity = '1';
        tooltip.style.visibility = 'visible';
        tooltip.style.transform = 'translateY(0)';
    });

    badge.addEventListener('mouseleave', function () {
        tooltip.style.opacity = '0';
        tooltip.style.visibility = 'hidden';
        tooltip.style.transform = 'translateY(4px)';
    });

    // Keyboard accessibility.
    badge.addEventListener('focus', function () {
        tooltip.style.opacity = '1';
        tooltip.style.visibility = 'visible';
    });

    badge.addEventListener('blur', function () {
        tooltip.style.opacity = '0';
        tooltip.style.visibility = 'hidden';
    });
})();
