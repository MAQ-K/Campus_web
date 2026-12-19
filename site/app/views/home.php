<?php
/* Home, built like the Campus home page: a full-screen hero picture with the title, your open tasks
   (in the design-system announcements box) and three nav boxes; then Projects, Courses and Deadlines.
   The top bar floats over the picture (the layout gets 'home' => true). */
$hour      = (int) date('G');
$greeting  = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$weekEnd   = strtotime('+7 days');
$dueWeek   = count(array_filter($deadlines, fn ($d) => strtotime($d['due_at']) <= $weekEnd));
$myLate    = count(array_filter($myTasks, fn ($t) => $t['due_at'] && is_past($t['due_at'])));
?>
<div class="home-first">
  <header class="home-hero">
    <div class="home-wrap home-hero-body">
      <div class="home-intro">
        <?php if ($flash = take_flash()): ?>
          <p class="flash<?= $flash['type'] === 'error' ? ' flash-error' : '' ?>" role="status"><?= e($flash['message']) ?></p>
        <?php endif; ?>
        <p class="home-date"><?= e(date('l, j F')) ?> · <?= e($greeting) ?>, <?= e(strtok($me['name'], ' ')) ?></p>
        <h1 class="home-title">Build Something <span>Big</span></h1>
        <p class="home-sub">
          <?php if ($dueWeek): ?>
            <strong><?= e($dueWeek === 1 ? '1 deadline' : "$dueWeek deadlines") ?></strong> in the next 7 days.
          <?php else: ?>
            Nothing due in the next 7 days.
          <?php endif; ?>
          You have <?= e(count($myTasks) === 1 ? '1 open task' : count($myTasks) . ' open tasks') ?><?php if ($myLate): ?>,
            <strong><?= e($myLate) ?> overdue</strong><?php endif; ?>.
        </p>
        <div class="home-actions">
          <a class="cp-btn cp-btn-primary" href="#deadlines">View deadlines</a>
          <a class="cp-btn cp-btn-secondary" href="#projects">All projects</a>
        </div>
      </div>

      <?php // Your open tasks, in the design-system announcements box. A late one gets the red alert icon. ?>
      <section class="cp-announce home-tasks" aria-labelledby="tasks-h">
        <div class="cp-announce-head">
          <h2 class="cp-announce-title" id="tasks-h">Your open tasks
            <?php if ($myTasks): ?><span class="cp-badge cp-badge-accent"><?= e(count($myTasks)) ?></span><?php endif; ?></h2>
        </div>
        <?php if ($myTasks): ?>
          <ul class="cp-announce-list">
            <?php foreach ($myTasks as $task): ?>
              <?php $late = $task['due_at'] && is_past($task['due_at']); ?>
              <li class="cp-announce-item<?= $late ? ' is-late' : '' ?>">
                <span class="cp-announce-icon"><?= icon($late ? 'alert' : 'check') ?></span>
                <div class="cp-announce-text">
                  <p class="cp-announce-msg"><a href="<?= e(url('/task?id=' . $task['id'])) ?>"><?= e($task['title']) ?></a></p>
                  <div class="cp-announce-meta">
                    <?= e($task['project']) ?>
                    <?php if ($task['due_at']): ?> · <?= $late ? 'Overdue since' : 'Due' ?> <?= e(date('j M', strtotime($task['due_at']))) ?><?php endif; ?>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="home-tasks-empty">You have no open tasks. Tasks assigned to you show up here.</p>
        <?php endif; ?>
      </section>
    </div>
  </header>

  <div class="home-wrap">
    <nav class="home-navboxes" aria-label="Jump to section">
      <a class="cp-navbox" href="#projects">
        <div class="cp-navbox-top"><span class="home-navbox-name"><?= icon('folder') ?>Projects</span><span class="cp-navbox-go"><?= icon('arrow') ?></span></div>
        <div>
          <div class="cp-navbox-metric"><?= e(count($projects)) ?> <span class="home-navbox-unit">active</span></div>
          <div class="cp-navbox-label">Team projects and their tasks</div>
        </div>
      </a>
      <a class="cp-navbox cp-navbox-outline" href="#courses">
        <div class="cp-navbox-top"><span class="home-navbox-name"><?= icon('book') ?>Courses</span><span class="cp-navbox-go"><?= icon('arrow') ?></span></div>
        <div>
          <div class="cp-navbox-metric"><?= e(count($courses)) ?> <span class="home-navbox-unit">courses</span></div>
          <div class="cp-navbox-label">Lectures, sections, assignments and extras</div>
        </div>
      </a>
      <a class="cp-navbox cp-navbox-dark" href="#deadlines">
        <div class="cp-navbox-top"><span class="home-navbox-name"><?= icon('calendar') ?>Deadlines</span><span class="cp-navbox-go"><?= icon('arrow') ?></span></div>
        <div>
          <div class="cp-navbox-metric"><?= e($dueWeek) ?> <span class="home-navbox-unit">due in 7 days</span></div>
          <div class="cp-navbox-label">From every course and project</div>
        </div>
      </a>
    </nav>
  </div>
</div>

<main class="home-wrap home-main">
  <section class="home-section" id="projects" aria-labelledby="projects-h">
    <div class="home-section-head">
      <div>
        <h2 class="cp-h2" id="projects-h">Projects</h2>
        <p><?= e(count($projects)) ?> active</p>
      </div>
      <a class="cp-link" href="<?= e(url('/projects')) ?>">All projects <?= icon('arrow') ?></a>
    </div>
    <?php if ($projects): ?>
      <?= render('project_cards', ['projects' => $projects]) ?>
    <?php else: ?>
      <div class="empty"><p>No active projects. When the team starts one, it shows up here.</p></div>
    <?php endif; ?>
  </section>

  <section class="home-section" id="courses" aria-labelledby="courses-h">
    <div class="home-section-head">
      <div>
        <h2 class="cp-h2" id="courses-h">Courses</h2>
        <p><?= e($me['workspace_name']) ?></p>
      </div>
      <a class="cp-link" href="<?= e(url('/courses')) ?>">All courses <?= icon('arrow') ?></a>
    </div>
    <?php if ($courses): ?>
      <?= render('course_cards', ['courses' => $courses]) ?>
    <?php else: ?>
      <div class="empty"><p>No courses yet. Once an admin adds them, they show up here.</p></div>
    <?php endif; ?>
  </section>

  <section class="home-section" id="deadlines" aria-labelledby="deadlines-h">
    <div class="home-section-head">
      <div>
        <h2 class="cp-h2" id="deadlines-h">Deadlines</h2>
        <p>The next 14 days, from every course and project</p>
      </div>
    </div>
    <?= render('deadlines', ['deadlines' => $deadlines]) ?>
  </section>
</main>
