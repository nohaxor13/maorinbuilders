<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../helpers.php';
require_feature($pdo, 'public_site');
$company = require __DIR__ . '/data/company.php';
$p = $company['profile'] ?? [];
$licenses = [];
foreach ($p['licenses'] ?? [] as $row) {
  $label = trim((string)($row['label'] ?? ''));
  $value = trim((string)($row['value'] ?? ''));
  if ($label === '') {
    continue;
  }
  if (stripos($value, 'to be added') !== false ||
      in_array(strtolower($value), ['-', '—', 'tbd', 'coming soon', 'placeholder'], true)) {
    $value = '';
  }
  $licenses[] = ['label' => $label, 'value' => $value];
}
$title = 'About - ' . ($company['name'] ?? 'Maorin Builders');
require __DIR__ . '/templates/header.php';
?>

<style>
  .about-carousel {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    padding-inline: clamp(.45rem, 2vw, 1rem);
  }
  .about-carousel .carousel-inner { display: grid; }
  .about-carousel .carousel-item .card-body {
    padding: 1.25rem clamp(.65rem, 2vw, 1rem);
  }
  .about-carousel .about-carousel-arrow {
    width: 32px;
    height: 38px;
    padding: 0;
  }
  @media (min-width: 992px) and (hover: hover) and (pointer: fine) {
    .about-carousel:not(:hover):not(:focus-within) .about-carousel-arrow {
      opacity: 0;
      pointer-events: none;
    }
  }
  .about-carousel .carousel-item {
    display: block;
    grid-area: 1 / 1;
    min-width: 0;
    margin-right: 0;
    visibility: hidden;
  }
  .about-carousel .carousel-item.active,
  .about-carousel .carousel-item-next,
  .about-carousel .carousel-item-prev { visibility: visible; }
  .about-carousel .carousel-indicators {
    grid-column: 1 / -1;
    position: static;
    margin: 0 0 .6rem;
    gap: .15rem;
  }
  .about-carousel .carousel-indicators button {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background-color: #285eaa;
  }
</style>

<div class="container py-5">
  <div class="row g-4 align-items-start">
    <div class="col-lg-7">
      <h1 class="display-6 fw-bold mb-3">About <?= htmlspecialchars($company['name'] ?? 'Maorin Builders', ENT_QUOTES, 'UTF-8') ?></h1>
      <section id="about-profile-carousel" class="carousel slide about-carousel card border-0 shadow-sm rounded-4" aria-label="About our company" tabindex="0">
        <button class="btn btn-outline-secondary about-carousel-arrow" type="button" data-bs-target="#about-profile-carousel" data-bs-slide="prev" aria-label="Previous slide">
          <span aria-hidden="true">&larr;</span>
        </button>
        <div class="carousel-inner">
          <div class="carousel-item active">
            <div class="card-body">
              <h2 class="h5 mb-2"><?= htmlspecialchars($p['history']['title'] ?? 'Our story', ENT_QUOTES, 'UTF-8') ?></h2>
              <div class="mb-muted"><?= htmlspecialchars($p['history']['text'] ?? 'We build safe, durable projects with reliable timelines and transparent costing.', ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>

          <div class="carousel-item">
            <div class="card-body">
              <h2 class="h5 mb-2">Mission</h2>
              <div class="mb-muted"><?= htmlspecialchars($p['mission'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>

          <div class="carousel-item">
            <div class="card-body">
              <h2 class="h5 mb-2">Values</h2>
              <ul class="mb-0">
                <?php foreach (($p['values'] ?? []) as $v): ?>
                  <li><?= htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>

          <div class="carousel-item">
            <div class="card-body">
              <h2 class="h5 mb-2">Safety standards & compliance</h2>
              <ul class="mb-0">
                <?php foreach (($p['safety'] ?? []) as $s): ?>
                  <li><?= htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
        <button class="btn btn-outline-secondary about-carousel-arrow" type="button" data-bs-target="#about-profile-carousel" data-bs-slide="next" aria-label="Next slide">
          <span aria-hidden="true">&rarr;</span>
        </button>
        <div class="carousel-indicators">
          <?php foreach ([$p['history']['title'] ?? 'Our story', 'Mission', 'Values', 'Safety standards & compliance'] as $index => $slideLabel): ?>
            <button type="button" data-bs-target="#about-profile-carousel" data-bs-slide-to="<?= $index ?>"
                    <?= $index === 0 ? 'class="active" aria-current="true"' : '' ?>
                    aria-label="<?= htmlspecialchars($slideLabel, ENT_QUOTES, 'UTF-8') ?>"></button>
          <?php endforeach; ?>
        </div>
      </section>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-4">
          <div class="h5 mb-3">Company profile</div>
          <div class="d-flex justify-content-between"><span class="mb-muted">Years of experience</span><span><?= htmlspecialchars($p['experience']['years'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span></div>
          <hr>
          <div class="mb-muted mb-2">Specialties</div>
          <ul class="mb-0">
            <?php foreach (($p['experience']['specialties'] ?? []) as $sp): ?>
              <li><?= htmlspecialchars((string)$sp, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
          <?php if ($licenses): ?>
            <h2 class="h5 mb-3">Licenses, registrations, permits</h2>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <tbody>
                  <?php foreach ($licenses as $license): ?>
                    <tr>
                      <th scope="row" class="mb-muted fw-normal"><?= htmlspecialchars($license['label'], ENT_QUOTES, 'UTF-8') ?></th>
                      <td class="text-end fw-semibold"><?= htmlspecialchars($license['value'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <hr>
          <?php endif; ?>
          <a class="btn btn-primary w-100" href="<?= htmlspecialchars(pub_url('/public/contact.php'), ENT_QUOTES, 'UTF-8') ?>">Request a Quote</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    if (!window.bootstrap?.Carousel) return;
    const card = document.getElementById('about-profile-carousel');
    const carousel = bootstrap.Carousel.getOrCreateInstance(card, { interval: 5000, pause: false });
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let hovered = card.matches(':hover');
    let focused = card.contains(document.activeElement);
    const updateAutoplay = () => {
      if (hovered || focused || reducedMotion.matches) carousel.pause();
      else carousel.cycle();
    };
    card.addEventListener('mouseenter', () => {
      hovered = true;
      updateAutoplay();
    });
    card.addEventListener('mouseleave', () => {
      hovered = false;
      updateAutoplay();
    });
    card.addEventListener('focusin', () => {
      focused = true;
      updateAutoplay();
    });
    card.addEventListener('focusout', (event) => {
      focused = card.contains(event.relatedTarget);
      updateAutoplay();
    });
    reducedMotion.addEventListener('change', updateAutoplay);
    updateAutoplay();
  });
</script>
<?php require __DIR__ . '/templates/footer.php'; ?>
