<?php
$brandVariant = isset($brandVariant) && $brandVariant === 'light' ? 'light' : 'dark';
$brandContext = isset($brandContext)
    && in_array($brandContext, ['navbar', 'auth', 'footer', 'print'], true)
    ? $brandContext
    : 'navbar';
$brandId = 'brand-' . bin2hex(random_bytes(4));
?>
<div
    class="brand-logo brand-logo--<?= $brandVariant ?> brand-logo--<?= $brandContext ?>"
    role="img"
    aria-label="VĂN TOÀN - CÔNG TY TNHH VĂN TOÀN"
>
    <svg
        class="brand-mark"
        xmlns="http://www.w3.org/2000/svg"
        width="64"
        height="52"
        viewBox="2 3 64 52"
        aria-hidden="true"
        focusable="false"
    >
        <defs>
            <linearGradient id="<?= $brandId ?>-teal" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#0F4C45"/>
                <stop offset=".38" stop-color="#0D9488"/>
                <stop offset=".72" stop-color="#22C55E"/>
                <stop offset="1" stop-color="#84CC16"/>
            </linearGradient>
            <linearGradient id="<?= $brandId ?>-green" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#84CC16"/>
                <stop offset="1" stop-color="#22C55E"/>
            </linearGradient>
            <linearGradient id="<?= $brandId ?>-gold" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#EAB308"/>
                <stop offset="1" stop-color="#CA8A04"/>
            </linearGradient>
            <filter
                id="<?= $brandId ?>-depth"
                x="-15%"
                y="-15%"
                width="130%"
                height="140%"
                color-interpolation-filters="sRGB"
            >
                <feGaussianBlur in="SourceAlpha" stdDeviation="1.1" result="blur"/>
                <feOffset in="blur" dx="0" dy="1" result="offset-blur"/>
                <feComposite
                    in="offset-blur"
                    in2="SourceAlpha"
                    operator="arithmetic"
                    k2="-1"
                    k3="1"
                    result="inner-shadow"
                />
                <feFlood flood-color="#063B35" flood-opacity=".34" result="shadow-color"/>
                <feComposite
                    in="shadow-color"
                    in2="inner-shadow"
                    operator="in"
                    result="inner-shadow-color"
                />
                <feMerge>
                    <feMergeNode in="SourceGraphic"/>
                    <feMergeNode in="inner-shadow-color"/>
                </feMerge>
            </filter>
        </defs>
        <g filter="url(#<?= $brandId ?>-depth)">
            <path
                d="M25 9H59M43 10V49"
                fill="none"
                stroke="url(#<?= $brandId ?>-green)"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="10"
            />
            <path
                d="M8 9 29 49 50 9"
                fill="none"
                stroke="url(#<?= $brandId ?>-teal)"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="10"
            />
            <path
                d="M28 31 Q35 38 43 31"
                fill="none"
                stroke="url(#<?= $brandId ?>-gold)"
                stroke-linecap="round"
                stroke-width="4"
            />
            <path
                d="M12 12 29 44 M28 9h23"
                fill="none"
                stroke="#FFFFFF"
                stroke-linecap="round"
                stroke-opacity=".24"
                stroke-width="1.2"
            />
            <path
                d="M56 9h4"
                fill="none"
                stroke="url(#<?= $brandId ?>-gold)"
                stroke-linecap="round"
                stroke-width="10"
            />
        </g>
    </svg>
    <span class="brand-wordmark">
        <span class="brand-name">VĂN TOÀN</span>
        <span class="brand-subline">CÔNG TY TNHH VĂN TOÀN</span>
    </span>
</div>
