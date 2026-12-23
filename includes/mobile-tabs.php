<?php
$personalLink=$navUser?(is_employer()?'company-edit.php':'profile-edit.php'):'login.php';
$mobileTabs=[
 ['home','Home','index.php',['index.php']],
 ['jobs','Jobs','jobs.php',['jobs.php','job.php']],
 is_employer()?['office','Talent','freelancers.php',['freelancers.php']]:['save','Saved','saved.php',['saved.php']],
 ['grid','Dashboard',dashboard_url(),['dashboard.php','admin.php']],
 ['profile','Profile',$personalLink,['login.php','register.php','profile-edit.php','company-edit.php']]
];
?>
<nav class="m-only m-tabs" aria-label="Mobile navigation">
<?php foreach ($mobileTabs as [$ic,$label,$link,$pages]): ?>
 <a href="<?= e($link) ?>" <?= in_array($current,$pages,true)?'aria-current="page"':'' ?>>
   <span><?= $ic==='profile' && $navUser ? avatar_html($navUser,26) : mobile_icon($ic) ?></span><?= e(t($label)) ?>
 </a>
<?php endforeach; ?>
</nav>
