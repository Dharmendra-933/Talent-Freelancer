<?php
require_once __DIR__.'/job-seo.php';
$mobileCompany=($job['company_name']??'')?:($job['cat_name']??'Talent Freelancer');
$mobileCity=trim(explode(',',$job['location']??'')[0]);
$mobileTerms=array_filter([$job['location_type']==='remote'?'':$mobileCity,label('location_type',$job['location_type']),label('experience',$job['experience'])]);
[$payLabel,$mobilePay,$mobileUnit]=mobile_pay($job);
if ($mobileUnit) $mobilePay=($payLabel==='Salary'?'':$payLabel.' ').$mobilePay.' / '.$mobileUnit;
$mobileHref=url_job($job);
?>
<div class="m-only m-role">
  <div class="m-role-head">
    <?= company_logo_html(['name'=>$mobileCompany,'logo'=>$job['company_logo']??null],43) ?>
    <div><a class="m-title" href="<?= e($mobileHref) ?>"><?= e($job['title']) ?></a><span><?= e($mobileCompany) ?></span></div>
  </div>
  <?php if (current_user()): ?>
    <form class="m-bookmark" method="post" action="saved.php">
      <?= csrf_field() ?><input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
      <button aria-pressed="<?= mobile_saved($job['id'])?'true':'false' ?>" aria-label="<?= e(t(mobile_saved($job['id'])?'Remove from saved':'Save job')) ?>"><?= mobile_icon('save') ?></button>
    </form>
  <?php else: ?>
    <a class="m-bookmark" href="login.php?next=<?= urlencode('/job.php?id='.$job['id']) ?>" aria-label="<?= e(t('Log in to save')) ?>"><?= mobile_icon('save') ?></a>
  <?php endif; ?>
  <div class="m-place"><?= mobile_icon('location') ?><?= e(implode(' · ',$mobileTerms)) ?></div>
  <div class="m-skills"><?php foreach(array_slice(skills_list($job['skills']),0,3) as $skill): ?><a href="jobs.php?q=<?= urlencode($skill) ?>"><?= e($skill) ?></a><?php endforeach; ?></div>
  <div class="m-pay"><strong><?= e($mobilePay) ?></strong><span><?= e(time_ago($job['created_at'])) ?></span></div>
</div>
