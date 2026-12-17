<?php

declare(strict_types=1);

const MAIN_PAGES = ['home', 'packages', 'explaining', 'visuals', 'units', 'docs', 'playground', 'pricing'];
const GUIDE_PAGES = [
    'getting-started',
    'grammar',
    'functions',
    'errors',
    'limits',
    'api',
    'units-guide',
    'explaining-steps',
    'explaining-translations',
    'explaining-equations',
    'explaining-pde-2d',
    'explaining-pde-elliptic-2d',
    'explaining-pde-coupled',
    'explaining-pde-wave-2d',
    'explaining-bvp',
    'explaining-systems',
    'explaining-matrices',
    'explaining-calculus',
    'explaining-area',
    'explaining-roots',
    'explaining-statistics',
    'visuals-plots',
    'visuals-rendering',
    'visuals-analysis',
];

function canonicalUrl(string $page): string
{
    return 'https://mathphp.com/' . ($page === 'home' ? '' : '?page=' . rawurlencode($page));
}
