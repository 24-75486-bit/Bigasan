    <section class="page" id="staff-page" data-view="staff">
      <div class="portal-shell">
        <button class="sidebar-toggle" type="button" aria-label="Hide sidebar" aria-expanded="true">&#8249;</button>
        <aside class="sidebar"><a class="side-brand" href="#home"><span class="brand-mark" aria-hidden="true"><svg
                viewBox="0 0 64 64" focusable="false">
                <path
                  d="M31 53V16m0 13c-8 0-13-5-14-12 8 0 13 4 14 12Zm0 8c8 0 13-5 14-12-8 0-13 4-14 12Zm0-20c-6-1-9-5-9-11 6 1 9 5 9 11Zm0-5c6-2 9-6 8-12-6 2-9 6-8 12ZM21 54h22" />
              </svg></span><span>Jun &amp;
              Bebot’s<small>RICE RETAILER</small></span></a>
          <p class="side-label">STAFF PORTAL</p>
          <button class="side-link selected" data-staff="overview"><svg class="nav-icon">
              <use href="#icon-dashboard" />
            </svg><span>Dashboard</span></button><button class="side-link" data-staff="transactions"><svg
              class="nav-icon">
              <use href="#icon-transactions" />
            </svg><span>Transactions</span></button><button class="side-link" data-staff="attendance"><svg
              class="nav-icon">
              <use href="#icon-clock" />
            </svg><span>Attendance</span></button><button class="side-link" data-staff="salary"><svg class="nav-icon">
              <use href="#icon-wallet" />
            </svg>
            <span>Salary</span></button>
          <div class="side-bottom"><button class="side-link" data-staff="settings"><svg class="nav-icon">
                <use href="#icon-settings" />
              </svg><span>Settings</span></button><button class="side-link" data-logout><svg class="nav-icon">
                <use href="#icon-logout" />
              </svg><span>Log out</span></button></div>
        </aside>
        <div class="portal-content">
          <div class="portal-heading">
            <div><span class="eyebrow"><?= esc($todayLabel ?? '') ?></span>
              <h1 id="staff-heading">Good morning, Maria <span>&#9728;</span></h1>
              <p id="staff-description">Your personal overview and latest activity.</p>
            </div><button class="avatar">MR</button>
          </div>
          <div id="staff-module-content" aria-live="polite"></div>
        </div>
      </div>
    </section>
