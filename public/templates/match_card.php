<?php
    $is_private = ($match['visibility'] === 'private');
    $is_enrolled = ($match['id_user'] == $id_user);
?>

<div class="col-12 col-sm-6 col-lg-3 mb-4">
  <div class="card h-100 shadow-sm border">
    
    <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-3 px-3 pb-0">
      <span class="badge <?php echo $is_private ? 'text-bg-warning' : 'text-bg-success'; ?>">
        <?php echo $is_private ? 'Privata' : 'Pubblica'; ?>
      </span>
      <small class="text-body-secondary fw-semibold">
        @<?php echo htmlspecialchars($match['host_username']); ?>
      </small>
    </div>

    <div class="card-body d-flex flex-column justify-content-between p-3">
      <div>
        <h5 class="card-title text-center fw-bold mb-1">
          <?php echo htmlspecialchars($match['place']); ?>
        </h5>

        <p class="text-center text-secondary small mb-3">
          <span class="badge text-bg-light border"><?php echo htmlspecialchars($match['format']); ?></span>
        </p>

        <div class="bg-light rounded p-2 mb-3 text-center border">
          <div class="row g-0">
            <div class="col-6 border-end">
              <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Data</small>
              <span class="fw-semibold small"><?php echo htmlspecialchars($match['date']); ?></span>
            </div>
            <div class="col-6">
              <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Ora</small>
              <span class="fw-semibold small"><?php echo htmlspecialchars($match['hour']); ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="d-grid mt-2">
        <?php if ($is_enrolled): ?>
          <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
            Iscritto
          </button>
        <?php else: ?>
          <button type="button" class="btn btn-primary btn-sm">
            Iscriviti
          </button>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>