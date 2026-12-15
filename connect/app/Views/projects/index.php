<?php $stc = ['idea' => ['Idea', '#94A3B8'], 'active' => ['Active', '#059669'], 'on_hold' => ['On hold', '#EC8F10'], 'done' => ['Done', '#1F51C6']]; ?>
<div class="page-head"><div><h1>Projects</h1><p class="sub">Initiatives you're building with people from your network.</p></div>
  <div class="actions"><button class="btn btn-primary" data-modal="m-project"><?= icon('folder-plus') ?>New project</button></div></div>
<?php if (!$rows): ?><div class="card"><?= empty_state('pipeline', 'No projects yet', 'Group people around an initiative — a launch, a pilot, a playbook.', '<button class="btn btn-primary btn-sm" data-modal="m-project">New project</button>') ?></div>
<?php else: ?><div class="grid g-auto">
  <?php foreach ($rows as $p): $pl = pillar_by_id($p['pillar_id']); [$sl, $sc] = $stc[$p['status']]; ?>
    <a class="card hover pillar-card reveal" href="/projects/<?= (int)$p['id'] ?>" style="--pc:<?= e($pl['color'] ?? '#1F51C6') ?>;text-decoration:none;color:inherit">
      <div class="pl-art" style="height:90px"><?php if ($pl): ?><img src="/assets/img/illustrations/pillar-<?= e($pl['slug']) ?>.svg" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"><?php endif; ?><span class="pl-icon"><?= icon('folder-kanban') ?></span></div>
      <div class="pl-body"><div class="row" style="justify-content:space-between"><h3 style="margin:0"><?= e($p['title']) ?></h3><span class="stage-pill" style="--sc:<?= $sc ?>"><?= $sl ?></span></div>
        <p class="small muted" style="margin:0"><?= e(excerpt($p['description'], 110)) ?></p>
        <div class="row"><div class="avatar-stack"><?php foreach (array_slice($p['members'], 0, 6) as $m) echo avatar($m, 'sm'); ?></div><span class="small muted"><?= count($p['members']) ?> people</span><span class="spacer"></span><?= pillar_chip($pl, false) ?></div></div>
    </a>
  <?php endforeach; ?>
</div><?php endif; ?>
<dialog class="modal" id="m-project"><form method="post" action="/projects"><?= csrf_field() ?>
  <div class="modal-head"><span class="ico-bubble"><?= icon('folder-plus') ?></span><h2>New project</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid"><label class="span-2">Title<input name="title" required autofocus></label><label>Pillar<?= pillar_select() ?></label>
    <label>Status<select name="status"><?php foreach ($stc as $k => [$l]): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></label>
    <label>Start<input type="date" name="start_date"></label><label>End<input type="date" name="end_date"></label><label class="span-2">Description<textarea name="description"></textarea></label></div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Create</button></div></form></dialog>
