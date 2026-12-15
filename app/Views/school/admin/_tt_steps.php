<?php
/** Step bar across the timetable screens. $on = current step number */
$steps = [1 => ['Period master', 'tt/periods'], 2 => ['Subject availability', 'tt/availability/subject'], 3 => ['Class availability', 'tt/availability/class'],
    4 => ['Teachers', 'tt/teachers'], 5 => ['Setup', 'tt/setup'], 6 => ['Generate', 'tt/versions']];
?>
<nav class="tt-steps" aria-label="Timetable steps">
  <?php foreach ($steps as $n => [$label, $url]): ?>
    <a href="<?= esc($base . '/' . $url, 'attr') ?>" class="<?= $n === $on ? 'on' : ($n < $on ? 'done' : '') ?>"<?= $n === $on ? ' aria-current="step"' : '' ?>><i><?= $n ?></i><span><?= $label ?></span></a>
  <?php endforeach ?>
</nav>
