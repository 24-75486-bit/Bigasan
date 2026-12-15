<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#07583b">
  <script>
    if (/^#(?:admin|staff)\//.test(window.location.hash)) document.documentElement.classList.add('route-restoring');
  </script>
  <title>Integrain | Jun &amp; Bebot’s Rice Retailer</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('css/styles.css?v=applicant-table-tight-actions-1') ?>">
</head>

<body class="home-view">
  <div class="route-loading" id="route-loading" role="status" aria-live="polite">
    <span class="route-loading-spinner" aria-hidden="true"></span>
    <strong>Restoring your page</strong>
    <span>Loading your section...</span>
  </div>
  <div class="request-loading" id="request-loading" role="status" aria-live="polite" aria-hidden="true">
    <div class="request-loading-card">
      <span class="route-loading-spinner" aria-hidden="true"></span>
      <strong>Loading</strong>
      <span id="request-loading-message">Processing your request…</span>
    </div>
  </div>

  <svg class="icon-library" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="icon-dashboard" viewBox="0 0 24 24">
      <rect x="3" y="3" width="8" height="8" rx="1.5" />
      <rect x="13" y="3" width="8" height="5" rx="1.5" />
      <rect x="13" y="10" width="8" height="11" rx="1.5" />
      <rect x="3" y="13" width="8" height="8" rx="1.5" />
    </symbol>
    <symbol id="icon-transactions" viewBox="0 0 24 24">
      <path d="M7 7h13l-3-3m3 3-3 3M17 17H4l3 3m-3-3 3-3" />
    </symbol>
    <symbol id="icon-clock" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="9" />
      <path d="M12 7v5l3 2" />
    </symbol>
    <symbol id="icon-wallet" viewBox="0 0 24 24">
      <rect x="3" y="5" width="18" height="15" rx="2" />
      <path d="M3 9h18m-5 5h2M7 5V3h11" />
    </symbol>
    <symbol id="icon-settings" viewBox="0 0 24 24">
      <path d="M4 7h10m4 0h2M4 17h2m4 0h10" />
      <circle cx="16" cy="7" r="2" />
      <circle cx="8" cy="17" r="2" />
    </symbol>
    <symbol id="icon-logout" viewBox="0 0 24 24">
      <path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7" />
    </symbol>
    <symbol id="icon-users" viewBox="0 0 24 24">
      <path
        d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm6-7a4 4 0 0 1 0 8m2 3a4 4 0 0 1 3 4v2" />
    </symbol>
    <symbol id="icon-box" viewBox="0 0 24 24">
      <path d="m12 3 9 5-9 5-9-5 9-5Zm-9 5v9l9 5 9-5V8m-9 5v9" />
    </symbol>
    <symbol id="icon-applicants" viewBox="0 0 24 24">
      <circle cx="9" cy="8" r="4" />
      <path d="M3 21v-2a6 6 0 0 1 12 0v2m3-13v6m-3-3h6" />
    </symbol>
    <symbol id="icon-report" viewBox="0 0 24 24">
      <path d="M4 20V10m6 10V4m6 16v-7m6 7V7" />
    </symbol>
  </svg>

  <nav class="top-nav" aria-label="Main navigation">
    <div class="nav-left">
      <button class="menu-toggle" aria-label="Open navigation" aria-expanded="false">&#9776;</button>
      <div class="nav-links">
        <a class="nav-link active" href="#home" data-page="home">Home</a>
        <a class="nav-link" href="#products" data-page="products">Products</a>
        <a class="nav-link" href="#apply">Apply</a>
        <button class="login-nav" data-login="staff">Login</button>
      </div>
    </div>
    <div class="nav-branding">
      <a class="brand" href="#home" aria-label="Jun and Bebot's home">
        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 64 64" focusable="false">
            <path
              d="M31 53V16m0 13c-8 0-13-5-14-12 8 0 13 4 14 12Zm0 8c8 0 13-5 14-12-8 0-13 4-14 12Zm0-20c-6-1-9-5-9-11 6 1 9 5 9 11Zm0-5c6-2 9-6 8-12-6 2-9 6-8 12ZM21 54h22" />
          </svg></span>
        <span class="brand-name">Jun &amp; Bebot’s<small>RICE RETAILER</small></span>
        <span class="brand-divider"></span>
        <span class="product-name">Integrain<small>Integrated Rice Retail Credit and Payroll Management
            System</small></span>
      </a>
    </div>
  </nav>



  <main>
    <section class="page active" id="home-page" data-view="home">
      <section class="hero">
        <div class="hero-copy">
          <span class="eyebrow">Good food starts with good rice</span>
          <h1>Jun &amp; Bebot's<br><em>Rice Retailer</em></h1>
          <p>Quality rice. Affordable prices.<br>For every Filipino family.</p>
          <a class="button button-light" href="#products" data-page="products">Explore our rice <span>&#8594;</span></a>
        </div>
        <div class="hero-image" role="img" aria-label="Rice sacks and golden rice fields"></div>
      </section>
      <section class="benefits" aria-label="Why shop with us">
        <article class="benefit">
          <h3>Quality products</h3>
          <p>Fresh, carefully selected rice varieties.</p>
        </article>
        <article class="benefit">
          <h3>Affordable prices</h3>
          <p>Best value for your family budget.</p>
        </article>
        <article class="benefit">
          <h3>Trusted community</h3>
          <p>Serving our neighbors with care.</p>
        </article>
      </section>
      <section class="store-story" data-team-reveal aria-labelledby="store-story-heading">
        <div class="store-story-copy">
          <span class="eyebrow">A neighborhood rice retailer</span>
          <h2 id="store-story-heading">Your Neighborhood Rice Store</h2>
          <p>Serving the Lian community with carefully selected rice varieties for everyday meals. Visit us at Kapitan Isko St, Lian, Batangas 4216, Philippines.<br></p>
        </div>
        <div class="store-story-map-wrap">
          <iframe
            class="store-story-map"
            src="https://www.google.com/maps?q=14.0387222%2C120.6505000&amp;z=17&amp;output=embed"
            title="Map pinned at Jun and Bebot's Rice Retailer coordinates"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen></iframe>
        </div>
      </section>
      <section class="home-stats" id="home-stats" aria-label="Jun and Bebot's Rice Retailer facts">
        <article class="home-stat-card" data-home-stat-reveal>
          <strong class="home-stat-number">2026</strong>
          <span class="home-stat-label">Year established</span>
        </article>
        <article class="home-stat-card" data-home-stat-reveal>
          <strong class="home-stat-number" data-home-stat="activeStaffCount" data-home-stat-value="<?= (int) ($homeStats['activeStaffCount'] ?? 0) ?>"><?= number_format((int) ($homeStats['activeStaffCount'] ?? 0)) ?></strong>
          <span class="home-stat-label">Active staff</span>
        </article>
        <article class="home-stat-card" data-home-stat-reveal>
          <strong class="home-stat-number" data-home-stat="riceProductCount" data-home-stat-value="<?= (int) ($homeStats['riceProductCount'] ?? 0) ?>"><?= number_format((int) ($homeStats['riceProductCount'] ?? 0)) ?></strong>
          <span class="home-stat-label">Rice products</span>
        </article>
      </section>
      <section class="section-head" id="products">
        <div><span class="eyebrow">From our store to your table</span>
          <h2>Our Products</h2>
        </div><button class="text-button" data-page="products">View all products &#8594;</button>
      </section>
      <div class="product-grid" id="home-products"></div>
      <section class="join-banner">
        <div><span class="eyebrow">Grow with our team</span>
          <h2>Be part of our family.</h2>
          <p>We’re always happy to meet hardworking people from our community.</p>
        </div><a class="button" href="#apply">Apply for a job <span>&#8594;</span></a>
      </section>
      <section class="job-application-section" id="apply" aria-labelledby="apply-heading">
        <div class="job-application-heading">
          <span class="eyebrow">Grow with our team</span>
          <h2 id="apply-heading">Tell us about yourself</h2>
          <p>Complete the form below to apply for a position at Jun &amp; Bebot's Rice Retailer.</p>
        </div>
        <form class="job-application-form" id="job-application-form" enctype="multipart/form-data">
          <div class="application-fields">
            <label class="field-full">Full Name
              <input name="fullName" type="text" autocomplete="name" placeholder="Juan Dela Cruz" required>
            </label>
            <label>Bday
              <input name="birthday" id="applicant-birthday" type="date" autocomplete="bday" required>
            </label>
            <label>Age
              <input name="age" id="applicant-age" type="number" placeholder="Auto-calculated from birthday" readonly required>
            </label>
            <label>Email Address
              <input name="email" type="email" autocomplete="email" placeholder="example@email.com" required>
            </label>
            <label>Contact Number
              <input name="contactNumber" type="tel" autocomplete="tel" placeholder="0912 345 6789" required>
            </label>
            <label class="field-full">Address
              <input name="address" type="text" autocomplete="street-address" maxlength="500" placeholder="House no., street, barangay, city/municipality, province" required>
            </label>
            <label class="field-full">Position
              <select name="position" required>
                <option value="" disabled selected>Select a position</option>
                <option value="Store Staff">Store Staff</option>
                <option value="Cashier">Cashier</option>
                <option value="Delivery Staff">Delivery Staff</option>
              </select>
            </label>
            <label class="field-full">Applicant picture
              <input name="photo" id="applicant-photo" type="file" accept="image/jpeg,image/png,image/webp" required>
              <small>Attach a clear photo of yourself. JPG, PNG, or WEBP, up to 2 MB.</small>
              <img id="applicant-photo-preview" class="applicant-photo-preview" alt="Applicant photo preview" hidden>
            </label>
          </div>
          <div class="application-legal-notices">
            <div class="application-legal-notice-group">
              <details id="application-privacy-policy">
                <summary>Privacy Policy — Jun &amp; Bebot's Rice Retailer</summary>
                <p>Jun &amp; Bebot's Rice Retailer collects the name, birthday and age, email address, contact number, address, position, and photo you provide. We use these details to review your application and contact you about interviews or hiring. Authorized administrators can review the application. If you are hired, relevant application details and your photo are used for your staff profile. Application records remain in the recruitment system until an administrator archives or permanently deletes them.</p>
                <label class="application-consent"><input name="privacyPolicyConsent" type="checkbox" value="accepted" required><span>I have read and agree to the Privacy Policy of Jun &amp; Bebot's Rice Retailer.</span></label>
              </details>
            </div>
            <div class="application-legal-notice-group">
              <details id="application-terms-conditions">
                <summary>Terms and Conditions — Jun &amp; Bebot's Rice Retailer</summary>
                <p>By applying, you confirm that the information and photo you submit are accurate and that you are permitted to provide them. Jun &amp; Bebot's Rice Retailer may use the contact details you provide to follow up about your application, interview, or hiring decision. Submitting an application does not guarantee an interview or employment. If hired, your application information may be used to create your staff account and profile.</p>
                <label class="application-consent"><input name="termsConsent" type="checkbox" value="accepted" required><span>I have read and agree to the Terms and Conditions of Jun &amp; Bebot's Rice Retailer.</span></label>
              </details>
            </div>
          </div>
          <button class="button application-submit" type="submit">Submit application <span>&#8594;</span></button>
          <p class="application-message" id="application-message" role="status" aria-live="polite"></p>
        </form>
      </section>
      <?= view('partials/team', ['teamMembers' => $teamMembers ?? []]) ?>
    </section>

    <section class="page" id="login-page" data-view="login">
      <div class="login-wrap">
        <div class="login-intro"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 64 64" focusable="false">
              <path
                d="M31 53V16m0 13c-8 0-13-5-14-12 8 0 13 4 14 12Zm0 8c8 0 13-5 14-12-8 0-13 4-14 12Zm0-20c-6-1-9-5-9-11 6 1 9 5 9 11Zm0-5c6-2 9-6 8-12-6 2-9 6-8 12ZM21 54h22" />
            </svg></span><span class="eyebrow">Integrain Portal</span>
          <h1>Welcome back</h1>
          <p>Sign in to your account. Integrain will open the dashboard assigned to your account.</p>
          <div class="login-help">Staff signing in for the first time should use the temporary password sent to their email, then create a new password.</div>
        </div>
        <form class="login-form" id="login-form"><span class="eyebrow">Secure sign in</span>
          <h2>Sign in to your account</h2>
          <p>Your account determines which dashboard you can access.</p><label>Email address<input type="email"
              id="login-email" required placeholder="name@example.com" autocomplete="username"></label><label>Password
            <div class="password-field"><input type="password" id="login-password" required
                placeholder="Enter your password" autocomplete="current-password"><button class="password-visibility-toggle" type="button"
                id="toggle-password" data-target="login-password" aria-label="Show password" aria-pressed="false" title="Show password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg></button></div>
          </label><button id="forgot-password-open" class="forgot-password-link" type="button">Forgot password?</button><button class="button full" type="submit">Sign in <span>&#8594;</span></button>
          <p class="login-error" id="login-error" role="alert"></p><button class="back-home" type="button"
            data-page="home">&#8592; Back to home</button>
        </form>
      </div>
    </section>

    <dialog id="forgot-password-dialog" class="applicant-details-dialog forgot-password-dialog" aria-labelledby="forgot-password-title">
      <div class="applicant-details-content">
        <div class="panel-title"><div><h2 id="forgot-password-title">Reset your password</h2><p>Follow the steps to reset your account password.</p></div><button class="icon-button" type="button" data-close-password-reset aria-label="Close">&#215;</button></div>
        <div id="reset-step-email">
          <form id="reset-email-form" class="password-setup-form">
            <label for="reset-email">Email address<input id="reset-email" type="email" autocomplete="email" required placeholder="name@example.com"></label>
            <button class="button full" type="submit">Continue</button>
          </form>
        </div>
        <div id="reset-step-confirm" hidden>
          <p>Send a password reset code to <strong id="reset-confirm-email"></strong>?</p>
          <div class="product-edit-actions"><button id="reset-confirm-no" class="button button-secondary" type="button">No, go back</button><button id="reset-confirm-yes" class="button" type="button">Yes, send code</button></div>
        </div>
        <div id="reset-step-code" hidden>
          <p>Enter the 6-digit code sent to your email. The code expires in 10 minutes.</p>
          <form id="reset-code-form" class="password-setup-form">
            <label for="reset-code">Verification code<input id="reset-code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6" required placeholder="6-digit code"></label>
            <button class="button full" type="submit">Verify code</button>
          </form>
          <button id="reset-request-new-code" class="forgot-password-link" type="button">Request a new code</button>
        </div>
        <div id="reset-step-password" hidden>
          <div class="reset-password-step-heading"><span class="eyebrow">Account security</span><h3>Create a new password</h3><p>Choose a private password with at least 10 characters for your staff account.</p></div>
          <form id="reset-password-form" class="password-setup-form">
            <label for="reset-new-password">New password<span class="staff-password-field"><input id="reset-new-password" type="password" minlength="10" autocomplete="new-password" required><button class="password-visibility-toggle" type="button" data-target="reset-new-password" aria-label="Show new password" aria-pressed="false" title="Show password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg></button></span></label>
            <label for="reset-confirm-password">Confirm new password<span class="staff-password-field"><input id="reset-confirm-password" type="password" minlength="10" autocomplete="new-password" required><button class="password-visibility-toggle" type="button" data-target="reset-confirm-password" aria-label="Show confirmation password" aria-pressed="false" title="Show password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg></button></span></label>
            <button class="button full" type="submit">Change password</button>
          </form>
        </div>
        <p id="reset-flow-message" class="login-error reset-flow-message" role="status" aria-live="polite"></p>
      </div>
    </dialog>

    <section class="page" id="password-setup-page" data-view="password-setup">
      <div class="password-setup-wrap">
        <article class="panel password-setup-card">
          <div class="panel-title"><div><span class="eyebrow">First sign-in</span><h2>Set your staff password</h2><p>Check your account details, then create a private password with at least 10 characters.</p></div></div>
          <div class="staff-onboarding-profile">
            <img id="onboarding-photo" alt="Your applicant photo" hidden>
            <dl><div><dt>Name</dt><dd id="onboarding-name"></dd></div><div><dt>Email</dt><dd id="onboarding-email"></dd></div><div><dt>Address</dt><dd id="onboarding-address"></dd></div><div><dt>Position</dt><dd id="onboarding-position"></dd></div></dl>
          </div>
          <form id="password-setup-form" class="password-setup-form">
            <label for="new-staff-password">New password
              <span class="staff-password-field"><input id="new-staff-password" type="password" minlength="10" autocomplete="new-password" required><button class="password-visibility-toggle" type="button" data-target="new-staff-password" aria-label="Show new password" aria-pressed="false" title="Show password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg></button></span>
            </label>
            <label for="confirm-staff-password">Confirm new password
              <span class="staff-password-field"><input id="confirm-staff-password" type="password" minlength="10" autocomplete="new-password" required><button class="password-visibility-toggle" type="button" data-target="confirm-staff-password" aria-label="Show confirmation password" aria-pressed="false" title="Show password"><svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg></button></span>
            </label>
            <p id="password-setup-message" class="login-error" role="alert"></p>
            <button class="button full" type="submit">Review password</button>
          </form>
        </article>
      </div>
      <dialog id="password-confirm-dialog" class="applicant-details-dialog" aria-labelledby="password-confirm-title">
        <div class="applicant-details-content">
          <div class="panel-title"><div><h2 id="password-confirm-title">Confirm your new password</h2><p>Make sure these account details are yours.</p></div></div>
          <img id="confirm-profile-photo" class="applicant-detail-photo" alt="Your applicant photo" hidden>
          <p><b>Name:</b> <span id="confirm-profile-name"></span></p><p><b>Email:</b> <span id="confirm-profile-email"></span></p><p><b>Address:</b> <span id="confirm-profile-address"></span></p><p><b>Position:</b> <span id="confirm-profile-position"></span></p><p><b>Password:</b> <span>••••••••••</span></p>
          <div class="product-edit-actions"><button id="edit-password-setup" class="button button-secondary" type="button">No, review again</button><button id="confirm-password-setup" class="button" type="button">Yes, save password</button></div>
        </div>
      </dialog>
    </section>

    <?= view('staff/dashboard', ['todayLabel' => $todayLabel ?? '']) ?>

    <section class="page" id="admin-page" data-view="admin">
      <div class="portal-shell">
        <button class="sidebar-toggle" type="button" aria-label="Hide sidebar" aria-expanded="true">&#8249;</button>
        <aside class="sidebar"><a class="side-brand" href="#home"><span class="brand-mark" aria-hidden="true"><svg
                viewBox="0 0 64 64" focusable="false">
                <path
                  d="M31 53V16m0 13c-8 0-13-5-14-12 8 0 13 4 14 12Zm0 8c8 0 13-5 14-12-8 0-13 4-14 12Zm0-20c-6-1-9-5-9-11 6 1 9 5 9 11Zm0-5c6-2 9-6 8-12-6 2-9 6-8 12ZM21 54h22" />
              </svg></span><span>Jun &amp;
              Bebot’s<small>RICE RETAILER</small></span></a>
          <p class="side-label">ADMIN PORTAL</p>
          <button class="side-link selected" data-admin="overview"><svg class="nav-icon">
              <use href="#icon-dashboard" />
            </svg><span>Dashboard</span></button><button class="side-link" data-admin="employees"><svg class="nav-icon">
              <use href="#icon-users" />
            </svg><span>Employees</span></button><button class="side-link" data-admin="attendance"><svg
              class="nav-icon">
              <use href="#icon-clock" />
            </svg><span>Attendance</span></button><button class="side-link" data-admin="products"><svg class="nav-icon">
              <use href="#icon-box" />
            </svg>
            <span>Add product</span></button><button class="side-link" data-admin="applicants"><svg class="nav-icon">
              <use href="#icon-applicants" />
            </svg>
            <span>Applicants</span><i class="badge"><?= esc((string) ($pendingApplicantCount ?? 0)) ?></i></button><button class="side-link" data-admin="salary"><svg
              class="nav-icon">
              <use href="#icon-wallet" />
            </svg>
            <span>Salary</span></button><button class="side-link" data-admin="reports"><svg class="nav-icon">
              <use href="#icon-report" />
            </svg>
            <span>Reports</span></button>
          <div class="side-bottom"><button class="side-link" data-admin="settings"><svg class="nav-icon">
                <use href="#icon-settings" />
              </svg><span>Settings</span></button><button class="side-link" data-logout><svg class="nav-icon">
                <use href="#icon-logout" />
              </svg><span>Log out</span></button></div>
        </aside>
        <div class="portal-content">
          <div class="portal-heading">
            <div><span class="eyebrow"><?= esc($todayLabel ?? '') ?></span>
              <h1 id="admin-heading">Dashboard</h1>
              <p>Here’s what’s happening at your store today.</p>
            </div><button class="avatar">JB</button>
          </div>
          <div id="admin-module-content" aria-live="polite"></div>
        </div>
      </div>
    </section>

    <dialog class="product-edit-dialog logout-confirm-dialog" id="logout-confirm-dialog" aria-labelledby="logout-confirm-title">
      <div class="product-edit-form">
        <div class="panel-title"><div><h2 id="logout-confirm-title">Log out?</h2><p>Are you sure you want to log out of your account?</p></div></div>
        <p class="logout-confirm-message" id="logout-confirm-message" role="status" aria-live="polite"></p>
        <div class="product-edit-actions"><button class="button button-secondary" id="logout-confirm-no" type="button">No, stay</button><button class="button" id="logout-confirm-yes" type="button">Yes, log out</button></div>
      </div>
    </dialog>

    <dialog class="welcome-dialog" id="welcome-dialog" aria-labelledby="welcome-title">
      <div class="welcome-card">
        <button class="welcome-close" type="button" data-close-welcome aria-label="Close welcome message">&times;</button>
        <p class="welcome-eyebrow" id="welcome-role">PORTAL</p>
        <h2 id="welcome-title">Welcome!</h2>
        <p class="welcome-name" id="welcome-name"></p>
        <p class="welcome-copy">You are signed in and ready to continue.</p>
      </div>
    </dialog>

    <section class="page" id="products-page" data-view="products">
      <div class="inner-page"><span class="eyebrow">Fresh from our store</span>
        <h1>Find your family’s favorite</h1>
        <p>Quality rice for every meal and every budget.</p>
        <div class="filters"><button class="filter active" data-filter="All">All rice</button><button class="filter"
            data-filter="Regular">Regular</button><button class="filter" data-filter="Well Milled">Well
            milled</button><button class="filter" data-filter="Premium">Premium</button></div>
        <div class="product-grid" id="all-products"></div>
      </div>
    </section>
    <dialog class="product-detail-dialog" id="product-detail-dialog" aria-labelledby="product-detail-title">
      <div class="product-detail-shell">
        <div class="product-detail-header">
          <div><span class="product-detail-eyebrow">RICE PRODUCT DETAILS</span><h2 id="product-detail-title"></h2></div>
          <button type="button" class="product-detail-close" data-close-product-details aria-label="Close product details">&#215;</button>
        </div>
        <div class="product-detail-content">
          <img id="product-detail-image" src="" alt="">
          <div class="product-detail-facts">
            <div><span>Category</span><strong id="product-detail-category"></strong></div>
            <div><span>Price per kilo</span><strong id="product-detail-kilo"></strong></div>
            <div><span>Price per 25 kg sack</span><strong id="product-detail-sack"></strong></div>
          </div>
          <section class="product-detail-description"><h3>Description</h3><p id="product-detail-description"></p></section>
        </div>
        <div class="product-detail-footer"><button type="button" class="button" data-close-product-details>Close</button></div>
      </div>
    </dialog>
  </main>
  <footer class="site-footer">
    <div class="footer-grid">
      <section class="footer-about">
        <a class="footer-brand" href="#home" data-page="home"><span>&#127806;</span> Jun &amp; Bebot&#8217;s</a>
        <p>Quality rice for every Filipino family.</p>
        <small>&copy; 2026 Integrain</small>
      </section>
      <section class="footer-column">
        <h2>Explore</h2>
        <a href="#products" data-page="products">Our rice products</a>
        <a href="#apply">Join our team</a>
      </section>
      <section class="footer-column">
        <h2>Contact</h2>
        <p>Questions about our rice or services?</p>
        <button type="button" class="footer-chat-open">Chat with us</button>
      </section>
      <section class="footer-column">
        <h2>Store hours</h2>
        <p>Mon - Sun, 5:00 AM TO 5:00 PM</p>
      </section>
    </div>
  </footer>
  <div class="chat-launcher" id="chat-launcher">
    <button class="chat-launcher-button" id="chat-open" type="button" aria-label="Open store chat"
      aria-controls="chat-box" aria-expanded="false">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-3.5 2 1.1-4A7.5 7.5 0 1 1 20 11.5Z" />
        <path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" />
      </svg>
    </button>
  </div>
  <aside class="chat-box" id="chat-box" aria-label="Store assistant" aria-hidden="true">
    <div class="chat-head">
      <div><span>&#10022;</span><b>Store Assistant<small>Here to help you</small></b></div><button id="chat-close"
        aria-label="Close chat">&#215;</button>
    </div>
    <div class="chat-messages" id="chat-messages">
      <div class="chat-bubble bot">Hi there! 👋 Ask me about our rice, prices, store hours, or applying to join our
        team.</div><button class="quick-question">What are your store hours?</button><button class="quick-question">Do
        you have rice for cooking?</button><a class="quick-question apply-question" href="#apply">Apply for a job</a>
    </div>
    <form id="chat-form"><input id="chat-input" placeholder="Type your message..." aria-label="Message"><button
        aria-label="Send message">&#10148;</button></form>
  </aside>
  <div class="toast" id="toast" role="status"></div>
  <dialog class="product-edit-dialog admin-archive-dialog" id="admin-archive-confirm-dialog" aria-labelledby="admin-archive-confirm-title">
    <div class="product-edit-form">
      <div class="panel-title"><div><h2 id="admin-archive-confirm-title">Archive this record?</h2><p id="admin-archive-confirm-copy">This record will be moved to the archive and can be restored later.</p></div></div>
      <p><strong id="admin-archive-confirm-name"></strong></p>
      <div class="product-edit-actions"><button class="button button-secondary" type="button" data-cancel-archive>No, cancel</button><button class="button" type="button" id="admin-archive-confirm-yes">Yes, archive</button></div>
    </div>
  </dialog>
  <script src="<?= base_url('js/userErrors.js') ?>" defer></script>
  <script src="<?= base_url('js/products.js?v=auto-refresh-1') ?>" defer></script>
  <script src="<?= base_url('js/homeStats.js?v=home-stats-live-2') ?>" defer></script>
  <script src="<?= base_url('js/chatController.js') ?>" defer></script>
  <script>window.adminViewsUrl = <?= json_encode(site_url('admin/views')) ?>;</script>
  <script>window.authLoginUrl = <?= json_encode(site_url('api/auth/login')) ?>;</script>
  <script>window.authSessionUrl = <?= json_encode(site_url('api/auth/session')) ?>;</script>
  <script>window.authLogoutUrl = <?= json_encode(site_url('api/auth/logout')) ?>;</script>
  <script>window.passwordResetRequestUrl = <?= json_encode(site_url('api/auth/password-reset/request')) ?>;</script>
  <script>window.passwordResetVerifyUrl = <?= json_encode(site_url('api/auth/password-reset/verify')) ?>;</script>
  <script>window.passwordResetCompleteUrl = <?= json_encode(site_url('api/auth/password-reset/complete')) ?>;</script>
  <script>window.passwordSetupUrl = <?= json_encode(site_url('api/auth/setup-password')) ?>;</script>
  <script>window.staffViewsUrl = <?= json_encode(site_url('staff/views')) ?>;</script>
  <script>window.employeeAttendanceUrl = <?= json_encode(site_url('api/admin/employees')) ?>;</script>
  <script>window.salaryAdvanceUrl = <?= json_encode(site_url('api/staff/salary-advances')) ?>;</script>
  <script>window.salaryClaimUrl = <?= json_encode(site_url('api/staff/salary-claims')) ?>;</script>
  <script>window.adminSalaryRequestsUrl = <?= json_encode(site_url('api/admin/salary-requests')) ?>;</script>
  <script>window.adminSalaryRepaymentsUrl = <?= json_encode(site_url('api/admin/salary-repayments')) ?>;</script>
  <script>window.productsUrl = <?= json_encode(site_url('api/products')) ?>;</script>
  <script>window.homeStatsUrl = <?= json_encode(site_url('api/public/home-stats')) ?>;</script>
  <script>window.productArchiveUrl = <?= json_encode(site_url('api/admin/products')) ?>;</script>
  <script>window.employeeArchiveUrl = <?= json_encode(site_url('api/admin/employees')) ?>;</script>
  <script>window.applicantArchiveUrl = <?= json_encode(site_url('api/admin/applicants')) ?>;</script>
  <script>window.productsAssetBase = <?= json_encode(base_url()) ?>;</script>
  <script>window.applicantsUrl = <?= json_encode(site_url('api/applicants')) ?>;</script>
  <script>window.applicantAdminUrl = <?= json_encode(site_url('api/admin/applicants')) ?>;</script>
  <script src="<?= base_url('js/adminController.js?v=admin-reports-live-2') ?>" defer></script>
  <script src="<?= base_url('js/adminDashboard.js?v=staff-pay-charts-2') ?>" defer></script>
  <script src="<?= base_url('js/adminTableSearch.js') ?>" defer></script>
  <script src="<?= base_url('js/adminProducts.js?v=loading-popup-1') ?>" defer></script>
  <script src="<?= base_url('js/adminApplicants.js?v=applicant-custom-confirm-1') ?>" defer></script>
  <script src="<?= base_url('js/adminAttendance.js?v=loading-popup-1') ?>" defer></script>
  <script src="<?= base_url('js/adminArchives.js?v=archive-permanent-delete-4') ?>" defer></script>
  <script src="<?= base_url('js/adminAttendanceCalendar.js') ?>" defer></script>
  <script src="<?= base_url('js/adminSalary.js?v=loading-popup-1') ?>" defer></script>
  <script src="<?= base_url('js/appController.js?v=logout-loading-1') ?>" defer></script>
</body>

</html>
