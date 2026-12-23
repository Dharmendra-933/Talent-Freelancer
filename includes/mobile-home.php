<section class="m-only m-home">
  <div class="m-search-panel">
    <div class="m-kicker"><i></i><?= e(t('Free for everyone')) ?></div>
    <h1><?= e(t(is_employer()?'Find your next hire':'Find your next job')) ?></h1>
    <form action="<?= is_employer()?'freelancers.php':'jobs.php' ?>" method="get">
      <?= mobile_icon('search') ?>
      <input type="search" name="q" aria-label="Search" placeholder="<?= e(t(is_employer()?'Name or skill':'Job title, skill or city')) ?>">
      <button type="submit"><?= e(t('Search')) ?></button>
    </form>
  </div>
  <div class="m-shortcuts">
    <?php foreach ([['office','Companies','companies.php'],['grid','Categories','#categories'],is_employer()?['jobs','Post a job','post-job.php']:['bell','Job alerts','alerts.php'],['book','Guides','guides.php']] as [$ic,$label,$link]): ?>
      <a href="<?= e($link) ?>"><span><?= mobile_icon($ic) ?></span><?= e(t($label)) ?></a>
    <?php endforeach; ?>
  </div>
  <nav class="m-scroll" aria-label="Quick job filters">
    <a href="jobs.php#filters"><?= mobile_icon('filters') ?><?= e(t('Filters')) ?></a>
    <?php foreach (['experience=entry'=>'Freshers','location_type=remote'=>'Remote','job_kind=parttime'=>'Part-time','job_kind=freelance'=>'Freelance','q=Intern'=>'Internships'] as $filter=>$item): ?>
      <a href="jobs.php?<?= e($filter) ?>"><?= e(t($item)) ?></a>
    <?php endforeach; ?>
  </nav>
</section>
