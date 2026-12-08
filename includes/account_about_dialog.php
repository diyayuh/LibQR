<dialog class="admin-account-dialog library-about" id="library-about"
        aria-labelledby="library-about-heading" closedby="none">
    <form method="dialog" class="library-about-layout">
        <div class="library-about-scroll" tabindex="0" role="region" aria-label="About VSU QRLibrary details">
            <header class="library-about-hero">
                <img class="library-brand-logo library-about-logo" src="../assets/images/libra-logo.png"
                     width="600" height="326" alt="LibRA">
                <h2 id="library-about-heading">VSU QRLibrary (LibRA)</h2>
                <p class="library-about-subtitle">QR-Based Library Management System</p>
                <p class="library-about-tagline">Connecting Knowledge Through Technology</p>
                <p class="library-about-version">Version 1.0</p>
            </header>

            <div class="library-about-content">
                <p class="library-about-overview">
                    VSU QRLibrary (LibRA) is a web-based library management system developed for
                    Visayas State University Isabel. It integrates QR code technology to simplify
                    library transactions, improve book inventory management, and provide an efficient
                    and accessible digital library experience.
                </p>

                <section aria-labelledby="library-about-features">
                    <h3 id="library-about-features">Key Features</h3>
                    <ul class="library-about-features" role="list">
                        <?php foreach ([
                            ['book-up', 'QR Code-Based Borrowing and Returning'],
                            ['book-open', 'Digital Book Catalog'],
                            ['qr-code', 'Student QR Identification'],
                            ['history', 'Borrowing History and Monitoring'],
                            ['tags', 'Inventory and Category Management'],
                            ['bell', 'Library Notifications'],
                            ['shield-check', 'Email Verification and Loan Notifications'],
                        ] as [$aboutFeatureIcon, $aboutFeatureLabel]): ?>
                            <li>
                                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#<?= $aboutFeatureIcon ?>"></use></svg>
                                <span><?= $aboutFeatureLabel ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section aria-labelledby="library-about-technologies">
                    <h3 id="library-about-technologies">Technologies Used</h3>
                    <ul class="library-about-technologies" role="list">
                        <?php foreach ([
                            ['html5', 'HTML5'],
                            ['css3', 'CSS3'],
                            ['javascript', 'Vanilla JavaScript'],
                            ['bootstrap', 'Bootstrap 5.3.3'],
                            ['php', 'PHP'],
                            ['mysql', 'MariaDB / MySQL'],
                        ] as [$aboutTechIcon, $aboutTechLabel]): ?>
                            <li>
                                <svg class="library-about-tech-logo" aria-hidden="true"><use href="../assets/library-about-logos.svg#<?= $aboutTechIcon ?>"></use></svg>
                                <span><?= $aboutTechLabel ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section aria-labelledby="library-about-libraries">
                    <h3 id="library-about-libraries">Libraries and Integrations</h3>
                    <ul class="library-about-technologies" role="list">
                        <li>Endroid QR Code</li>
                        <li>BaconQrCode</li>
                        <li>html5-qrcode</li>
                        <li>Lucide Icons</li>
                        <li>PHPMailer</li>
                        <li>Brevo SMTP</li>
                    </ul>
                </section>

                <section aria-labelledby="library-about-tools">
                    <h3 id="library-about-tools">Development and Deployment Tools</h3>
                    <ul class="library-about-technologies" role="list">
                        <li>Visual Studio Code</li>
                        <li>XAMPP</li>
                        <li>Composer</li>
                        <li>Git</li>
                        <li>GitHub</li>
                        <li>phpMyAdmin</li>
                        <li>FileZilla</li>
                        <li>InfinityFree</li>
                        <li>OpenAI Codex</li>
                    </ul>
                </section>

                <section class="library-about-credits" aria-labelledby="library-about-university">
                    <h3 id="library-about-university">Visayas State University – Isabel</h3>
                    <p>Department of Information Technology</p>
                    <p>Academic Year 2026–2027</p>
                    <p class="library-about-note">Developed by Dia Carla R. Pepito and Angelyn C. Esnaldo</p>
                </section>
            </div>
        </div>

        <footer class="library-about-footer">
            <small>&copy; 2026 VSU QRLibrary</small>
            <button type="submit" class="btn btn-primary" data-account-dialog-close autofocus>Close</button>
        </footer>
    </form>
</dialog>
