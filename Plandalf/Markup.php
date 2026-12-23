<?php

namespace TypechoPlugin\Plandalf;

final class Markup
{
    public const HELP = "Deadline timers need your shop's own Plandalf host.";
    public const TEST = "Add your site's address in Plandalf under Settings > Advanced > Test domains and connect "
        . "a Stripe test account. Without both the checkout is live even when you choose Test.";
    public const MODES = ['live' => 'Live', 'test' => 'Test'];
    public const OPEN = [
        'modal' => 'Centred box', 'slideout' => 'Panel from the side',
        'bottom' => 'Sheet from the bottom', 'fullscreen' => 'Full screen',
    ];
    public const SHOW = [
        'inline' => 'In the page', 'bar' => 'Floating bar', 'banner' => 'Strip at the top of the page',
    ];
    public const SIZE = [
        'standard' => 'Standard', 'compact' => 'Compact', 'wide' => 'Wide', 'fullscreen' => 'Full screen',
    ];
    public const ALIGN = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    public static function host(?string $host): bool
    {
        return strlen($host ?? '') <= 253 && str_ends_with(strtolower($host ?? ''), '.plandalf.dev')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private static function slug(string $input): string
    {
        return preg_match('/^[a-zA-Z0-9_-]+$/D', $input) ? $input : '';
    }

    public static function render(string $kind, array $args, ?string $default = null): string
    {
        $args = array_filter($args, "is_string");
        $mode = $args['mode'] ?? '';
        $mode = isset(self::MODES[$mode]) ? $mode : ($default === 'test' ? 'test' : 'live');
        $link = trim($args['link'] ?? '');
        if (preg_match('~^https?://~i', $link)) {
            $link = filter_var($link, FILTER_VALIDATE_URL) && parse_url($link, PHP_URL_USER) === null ? basename((string)parse_url($link, PHP_URL_PATH)) : '';
        }
        $slug = self::slug($link);
        $timer = self::slug(trim($args['timer'] ?? ''));
        $frame = $args['frame'] ?? '';
        if ($kind === 'timer') {
            $frame = isset(self::SHOW[$frame]) ? $frame : 'inline';
            return $timer !== '' ? "<div data-plandalf-promo=\"$timer\" data-plandalf-frame=\"$frame\"></div>" : '';
        }
        if ($slug === '' || ($kind === 'checkout' && $timer === '' && !empty($args['timer']))) {
            return '';
        }
        if ($kind === 'embed') {
            return "<div style=\"margin:1em 0; isolation: isolate; width: 100%\" data-plandalf-mount=\"$slug\""
                . " data-plandalf-mode=\"$mode\"></div>";
        }
        $frame = isset(self::OPEN[$frame]) ? $frame : 'modal';
        $size = $args['size'] ?? '';
        $size = isset(self::SIZE[$size]) ? $size : 'standard';
        $align = $args['align'] ?? '';
        $align = isset(self::ALIGN[$align]) ? $align : 'left';
        $class = htmlspecialchars(trim($args['class'] ?? 'plandalf-buy'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(trim($args['label'] ?? '') ?: 'Buy now', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return "<div style=\"margin:1em 0; text-align: $align\"><button type=\"button\""
            . ($class !== '' ? " class=\"$class\"" : '')
            . ' style="float:none;width:auto;background:#12645d;color:white;padding:.7em 1.3em;border:0;'
            . 'border-radius:4px;cursor:pointer"'
            . " data-plandalf-present=\"$slug\" data-plandalf-mode=\"$mode\" data-plandalf-frame=\"$frame\""
            . " data-plandalf-size=\"$size\"" . ($timer !== '' ? " data-plandalf-apply-promo=\"$timer\"" : '')
            . ">$label</button></div>";
    }

    public static function expand(string $html, string $mode, bool $admin, bool $valid = true): string
    {
        // Keep attributes, scripts and sample code out of the editor syntax.
        $skip = '<(script|style|textarea|pre|code|title)\b[^>]*>.*?</\1>|<!--.*?-->';
        // Markdown and rich text editors can turn a pasted URL into an anchor.
        $argsPattern = '(?:[^\\]<>]|<a\\b[^>]*>[^<>]*</a>)*';
        $tag = "\\[plandalf-(checkout|embed|timer)\\b($argsPattern)(\\]|(?=<|$))";
        return preg_replace_callback(
            "~(?:$skip)(*SKIP)(*F)|(<p\\b[^>]*>\\s*(?=\\[plandalf-$argsPattern\\]\\s*</p>))?"
                . "$tag(?(2)\\s*</p>)|<[^>]*>(*SKIP)(*F)~is",
            static function (array $match) use ($mode, $admin, $valid): string {
                $kind = strtolower($match[3]);
                $text = html_entity_decode(strip_tags($match[4]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = trim(strtr($text, ['“' => '"', '”' => '"', '‘' => "'", '’' => "'", ' ' => ' ']));
                $args = [];
                $offset = 0;
                $pair = '~\G\s*([a-z]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))(?=\s|$)~';
                while (preg_match($pair, $text, $parts, 0, $offset)) {
                    $args[$parts[1]] = rawurldecode(end($parts));
                    $offset += strlen($parts[0]);
                }
                $result = $valid && $match[5] === ']' && $offset === strlen($text)
                    ? self::render($kind, $args, $mode) : '';
                $field = !$valid ? "Plandalf host" : ($kind === 'timer' ? 'timer slug' : "Checkout link or optional Timer slug");
                return $result ?: ($admin ? "Hidden until you add a valid $field." : '');
            },
            $html
        ) ?? $html;
    }

    public static function page(string $html, string $host, string $mode, bool $always, bool $admin): string
    {
        return self::script(self::expand($html, $mode, $admin, self::host($host)), $host, $always);
    }

    public static function script(string $html, string $host, bool $always): string
    {
        $end = strripos($html, '</body>');
        if (
            $end === false || !self::host($host) || str_contains($html, '/js/plandalf-sdk.js')
            || (!$always && !preg_match('/<(button|div) [^>]*data-plandalf-(present|mount|promo)="/', $html))
        ) {
            return $html;
        }
        return substr_replace($html, '<script async src="https://' . $host . '/js/plandalf-sdk.js"></script>', $end, 0);
    }

}
