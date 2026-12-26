<?php
require_once '../includes/staff-data.php';
$has = fn($v) => $v && !in_array($v, ['—', 'N/A'], true);
$titles = ['Principal' => 'অধ্যক্ষ', 'Assistant Professor' => 'সহকারী অধ্যাপক', 'Lecturer' => 'প্রভাষক', 'Demonstrator' => 'প্রদর্শক', 'Co-Librarian' => 'সহ-গ্রন্থাগারিক', 'Computer Operator Demonstrator' => 'কম্পিউটার অপারেটর প্রদর্শক', 'Accounts Assistant' => 'হিসাব সহকারী', 'Computer Operator' => 'কম্পিউটার অপারেটর', 'Office Assistant' => 'দপ্তরী', 'Lab Assistant' => 'ল্যাব সহকারী', 'Peon' => 'পিয়ন', 'Ayah' => 'আয়া', 'Cleaner' => 'পরিচ্ছন্নতাকর্মী', 'Night Guard' => 'নৈশপ্রহরী'];
$groups = ['teacher' => [], 'admin' => [], 'support' => []]; $principal = null;
foreach (pmdc_staff_get_all() as $m) { if ($m['is_principal'] && !$principal) $principal = $m; else $groups[$m['category']][] = $m; }
$face = fn($m) => $m['photo'] ? '<img class="face" src="' . h(BASE_URL . '/' . $m['photo']) . '" alt="" loading="lazy">' : '';
$role = fn($m) => implode(', ', array_filter([t($titles[$m['designation']] ?? $m['designation'], $m['designation']), $has($m['subject']) ? t_pair($m['subject']) : '']));
$page = 'teachers'; $title = t('শিক্ষক ও কর্মচারী', 'Teachers and staff');
include '../includes/header.php';
if ($principal): ?><div class="principal"><?= $face($principal) ?><p><b><?= h($principal['name']) ?></b><?= h($role($principal)) ?><?php if ($has($principal['phone'])): ?><br><a href="tel:<?= h($principal['phone']) ?>"><?= h($principal['phone']) ?></a><?php endif; ?></p></div><?php endif; ?>
<div class="filter"><div class="field"><label for="find"><?= t('নাম, পদ বা বিষয় দিয়ে খুঁজুন', 'Find by name, post or subject') ?></label><input id="find" type="search" autocomplete="off"></div></div>
<?php foreach (['teacher' => t('শিক্ষক', 'Teachers'), 'admin' => t('অফিস', 'Office'), 'support' => t('সহায়ক কর্মচারী', 'Support staff')] as $k => $label): if ($groups[$k]): ?>
<section class="staff"><h2><?= $label ?></h2><ul class="people"><?php foreach ($groups[$k] as $m): ?><li data-find="<?= h(mb_strtolower("{$m['name']} {$m['designation']} {$m['subject']} " . $role($m))) ?>"><?= $face($m) ?><span><b><?= h($m['name']) ?></b><small><?= h($role($m)) ?></small><?php if ($has($m['qualification'])): ?><small><?= h($m['qualification']) ?></small><?php endif; if ($has($m['phone'])): ?><a href="tel:<?= h($m['phone']) ?>"><?= icon('phone') ?><?= h($m['phone']) ?></a><?php endif; ?></span></li><?php endforeach; ?></ul></section>
<?php endif; endforeach; ?>
<p class="empty" id="none" hidden><?= t('এই নামে কাউকে পাওয়া যায়নি।', 'Nobody matches that.') ?></p>
<script>
document.getElementById('find').addEventListener('input', e => {
    const want = e.target.value.trim().toLowerCase(); let any = false;
    document.querySelectorAll('.staff').forEach(s => { let n = 0; s.querySelectorAll('li').forEach(li => { li.hidden = !li.dataset.find.includes(want); if (!li.hidden) n++; }); s.hidden = !n; any ||= n > 0; });
    document.getElementById('none').hidden = any;
});
</script>
<?php include '../includes/footer.php';
