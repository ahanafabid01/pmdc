<?php
require_once '../includes/config.php';
$page = 'uniform'; $title = t('পোশাক বিধি', 'Uniform'); $intro = t('সব শিক্ষার্থীর জন্য বাধ্যতামূলক।', 'Required for every student.');
include '../includes/header.php'; ?>
<ul class="tiles"><?php foreach ([
    ['shirt', t('পোশাক', 'Dress'), t('সাদা সালোয়ার, সাদা কামিজ, নেভি ব্লু ওড়না, নেভি ব্লু বেল্ট', 'White shalwar, white kamiz, navy blue orna, navy blue belt')],
    ['shoe', t('জুতা', 'Shoes'), t('সাদা মোজা, সাদা ক্যানভাস জুতা', 'White socks, white canvas shoes')],
    ['layers', t('সঙ্গে', 'With it'), t('সাদা অ্যাপ্রন, সাদা স্কার্ফ', 'White apron, white scarf')],
    ['card', t('পরিচয়পত্র', 'ID card'), t('গলায় ঝুলিয়ে রাখতে হবে', 'Worn around the neck')],
] as [$i, $k, $v]): ?><li><span class="icon-box"><?= icon($i) ?></span><b><?= $k ?></b><p><?= $v ?></p></li><?php endforeach; ?></ul>
<h2><?= t('মনে রাখুন', 'Remember') ?></h2>
<ol class="steps">
    <li><?= t('প্রতিদিন নির্ধারিত পোশাকে কলেজে আসতে হবে।', 'Come to college in the prescribed uniform every day.') ?></li>
    <li><?= t('পোশাক পরিষ্কার ও পরিপাটি রাখতে হবে।', 'Keep the uniform clean and neat.') ?></li>
    <li><?= t('কলেজের পোশাকে কলেজের বাইরে অশোভন আচরণ করা যাবে না।', 'No improper behaviour outside the college while in uniform.') ?></li>
    <li><?= t('বারবার নিয়ম ভাঙলে কলেজ ব্যবস্থা নিতে পারে।', 'The college may take action over repeated violations.') ?></li>
</ol>
<?php include '../includes/footer.php';
