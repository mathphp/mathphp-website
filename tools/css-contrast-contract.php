<?php

declare(strict_types=1);

/**
 * Guard against text that disappears into its own background.
 *
 * The dark theme redefines the palette of an earlier light one. A rule that
 * sets both colours must stay readable (WCAG AA) with the final palette, and
 * palette colours meant for surfaces must not be used for text.
 */
$source = file_get_contents(__DIR__ . '/../public/assets/site.css');
if ($source === false) {
    fwrite(STDERR, "Could not read public/assets/site.css.\n");
    exit(1);
}

$palette = [];
preg_match_all('/:root\{([^}]*)\}/', $source, $roots);
foreach ($roots[1] as $root) {
    preg_match_all('/--([a-z-]+):(#[0-9a-f]{3,6})\b/i', $root, $tokens, PREG_SET_ORDER);
    foreach ($tokens as $token) {
        $palette[$token[1]] = $token[2];
    }
}

$resolve = static function (string $value) use ($palette): ?string {
    if (preg_match('/^var\(--([a-z-]+)\)$/', $value, $match) === 1) {
        $value = $palette[$match[1]] ?? '';
    }
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $value, $match) === 1) {
        $value = "#{$match[1]}{$match[1]}{$match[2]}{$match[2]}{$match[3]}{$match[3]}";
    }

    return preg_match('/^#[0-9a-f]{6}$/i', $value) === 1 ? $value : null;
};
$luminance = static function (string $hex): float {
    $channels = array_map(static function (string $pair): float {
        $channel = hexdec($pair) / 255;

        return $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
    }, str_split(substr($hex, 1), 2));

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
};
$contrast = static function (string $first, string $second) use ($luminance): float {
    $values = [$luminance($first), $luminance($second)];

    return (max($values) + 0.05) / (min($values) + 0.05);
};

$failures = [];
$page = $resolve('var(--paper)');
$ink = $resolve('var(--ink)');
if ($page === null || $ink === null) {
    fwrite(STDERR, "The palette must define --paper and --ink.\n");
    exit(1);
}
// Later rules win, so judge the final declarations of each selector.
$rules = [];
preg_match_all('/([^{}]+)\{([^{}]*)\}/', $source, $matches, PREG_SET_ORDER);
foreach ($matches as $match) {
    foreach (explode(',', trim($match[1])) as $selector) {
        foreach (explode(';', $match[2]) as $declaration) {
            [$property, $value] = array_map('trim', explode(':', $declaration, 2) + [1 => '']);
            if ($property === 'color') {
                $rules[trim($selector)]['color'] = $value;
            } elseif ($property === 'background' || $property === 'background-color') {
                $rules[trim($selector)]['background'] = $value;
            }
        }
    }
}
// Shapes that never contain text.
$decorative = ['.console-status i', '.result-live i', '.eyebrow-dot', '.note-line', '.mini-chart i', '.site-header nav .nav-menu summary.active:after'];
foreach (array_diff_key($rules, array_flip($decorative)) as $selector => $rule) {
    $color = $resolve($rule['color'] ?? '');
    $background = $resolve($rule['background'] ?? '');
    if ($color !== null && $background === null && $contrast($color, $page) < 1.5) {
        $failures[] = "{$selector}: text {$color} disappears on the page background";
    }
    if ($background !== null && $contrast($color ?? $ink, $background) < 4.5) {
        $failures[] = sprintf('%s: %s on %s has contrast %.2f', $selector, $color ?? $ink, $background, $contrast($color ?? $ink, $background));
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Unreadable text in site.css:\n  " . implode("\n  ", $failures) . "\n");
    exit(1);
}
echo 'ok - ' . count($rules) . " style rules keep their text readable\n";
