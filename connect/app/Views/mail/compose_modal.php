<?php /** Compose-to-contact dialog. Expects $c (contact row). */
use App\Services\MailTemplates;
$owner = \App\Core\Auth::user(); $vars = ['first_name' => $c['first_name'], 'my_name' => $owner['name'] ?? '', 'topic' => ''];
$tpls = []; foreach (MailTemplates::all() as $k => [$label, $subj, $body]) $tpls[$k] = ['label' => $label, 'subject' => MailTemplates::render($subj, $vars), 'body' => MailTemplates::render($body, $vars)];
?>
<dialog class="modal" id="m-email" style="width:min(640px,calc(100vw - 24px))"><form method="post" action="/people/<?= (int)$c['id'] ?>/email"><?= csrf_field() ?>
  <div class="modal-head"><span class="ico-bubble"><?= icon('mail') ?></span><h2>Email <?= e(full_name($c)) ?></h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid">
    <label class="span-2">To<input value="<?= e($c['email']) ?>" disabled></label>
    <label class="span-2">Start from a template<select id="em-tpl"><option value="">Blank</option><?php foreach ($tpls as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t['label']) ?></option><?php endforeach; ?></select></label>
    <label class="span-2">Subject<input name="subject" id="em-subject" required maxlength="250"></label>
    <label class="span-2">Message<textarea name="body" id="em-body" rows="10" required></textarea></label>
    <label class="span-2">Send later <span class="hint">optional — leave empty to send now</span><input type="datetime-local" name="send_at"></label>
  </div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary"><?= icon('send') ?>Send</button></div></form>
<script type="application/json" id="em-tpls"><?= json_encode($tpls, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script></dialog>
