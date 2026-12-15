<?php
declare(strict_types=1);
namespace App\Services;

/** Plain-text email templates with {merge} fields. Pure; unit-tested. */
final class MailTemplates
{
    public static function all(): array
    {
        return [
            'followup' => ['Follow-up after a call / meeting', 'Great speaking with you, {first_name}',
                "Hi {first_name},\n\nThank you for your time today. A quick recap of what we discussed and what happens next:\n\n- {topic}\n\nI'll follow up on my side. Please shout if I've missed anything.\n\nWarm regards,\n{my_name}"],
            'thanks' => ['Thanks for the introduction', 'Thank you, {first_name}',
                "Hi {first_name},\n\nThank you for the introduction{topic_prefix} — I really appreciate it. I'll keep you posted on how it goes.\n\nWarm regards,\n{my_name}"],
            'nudge' => ['Gentle nudge', 'Checking in, {first_name}',
                "Hi {first_name},\n\nIt's been a while. I was thinking about our conversation{topic_prefix}. Would you have 15 minutes this week or next to catch up?\n\nWarm regards,\n{my_name}"],
            'confirm' => ['Meeting confirmation', 'Confirming our meeting',
                "Hi {first_name},\n\nJust confirming our meeting{topic_prefix}. Please let me know if the time no longer works.\n\nWarm regards,\n{my_name}"],
        ];
    }

    /** Replace {fields}; unknown fields are left empty. Values are inserted verbatim (never evaluated). */
    public static function render(string $tpl, array $vars): string
    {
        $topic = trim((string)($vars['topic'] ?? ''));
        $vars += ['topic_prefix' => $topic !== '' ? ' (' . $topic . ')' : ''];
        return preg_replace_callback('/\{(\w+)\}/', fn($m) => (string)($vars[$m[1]] ?? ''), $tpl) ?? $tpl;
    }

    public static function toHtml(string $text): string
    {
        $h = nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $h = preg_replace('~(https?://[^\s<]+)~i', '<a href="$1">$1</a>', $h) ?? $h;
        return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#0F172A">' . $h . '</div>';
    }
}
