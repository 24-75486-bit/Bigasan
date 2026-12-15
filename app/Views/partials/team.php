<section class="team-section" aria-labelledby="team-heading">
  <div class="team-section-heading">
    <h2 id="team-heading">Meet the Team</h2>
  </div>
  <div class="team-grid">
    <?php foreach (($teamMembers ?? []) as $index => $member): ?>
      <article class="team-member-card">
        <h3><?= esc($member['name']) ?></h3>
        <p class="team-member-role"><?= esc($member['role']) ?></p>
        <a class="team-member-email" href="mailto:<?= esc($member['email'], 'attr') ?>"><?= esc($member['email']) ?></a>
        <div class="team-member-photo-wrap" data-team-reveal style="--team-reveal-delay: <?= (int) $index * 110 ?>ms">
          <?php $photoPath = FCPATH . 'images/team/' . $member['photo']; ?>
          <?php if (is_file($photoPath)): ?>
            <img class="team-member-photo" src="<?= esc(base_url('images/team/' . $member['photo']), 'attr') ?>" alt="Photo of <?= esc($member['name'], 'attr') ?>" loading="lazy">
          <?php else: ?>
            <div class="team-member-photo-placeholder" aria-label="Photo for <?= esc($member['name'], 'attr') ?> has not been added yet"><?= esc(implode('', array_map(static fn (string $part): string => strtoupper($part[0]), array_slice(explode(' ', $member['name']), 0, 2)))) ?></div>
          <?php endif; ?>
        </div>
        <dl class="team-member-details">
          <div><dt>Major</dt><dd><?= esc($member['major']) ?></dd></div>
          <div><dt>University</dt><dd><?= esc($member['university']) ?></dd></div>
          <div><dt>Hometown</dt><dd><?= esc($member['hometown']) ?></dd></div>
        </dl>
        <p class="team-member-bio"><?= esc($member['bio']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
