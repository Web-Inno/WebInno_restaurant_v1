
@once

<style>
    /* Page entrance */
    @keyframes rmPageEnter {
        from {
            opacity: 0;
            transform: translateY(12px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Page exit */
    @keyframes rmPageLeave {
        from {
            opacity: 1;
            transform: translateY(0);
        }

        to {
            opacity: 0;
            transform: translateY(-8px);
        }
    }

    /* Divider entrance */
    @keyframes rmDividerEnter {
        from {
            opacity: 0;
            transform: translateX(-25px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* Wave movement */
    @keyframes rmWaveFloat {
        0%, 100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-8px);
        }
    }

    .rm-page-enter {
        animation: rmPageEnter 450ms ease both;
    }

    .rm-page-leave {
        animation: rmPageLeave 200ms ease both;
        pointer-events: none;
    }

    .rm-auth-divider {
        animation: rmDividerEnter 750ms cubic-bezier(.2,.8,.2,1) both;
    }

    .rm-auth-waves {
        animation: rmWaveFloat 7s ease-in-out infinite;
        transform-origin: center;
    }

    /* Accessibility */
    @media (prefers-reduced-motion: reduce) {
        .rm-page-enter,
        .rm-page-leave,
        .rm-auth-divider,
        .rm-auth-waves {
            animation: none !important;
        }
    }
</style>


<script>
(function () {

    // Prevent duplicate event listeners
    if (window.rmTransitionInitialized) return;

    window.rmTransitionInitialized = true;

    document.addEventListener('click', function (event) {

        const link = event.target.closest(
            'a[data-page-transition]'
        );

        if (!link || event.defaultPrevented) return;

        // Normal browser click only
        if (
            event.button !== 0 ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey ||
            (link.target && link.target !== '_self') ||
            link.hasAttribute('download')
        ) {
            return;
        }

        const destination = new URL(
            link.href,
            window.location.href
        );

        // Don't animate external links
        if (destination.origin !== window.location.origin) {
            return;
        }

        // Don't animate same-page links
        if (
            destination.pathname === window.location.pathname &&
            destination.search === window.location.search
        ) {
            return;
        }

        // Respect reduced motion preferences
        if (
            window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches
        ) {
            return;
        }

        event.preventDefault();

        // Prevent repeated clicks
        if (document.body.classList.contains('rm-page-leave')) {
            return;
        }

        document.body.classList.remove('rm-page-enter');

        document.body.classList.add('rm-page-leave');

        // Navigate after exit animation
        window.setTimeout(function () {

            window.location.assign(destination.href);

        }, 200);

    });

})();
</script>

@endonce
