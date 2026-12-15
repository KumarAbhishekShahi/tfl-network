<?php
declare(strict_types=1);

use App\Core\Csrf;

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function url(string $path = '/', array $query = []): string
{
    $q = $query ? '?' . http_build_query($query) : '';
    return $path . $q;
}

function asset(string $path): string
{
    $file = PUBLIC_ROOT . '/assets/' . $path;
    $v = is_file($file) ? substr((string) filemtime($file), -6) : '1';
    return '/assets/' . $path . '?v=' . $v;
}

function redirect(string $to): never { header('Location: ' . $to); exit; }

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
        $p = parse_url($ref);
        redirect(($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : ''));
    }
    redirect($fallback);
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
        || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function flash(string $msg, string $type = 'success'): void { $_SESSION['_flash'][] = ['msg' => $msg, 'type' => $type]; }
function flashes(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">'; }

function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function nullable($v) { return ($v === '' || $v === null) ? null : $v; }
function int_or_null($v): ?int { return ($v === '' || $v === null) ? null : (int) $v; }

function icon(string $name, string $class = ''): string
{
    return '<i data-lucide="' . e($name) . '" class="ico ' . e($class) . '"></i>';
}

function full_name(array $c): string { return trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')); }

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) $i .= mb_strtoupper(mb_substr($p, 0, 1));
    return $i ?: '?';
}

function avatar_gradient(string $seed): string
{
    $palettes = [
        ['#1F51C6', '#5B8CFF'], ['#EC8F10', '#FFC15E'], ['#7C3AED', '#B794F6'], ['#059669', '#34D399'],
        ['#0284C7', '#38BDF8'], ['#E11D48', '#FB7185'], ['#0F766E', '#2DD4BF'], ['#9333EA', '#F0ABFC'],
        ['#1E3A8A', '#EC8F10'], ['#B45309', '#FCD34D'],
    ];
    $p = $palettes[abs(crc32($seed)) % count($palettes)];
    return "linear-gradient(135deg,{$p[0]},{$p[1]})";
}

function avatar(array $c, string $size = 'md'): string
{
    $name = full_name($c) ?: ($c['name'] ?? '?');
    if (!empty($c['photo'])) {
        return '<img class="avatar avatar-' . e($size) . '" src="/uploads/' . e($c['photo']) . '" alt="' . e($name) . '" loading="lazy">';
    }
    return '<span class="avatar avatar-' . e($size) . '" style="background:' . avatar_gradient($name) . '">' . e(initials($name)) . '</span>';
}

function avatar_url_data(array $c): string
{
    // SVG data URI used by the network graph
    $name = full_name($c);
    if (!empty($c['photo'])) return '/uploads/' . $c['photo'];
    $palettes = [['#1F51C6', '#5B8CFF'], ['#EC8F10', '#FFC15E'], ['#7C3AED', '#B794F6'], ['#059669', '#34D399'], ['#0284C7', '#38BDF8'], ['#E11D48', '#FB7185'], ['#0F766E', '#2DD4BF'], ['#9333EA', '#F0ABFC'], ['#1E3A8A', '#EC8F10'], ['#B45309', '#FCD34D']];
    $p = $palettes[abs(crc32($name)) % count($palettes)];
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $p[0] . '"/><stop offset="1" stop-color="' . $p[1] . '"/></linearGradient></defs><rect width="96" height="96" fill="url(#g)"/><text x="48" y="60" font-family="Arial,sans-serif" font-size="36" font-weight="700" fill="#fff" text-anchor="middle">' . htmlspecialchars(initials($name)) . '</text></svg>';
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function money($v): string
{
    $v = (float) $v;
    $cur = (string) config('currency', '₹');
    if ($v >= 10000000) return $cur . rtrim(rtrim(number_format($v / 10000000, 2), '0'), '.') . ' Cr';
    if ($v >= 100000) return $cur . rtrim(rtrim(number_format($v / 100000, 2), '0'), '.') . ' L';
    return $cur . number_format($v, 0);
}

function fmt_date(?string $d, string $fmt = 'd M Y'): string { return $d ? date($fmt, strtotime($d)) : '—'; }
function fmt_dt(?string $d): string { return $d ? date('D, d M · g:i A', strtotime($d)) : '—'; }

function time_ago(?string $d): string
{
    if (!$d) return 'never';
    $diff = time() - strtotime($d);
    $future = $diff < 0; $s = abs($diff);
    $units = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['min', 60]];
    foreach ($units as [$u, $n]) {
        if ($s >= $n) { $k = (int) floor($s / $n); $str = $k . ' ' . $u . ($k > 1 ? 's' : ''); return $future ? 'in ' . $str : $str . ' ago'; }
    }
    return 'just now';
}

function due_label(?string $date): array
{
    if (!$date) return ['No date', 'muted'];
    $d = (new DateTime(substr($date, 0, 10)))->setTime(0, 0);
    $t = (new DateTime('today'));
    $days = (int) $t->diff($d)->format('%r%a');
    if ($days < 0) return [abs($days) . 'd overdue', 'danger'];
    if ($days === 0) return ['Today', 'warn'];
    if ($days === 1) return ['Tomorrow', 'info'];
    if ($days <= 7) return ['In ' . $days . 'd', 'info'];
    return [date('d M', strtotime($date)), 'muted'];
}

/** Active hubs in tree order (parent, then its sub-hubs). Adds 'depth' and 'label' ("Consulting › Strategy Consulting"). */
function pillars(): array
{
    static $p = null;
    if ($p === null) $p = \App\Services\Hubs::flat(\App\Core\DB::all('SELECT * FROM pillars WHERE archived = 0 ORDER BY sort_order, id'));
    return $p;
}

/** Every hub including archived (for history lookups). */
function pillar_by_id($id): ?array
{
    static $all = null;
    if ($all === null) { $all = []; foreach (\App\Core\DB::all('SELECT * FROM pillars') as $r) $all[(int)$r['id']] = $r + ['depth' => 0, 'label' => $r['name']]; }
    return $all[(int)$id] ?? null;
}

/** Public address of a hub, or '' when it has none. */
function pillar_url(array $p): string
{
    $s = trim((string)($p['subdomain'] ?? ''));
    return $s === '' ? '' : 'https://' . preg_replace('#^https?://#i', '', $s);
}

function pillar_art(string $slug): string
{
    return is_file(PUBLIC_ROOT . '/assets/img/illustrations/pillar-' . $slug . '.svg') ? $slug : 'default';
}

function hub_icons(): array
{
    return ['sparkles', 'graduation-cap', 'clapperboard', 'award', 'git-branch', 'rocket', 'compass', 'briefcase', 'building-2', 'users', 'lightbulb', 'target',
            'globe', 'book-open', 'heart-handshake', 'landmark', 'shield-check', 'cpu', 'megaphone', 'handshake'];
}

function pillar_chip(?array $p, bool $link = true): string
{
    if (!$p) return '';
    $inner = icon($p['icon']) . e($p['name']);
    $style = 'style="--pc:' . e($p['color']) . '"';
    return $link ? '<a class="chip chip-pillar" ' . $style . ' href="/pillars/' . e($p['slug']) . '">' . $inner . '</a>'
                 : '<span class="chip chip-pillar" ' . $style . '>' . $inner . '</span>';
}

function selected($a, $b): string { return ((string)$a === (string)$b) ? 'selected' : ''; }
function checked(bool $b): string { return $b ? 'checked' : ''; }

function interaction_types(): array
{
    return ['call' => ['Call', 'phone'], 'meeting' => ['Meeting', 'users'], 'whatsapp' => ['WhatsApp', 'message-circle'],
            'email' => ['Email', 'mail'], 'linkedin' => ['LinkedIn', 'linkedin'], 'event' => ['Event', 'ticket'], 'other' => ['Other', 'sticky-note']];
}

function opp_stages(): array
{
    return ['identified' => ['Identified', '#94A3B8'], 'contacted' => ['Contacted', '#0284C7'], 'discussing' => ['Discussing', '#7C3AED'],
            'proposal' => ['Proposal', '#EC8F10'], 'won' => ['Won', '#059669'], 'lost' => ['Lost', '#E11D48'], 'parked' => ['Parked', '#64748B']];
}

function opp_types(): array
{
    return ['project' => 'Project', 'consulting' => 'Consulting gig', 'training' => 'Training / cohort', 'partnership' => 'Partnership',
            'speaking' => 'Speaking', 'faculty' => 'Faculty / mentor', 'hiring' => 'Hiring', 'investment' => 'Investment', 'other' => 'Other'];
}

function referral_statuses(): array
{
    return ['requested' => ['Requested', '#94A3B8'], 'made' => ['Intro made', '#0284C7'], 'met' => ['Met', '#7C3AED'],
            'converted' => ['Converted', '#059669'], 'stalled' => ['Stalled', '#E11D48']];
}

function strength_label(int $s): string
{
    return [1 => 'Acquaintance', 2 => 'Known', 3 => 'Friendly', 4 => 'Close', 5 => 'Inner circle'][$s] ?? 'Friendly';
}

function setting(string $k, $default = null)
{
    $v = \App\Core\DB::val('SELECT v FROM settings WHERE k = ?', [$k]);
    return $v === null ? $default : $v;
}

function set_setting(string $k, ?string $v): void
{
    \App\Core\DB::q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
}

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45); }

function excerpt(?string $s, int $n = 120): string
{
    $s = trim((string)$s);
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}

/** Page-level script hooks: views call need('chart.umd.min.js') and wrap inline JS in start_script()/end_script(). */
function need(string ...$libs): void { $GLOBALS['__need'] = array_values(array_unique(array_merge($GLOBALS['__need'] ?? [], $libs))); }
function start_script(): void { ob_start(); }
function end_script(): void { $GLOBALS['__js'] = ($GLOBALS['__js'] ?? '') . ob_get_clean(); }

function contact_select(array $opts, string $name = 'contact_id', $selected = null, bool $required = true, string $placeholder = 'Choose a person…'): string
{
    $h = '<select name="' . e($name) . '" class="js-search"' . ($required ? ' required' : '') . '><option value="">' . e($placeholder) . '</option>';
    foreach ($opts as $o) $h .= '<option value="' . (int)$o['id'] . '" ' . selected($o['id'], $selected) . '>' . e(full_name($o)) . '</option>';
    return $h . '</select>';
}

function pillar_select(string $name = 'pillar_id', $selected = null, string $empty = 'No specific pillar'): string
{
    $h = '<select name="' . e($name) . '"><option value="">' . e($empty) . '</option>';
    foreach (pillars() as $p) $h .= '<option value="' . (int)$p['id'] . '" ' . selected($p['id'], $selected) . '>' . e($p['label']) . '</option>';
    return $h . '</select>';
}

function strength_bars(int $s): string
{
    $h = '<span class="strength" title="' . e(strength_label($s)) . '">';
    for ($i = 1; $i <= 5; $i++) $h .= '<i class="' . ($i <= $s ? 'on' : '') . '"></i>';
    return $h . '</span>';
}

function sentiment_emoji(int $s): string { return [-1 => '😟', 0 => '😐', 1 => '😊'][$s] ?? '😐'; }

function empty_state(string $art, string $title, string $text, string $actionHtml = ''): string
{
    return '<div class="empty"><img src="/assets/img/illustrations/empty-' . e($art) . '.svg" alt=""><h3>' . e($title) . '</h3><p>' . e($text) . '</p>' . $actionHtml . '</div>';
}
