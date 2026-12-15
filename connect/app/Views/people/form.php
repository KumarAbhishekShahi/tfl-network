<?php $editing = !empty($c['id']); $v = fn($k) => e($c[$k] ?? ($_GET[$k] ?? '')); ?>
<div class="page-head"><div><h1><?= $editing ? 'Edit ' . e(full_name($c)) : 'Add a person' ?></h1><p class="sub">Capture who they are, what they do and how they can help The Final Leap.</p></div>
  <div class="actions"><a class="btn" href="<?= $editing ? '/people/' . (int)$c['id'] : '/people' ?>">Cancel</a></div></div>
<form method="post" action="<?= $editing ? '/people/' . (int)$c['id'] : '/people' ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php if (!empty($_GET['referral_id'])): ?><input type="hidden" name="referral_id" value="<?= (int)$_GET['referral_id'] ?>"><?php endif; ?>
  <div class="grid g-side">
    <div class="stack">
      <div class="card center">
        <div style="display:grid;place-items:center;gap:12px">
          <?= $editing ? avatar($c, 'xl') : '<span class="avatar avatar-xl" style="background:var(--grad-brand)">' . icon('user') . '</span>' ?>
          <label class="btn btn-sm" style="display:inline-flex;cursor:pointer"><?= icon('camera') ?>Upload photo<input type="file" name="photo" accept="image/*" class="sr"></label>
          <?php if (!empty($c['photo'])): ?><label class="row small" style="display:flex;gap:6px"><input type="checkbox" name="remove_photo" value="1"> Remove photo</label><?php endif; ?>
          <span class="hint">JPG/PNG/WEBP up to 3 MB — cropped square.</span>
        </div>
      </div>
      <div class="card">
        <h3><?= icon('heart-handshake') ?> Relationship</h3>
        <label class="mt-s">Closeness <div class="range-row"><input type="range" name="strength" min="1" max="5" value="<?= (int)($c['strength'] ?? 3) ?>" data-out="str-out" data-labels="Acquaintance|Known|Friendly|Close|Inner circle"><output id="str-out"></output></div></label>
        <label class="mt-s">Keep in touch every
          <select name="cadence_days"><?php foreach ([7 => 'Week', 14 => '2 weeks', 21 => '3 weeks', 30 => 'Month', 45 => '6 weeks', 60 => '2 months', 90 => 'Quarter', 180 => '6 months', 365 => 'Year'] as $d => $l): ?><option value="<?= $d ?>" <?= selected($d, $c['cadence_days'] ?? 30) ?>><?= $l ?></option><?php endforeach; ?></select></label>
        <label class="mt-s">Introduced by<?= contact_select(array_filter($contacts, fn($o) => (int)$o['id'] !== (int)($c['id'] ?? 0)), 'referred_by_id', $c['referred_by_id'] ?? ($_GET['referred_by'] ?? null), false, '— nobody / direct —') ?></label>
        <label class="mt-s">How we met<input name="how_met" value="<?= $v('how_met') ?>" placeholder="Conference, ex-colleague…"></label>
        <label class="mt-s">Birthday<input type="date" name="birthday" value="<?= $v('birthday') ?>"></label>
        <label class="mt-s">Tags <span class="hint">comma separated</span><input name="tags" value="<?= e($tags) ?>" placeholder="investor, bfsi, decision-maker"></label>
      </div>
    </div>
    <div class="stack">
      <div class="card"><h3><?= icon('id-card') ?> Who they are</h3>
        <div class="form-grid mt-s">
          <label>First name *<input name="first_name" required value="<?= $v('first_name') ?>" autofocus></label>
          <label>Last name<input name="last_name" value="<?= $v('last_name') ?>"></label>
          <label>Organisation<input name="org_name" list="dl-org-form" value="<?= $v('org_name') ?>"></label>
          <label>Role / title<input name="role" value="<?= $v('role') ?>"></label>
          <label>City<input name="city" value="<?= $v('city') ?>"></label>
          <label>Email<input type="email" name="email" value="<?= $v('email') ?>"></label>
          <label class="check-row span-2" style="margin-top:-4px;font-weight:550"><input type="hidden" name="email_optout_present" value="1"><input type="checkbox" name="email_optout" value="1" <?= !empty($c['email_optout']) ? 'checked' : '' ?>> Do not email this person automatically</label>
          <label>Phone<input name="phone" value="<?= $v('phone') ?>" placeholder="+91…"></label>
          <label>WhatsApp<input name="whatsapp" value="<?= $v('whatsapp') ?>" placeholder="Same as phone if blank"></label>
          <label>LinkedIn<input name="linkedin" value="<?= $v('linkedin') ?>" placeholder="linkedin.com/in/…"></label>
          <label>Website<input name="website" value="<?= $v('website') ?>"></label>
        </div>
        <datalist id="dl-org-form"><?php foreach ($orgs as $o): ?><option value="<?= e($o) ?>"><?php endforeach; ?></datalist>
      </div>
      <div class="card"><h3><?= icon('briefcase') ?> What they do &amp; how they can help</h3>
        <div class="form-grid mt-s">
          <label class="span-2">What they do<textarea name="what_they_do" placeholder="Their work, responsibilities, focus areas"><?= $v('what_they_do') ?></textarea></label>
          <label class="span-2">Expertise / skills <span class="hint">used by “Who can help?”</span><input name="expertise" value="<?= $v('expertise') ?>" placeholder="ai governance, platform engineering, fundraising"></label>
          <label class="span-2">How they can help me<textarea name="how_they_help" placeholder="Intros, sponsorship, faculty, pilots, advice…"><?= $v('how_they_help') ?></textarea></label>
          <label class="span-2">How I can help them<textarea name="how_i_help" placeholder="Give before you ask — what's valuable to them?"><?= $v('how_i_help') ?></textarea></label>
          <div class="span-2"><label>Can help these pillars</label>
            <div class="pillar-picks mt-s"><?php foreach (pillars() as $p): ?>
              <label class="pillar-pick" style="--pc:<?= e($p['color']) ?>"><input type="checkbox" name="pillars[]" value="<?= (int)$p['id'] ?>" <?= checked(in_array((int)$p['id'], $pillarIds, true)) ?>><span><?= icon($p['icon']) ?><?= e($p['name']) ?></span></label>
            <?php endforeach; ?></div>
          </div>
          <label class="span-2">Private notes<textarea name="notes"><?= $v('notes') ?></textarea></label>
        </div>
      </div>
      <div class="btn-group" style="justify-content:flex-end"><a class="btn" href="<?= $editing ? '/people/' . (int)$c['id'] : '/people' ?>">Cancel</a><button class="btn btn-primary"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Add to network' ?></button></div>
    </div>
  </div>
</form>
