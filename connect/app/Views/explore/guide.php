<?php need('mermaid.min.js'); ?>
<section class="hero reveal mb"><img class="hero-art" src="/assets/img/illustrations/network.svg" alt="">
  <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon('book-open') ?>Playbook</span>
  <h1 style="margin-top:10px">How TFL Connect works</h1><p>A simple loop: map people → talk → capture promises → follow up → turn help into outcomes for each pillar.</p></section>

<div class="card diagram-card mb reveal"><div class="card-head"><span class="ico-bubble amber"><?= icon('repeat') ?></span><h2>The relationship loop</h2></div>
<pre class="mermaid">flowchart LR
  A["👤 Add person<br/><small>what they do · how they help</small>"] --> B["💬 Talk<br/><small>call · coffee · WhatsApp</small>"]
  B --> C["📝 Log in 30s<br/><small>summary + outcome</small>"]
  C --> D["✋ On me"]
  C --> E["⏳ On them"]
  C --> F["📤 To share"]
  C --> G["📅 Next follow-up"]
  G --> H{{"🔔 Reminder pops<br/>when due"}}
  D --> H
  E --> H
  H --> B
  C --> I["🎯 Opportunity"] --> J["🏆 Won for a pillar"]
  B --> K["🤝 They share a contact"] --> L["🔀 Referral tracked"] --> A
  classDef default fill:#EEF3FF,stroke:#1F51C6,color:#0F172A
  style H fill:#EC8F10,stroke:#C9760A,color:#fff
  style J fill:#059669,stroke:#047857,color:#fff</pre></div>

<div class="grid g-2">
  <div class="card diagram-card reveal"><div class="card-head"><span class="ico-bubble violet"><?= icon('bell-ring') ?></span><h2>When reminders fire</h2></div>
  <pre class="mermaid">flowchart TD
  S[(Your data)] --> F1[Follow-up within 3 days or overdue]
  S --> F2[Commitment due within 2 days]
  S --> F3[Deal next-step due]
  S --> F4[Close contact past keep-in-touch cadence]
  S --> F5[Birthday within 3 days]
  S --> F6[Ask deadline within 7 days]
  F1 & F2 & F3 & F4 & F5 & F6 --> B((🔔 Bell + pop-up))
  B --> X[Done]
  B --> Y[Snooze 1d / 1w]
  B --> Z[Open with context:<br/>on me · on them · to share]
  style B fill:#EC8F10,stroke:#C9760A,color:#fff</pre></div>
  <div class="card diagram-card reveal"><div class="card-head"><span class="ico-bubble red"><?= icon('target') ?></span><h2>Opportunity journey</h2></div>
  <pre class="mermaid">flowchart LR
  I[Identified] --> C[Contacted] --> D[Discussing] --> P[Proposal] --> W[Won 🏆]
  P --> L[Lost]
  D --> K[Parked]
  style W fill:#059669,stroke:#047857,color:#fff
  style L fill:#FFF1F3,stroke:#E11D48
  style P fill:#FFF6E8,stroke:#EC8F10</pre>
  <p class="small muted">Drag cards between columns on the Opportunities board. Weighted pipeline = value × probability.</p></div>
</div>

<div class="grid g-3 mt">
  <?php foreach ([
    ['thermometer', 'Warmth score', 'Out of 100: 50% recency against your keep-in-touch cadence, 25% conversations in the last 90 days, 25% closeness. Hot ≥70, Warm ≥45, Cooling ≥25.'],
    ['sparkles', 'Who can help?', 'Matches your words against expertise and “how they can help” (×3), what they do and tags (×2), role/org/city (×1). Pillar fit adds +4. Final score is multiplied by warmth and closeness.'],
    ['heart-pulse', 'Pillar health', 'Helpers (goal 5), open deals (goal 3), conversations in 30 days (goal 4) and at least one win. Grow the weakest bar first.'],
    ['keyboard', 'Shortcuts', 'Ctrl/⌘ K or / opens search. Esc closes panels. The amber + button (and the floating button on mobile) logs a conversation from anywhere.'],
    ['smartphone', 'Install on your phone', 'Open connect.thefinalleap.top on your phone and choose “Add to Home Screen” — it opens like an app.'],
    ['shield-check', 'Private by design', 'Owner-only login, CSRF-protected forms, prepared SQL, hardened uploads, no third-party trackers or CDNs.'],
  ] as [$i, $t, $d]): ?>
    <div class="card reveal"><span class="ico-bubble"><?= icon($i) ?></span><h3 class="mt-s"><?= $t ?></h3><p class="small muted" style="margin:0"><?= $d ?></p></div>
  <?php endforeach; ?>
</div>
