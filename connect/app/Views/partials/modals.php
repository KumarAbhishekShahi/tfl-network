<?php $now = date('Y-m-d\TH:i'); ?>
<!-- Log conversation (the power form) -->
<dialog class="modal" id="m-log" style="width:min(820px,calc(100vw - 24px))">
  <form method="post" action="/interactions">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble amber"><?= icon('message-square-plus') ?></span><h2>Log a conversation</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="form-grid">
        <label>With<?= contact_select($contactOpts) ?></label>
        <label>When<input type="datetime-local" name="occurred_at" value="<?= $now ?>"></label>
        <div class="span-2">
          <div class="seg" role="radiogroup" aria-label="Channel">
            <?php foreach (interaction_types() as $k => [$l, $i]): ?>
              <label><input type="radio" name="type" value="<?= $k ?>" <?= $k === 'call' ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <label class="span-2">What did you talk about?<textarea name="summary" required autofocus placeholder="Key points, their situation, what they need…"></textarea></label>
        <label>Outcome / decision<input name="outcome" placeholder="e.g. Agreed to a pilot"></label>
        <label>For pillar<?= pillar_select() ?></label>
        <div class="span-2"><label style="display:block">How did it feel?</label>
          <div class="seg"><label><input type="radio" name="sentiment" value="1"><span>😊 Positive</span></label><label><input type="radio" name="sentiment" value="0" checked><span>😐 Neutral</span></label><label><input type="radio" name="sentiment" value="-1"><span>😟 Concerning</span></label></div>
        </div>

        <fieldset class="span-2"><legend><?= icon('hand') ?>On me — what I promised</legend>
          <div id="rep-me"><div class="rep-row"><input name="c_me[]" placeholder="e.g. Send proposal deck"><input type="date" name="c_me_due[]"><button type="button" class="btn btn-icon btn-ghost" data-rep-remove><?= icon('x') ?></button></div></div>
          <button type="button" class="btn btn-xs" data-rep-add="rep-me"><?= icon('plus') ?>Add another</button>
        </fieldset>
        <fieldset class="span-2"><legend><?= icon('hourglass') ?>On them — what they promised</legend>
          <div id="rep-them"><div class="rep-row"><input name="c_them[]" placeholder="e.g. Intro to their CTO"><input type="date" name="c_them_due[]"><button type="button" class="btn btn-icon btn-ghost" data-rep-remove><?= icon('x') ?></button></div></div>
          <button type="button" class="btn btn-xs" data-rep-add="rep-them"><?= icon('plus') ?>Add another</button>
        </fieldset>
        <fieldset><legend><?= icon('send') ?>To share with them</legend>
          <div id="rep-share"><div class="rep-row single"><input name="share[]" placeholder="Deck, article, contact…"><button type="button" class="btn btn-icon btn-ghost" data-rep-remove><?= icon('x') ?></button></div></div>
          <button type="button" class="btn btn-xs" data-rep-add="rep-share"><?= icon('plus') ?>Add</button>
        </fieldset>
        <fieldset><legend><?= icon('inbox') ?>They shared with me</legend>
          <div id="rep-recv"><div class="rep-row single"><input name="received[]" placeholder="Contact, opportunity, doc…"><button type="button" class="btn btn-icon btn-ghost" data-rep-remove><?= icon('x') ?></button></div></div>
          <button type="button" class="btn btn-xs" data-rep-add="rep-recv"><?= icon('plus') ?>Add</button>
          <p class="hint mt-s">Shared a contact? Track it under <a href="/referrals">Referrals</a> to follow the intro.</p>
        </fieldset>
        <fieldset class="span-2"><legend><?= icon('calendar-plus') ?>Next follow-up</legend>
          <div class="form-grid">
            <label>When<input type="datetime-local" name="next_at"></label>
            <label>Type<select name="next_kind"><option value="followup">Follow-up</option><option value="call">Call</option><option value="meeting">Meeting</option></select></label>
            <label>Title<input name="next_title" placeholder="e.g. Check on proposal"></label>
            <label>Agenda<input name="next_agenda" placeholder="What to cover"></label>
          </div>
        </fieldset>
        <input type="hidden" name="complete_followup_id" value="">
        <input type="hidden" name="opportunity_id" value="">
      </div>
    </div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary"><?= icon('check') ?>Save conversation</button></div>
  </form>
</dialog>

<!-- Follow-up / meeting -->
<dialog class="modal" id="m-followup">
  <form method="post" action="/followups">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble violet"><?= icon('calendar-plus') ?></span><h2>Schedule follow-up or meeting</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="form-grid">
      <label>With<?= contact_select($contactOpts) ?></label>
      <label>Type<select name="kind"><option value="meeting">Meeting</option><option value="call">Call</option><option value="followup" selected>Follow-up</option></select></label>
      <label class="span-2">Title<input name="title" required placeholder="e.g. Proposal walkthrough" autofocus></label>
      <label>Date &amp; time<input type="datetime-local" name="scheduled_at" required value="<?= date('Y-m-d\T10:00', strtotime('+1 day')) ?>"></label>
      <label>Duration (min)<input type="number" name="duration_min" value="30" min="5" step="5"></label>
      <label class="span-2">Location / link<input name="location" placeholder="Office, Zoom link, phone"></label>
      <label class="span-2">Agenda<textarea name="agenda" placeholder="What do you want out of it?"></textarea></label>
      <label class="span-2">Prep notes<textarea name="prep_notes" placeholder="Things to read, bring or check first"></textarea></label>
      <label class="span-2">Email a reminder to them<select name="email_reminder_hours"><option value="">No — only remind me</option><option value="2">Yes, 2 hours before</option><option value="24">Yes, 1 day before</option><option value="48">Yes, 2 days before</option></select></label>
    </div></div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary"><?= icon('calendar-check') ?>Schedule</button></div>
  </form>
</dialog>

<!-- Commitment -->
<dialog class="modal" id="m-commit" style="width:min(560px,calc(100vw - 24px))">
  <form method="post" action="/commitments">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble green"><?= icon('list-plus') ?></span><h2>Add commitment</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="form-grid">
      <label class="span-2">With<?= contact_select($contactOpts) ?></label>
      <div class="span-2"><div class="seg"><label><input type="radio" name="owner" value="me" checked><span>✋ On me</span></label><label><input type="radio" name="owner" value="them"><span>⏳ On them</span></label></div></div>
      <label class="span-2">What was promised<input name="title" required autofocus></label>
      <label>Due<input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+3 days')) ?>"></label>
    </div></div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add</button></div>
  </form>
</dialog>

<!-- Share -->
<dialog class="modal" id="m-share" style="width:min(560px,calc(100vw - 24px))">
  <form method="post" action="/shares">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble"><?= icon('share') ?></span><h2>Share queue</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="form-grid">
      <label class="span-2">Person<?= contact_select($contactOpts) ?></label>
      <div class="span-2"><div class="seg"><label><input type="radio" name="direction" value="to_them" checked><span>I'll share with them</span></label><label><input type="radio" name="direction" value="from_them"><span>They shared with me</span></label></div></div>
      <label class="span-2">Item<input name="title" required placeholder="Deck, article, intro, template…"></label>
      <label class="span-2">Link (optional)<input name="url" placeholder="https://"></label>
      <label class="span-2">Notes<textarea name="notes"></textarea></label>
    </div></div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add</button></div>
  </form>
</dialog>

<!-- Opportunity -->
<dialog class="modal" id="m-opp">
  <form method="post" action="/opportunities">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble red"><?= icon('target') ?></span><h2>New opportunity</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="form-grid">
      <label class="span-2">Title<input name="title" required autofocus placeholder="e.g. AI literacy cohort for Acme"></label>
      <label>Type<select name="type"><?php foreach (opp_types() as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>Pillar<?= pillar_select() ?></label>
      <label>Came from<?= contact_select($contactOpts, 'source_contact_id', null, false, 'No one / direct') ?></label>
      <label>Organisation<input name="org_name" list="dl-orgs" placeholder="Company"></label>
      <label>Value (<?= e(config('currency', '₹')) ?>)<input name="value" type="number" min="0" step="1000" value="0"></label>
      <label>Stage<select name="stage"><?php foreach (opp_stages() as $k => [$l]): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label class="span-2">Probability <div class="range-row"><input type="range" name="probability" min="0" max="100" step="5" value="25" data-out="m-opp-prob" data-suffix="%"><output id="m-opp-prob"></output></div></label>
      <label>Next step<input name="next_step"></label>
      <label>Next step date<input type="date" name="next_step_date"></label>
    </div></div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add to pipeline</button></div>
  </form>
</dialog>

<!-- Referral -->
<dialog class="modal" id="m-ref">
  <form method="post" action="/referrals">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble violet"><?= icon('git-fork') ?></span><h2>Track a referral / intro</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="form-grid">
      <label class="span-2">Referred by<?= contact_select($contactOpts, 'referrer_id') ?></label>
      <label>Existing person<?= contact_select($contactOpts, 'referred_id', null, false, '— new person —') ?></label>
      <label>…or new person's name<input name="referred_name" placeholder="Full name"></label>
      <label class="span-2 row" style="display:flex;gap:8px;font-weight:600"><input type="checkbox" name="create_contact" value="1" checked> Create a profile for the new person next</label>
      <label class="span-2">Purpose<input name="purpose" placeholder="Why the intro — e.g. Pilot sponsor, faculty"></label>
      <label>Pillar<?= pillar_select() ?></label>
      <label>Status<select name="status"><?php foreach (referral_statuses() as $k => [$l]): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label class="span-2">Notes<textarea name="notes" placeholder="Context, contact details they gave you…"></textarea></label>
    </div></div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Save referral</button></div>
  </form>
</dialog>

<!-- Ask -->
<dialog class="modal" id="m-ask">
  <form method="post" action="/asks">
    <?= csrf_field() ?>
    <div class="modal-head"><span class="ico-bubble amber"><?= icon('megaphone') ?></span><h2>What do you need?</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="form-grid">
      <label class="span-2">Ask<input name="title" required autofocus placeholder="e.g. 3 guest faculty for AI engineering cohort"></label>
      <label>Pillar<?= pillar_select() ?></label>
      <label>Needed by<input type="date" name="needed_by"></label>
      <label class="span-2">Keywords <span class="hint">used to match people — skills, industries, roles</span><input name="keywords" placeholder="ai, faculty, banking, cto"></label>
      <label class="span-2">Details<textarea name="details"></textarea></label>
    </div></div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary"><?= icon('sparkles') ?>Create &amp; find helpers</button></div>
  </form>
</dialog>

<datalist id="dl-orgs"><?php foreach (\App\Core\DB::all('SELECT name FROM organisations ORDER BY name LIMIT 500') as $o): ?><option value="<?= e($o['name']) ?>"><?php endforeach; ?></datalist>
