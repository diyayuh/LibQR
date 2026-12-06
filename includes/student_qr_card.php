<section class="card dashboard-summary-card border-0 shadow-sm mb-4" aria-labelledby="student-qr-card-title">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h5" id="student-qr-card-title">
                <svg class="library-icon me-1" aria-hidden="true"><use href="../assets/lucide.svg#qr-code"></use></svg>
                My Student QR
            </h2>
            <p class="text-body-secondary mb-0">Your unique library identification QR code.</p>
        </div>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#student-qr-modal">SHOW QR</button>
    </div>
</section>

<div class="modal fade" id="student-qr-modal" tabindex="-1" aria-labelledby="student-qr-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="student-qr-title">VSU QRLibrary</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p class="fw-semibold mb-0"><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></p>
                <p class="text-body-secondary mb-2"><?= escape($student['school_id']) ?></p>
                <p class="small">Scan this QR code to identify your library account.</p>
                <p class="mb-0" data-student-qr-status role="status">Loading Student QR…</p>
                <img class="img-fluid rounded mx-auto" data-student-qr-image data-src="student_qr.php"
                     width="280" height="280" alt="Your Student Identification QR code" hidden>
            </div>
            <div class="modal-footer justify-content-center">
                <a class="btn btn-outline-primary" data-student-qr-action href="student_qr.php?view=download" hidden>Download QR</a>
                <a class="btn btn-outline-primary" data-student-qr-action href="student_qr.php?view=print"
                   target="_blank" rel="noopener" hidden>Print QR</a>
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
