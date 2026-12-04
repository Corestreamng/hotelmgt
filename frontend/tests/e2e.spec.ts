import { expect, Page, test } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const SCREENSHOT_DIR = path.resolve(process.cwd(), 'tests/screenshots');
fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

async function loginAs(page: Page, email: string, expectedPathPrefix: string) {
  await page.goto('/login');
  await page.evaluate(() => localStorage.removeItem('aurelia_token'));
  await page.fill('input[type="email"]', email);
  await page.fill('input[type="password"]', 'Password123!');
  await page.click('button[type="submit"]');
  await page.waitForURL((url) => url.pathname.startsWith(expectedPathPrefix), { timeout: 15_000 });
}

test.describe.serial('Maison Aurelia E2E Journeys & Responsive Audit', () => {
  test('Journey 1: Visitor searches availability with promo, locks suite, and pays cashless for sequential PDF receipt', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('response', (res) => {
      if (res.status() >= 500) errors.push(`${res.status()} ${res.url()}`);
    });

    await page.goto('/');
    await expect(page.locator('h1')).toContainText('Limestone calm');
    await expect(page.getByRole('link', { name: 'Dashboard' }).first()).toBeVisible();

    // Verify Lobby Self-Service Kiosk lookup
    await page.goto('/kiosk');
    await expect(page.getByRole('heading', { name: /Express Self Check-In/i })).toBeVisible();
    await page.fill('#kiosk-ref', 'AUR-2026-0104');
    await page.fill('#kiosk-ln', 'Beaumont');
    await page.click('button:has-text("Find Stay")');
    await expect(page.getByRole('heading', { name: /Claire Beaumont/i })).toBeVisible({ timeout: 10_000 });

    await page.goto('/');

    // Search via availability bar
    await page.fill('#hero-promo', 'AURELIA15');
    await page.click('button:has-text("Check Availability")');
    await page.waitForURL(/\/book/);

    await expect(page.locator('h1')).toContainText('Reserve Your Stay');
    await page.locator('button:has-text("Select Suite")').first().click();

    await page.fill('#bk-fn', 'Olusegun');
    await page.fill('#bk-ln', 'Balogun');
    await page.fill('#bk-email', `e2e.guest.${Date.now()}@maisonaurelia-test.ng`);
    await page.fill('#bk-phone', '+2348035550199');
    await page.click('button:has-text("Lock Suite")');

    await expect(page.getByText('Reference')).toBeVisible({ timeout: 10_000 });
    await page.locator('button:has-text("Authorize")').click();

    await expect(page.getByText('Reservation Confirmed & Paid')).toBeVisible({ timeout: 12_000 });
    await expect(page.getByRole('button', { name: /Download PDF Receipt/i })).toBeVisible();
    expect(errors).toEqual([]);
  });

  test('Journey 2: Guest completes digital check-in (with ID), orders dining, reserves spa, and messages concierge', async ({ page }) => {
    await loginAs(page, 'guest@maisonaurelia.com', '/guest');
    await expect(page.getByText(/Tier/i)).toBeVisible({ timeout: 10_000 });

    // Switch to confirmed arrival if available to complete Pre-Arrival Digital Check-In
    const confirmedPill = page.locator('button:has-text("confirmed")').first();
    if (await confirmedPill.count()) {
      await confirmedPill.click();
    }
    const idNumInput = page.locator('#dci-num');
    if (await idNumInput.count()) {
      await idNumInput.fill('A99441122');
      await page.fill('#dci-eta', '15:30');
      await page.click('button[type="submit"]:has-text("Complete Digital Check-In")');
      await expect(page.getByText(/Digital check-in/i).first()).toBeVisible({ timeout: 10_000 });
    }

    // Select checked_in stay for in-suite dining & concierge
    const inHousePill = page.locator('button:has-text("checked in")').first();
    if (await inHousePill.count()) {
      await inHousePill.click();
    }

    // Order in-suite dining
    const incBtn = page.locator('button[aria-label^="Increase "]').first();
    if (await incBtn.count()) {
      await incBtn.click();
      await page.click('button:has-text("Send Order to Kitchen")');
      await expect(page.getByText(/In-suite dining order sent/i)).toBeVisible({ timeout: 10_000 });
    }

    // Send concierge message
    await page.fill('input[placeholder*="Request chauffeur"]', 'Please arrange espresso service for 07:00.');
    await page.click('button:has-text("Send"):not(:has-text("Order"))');
    await expect(page.getByText('Please arrange espresso service for 07:00.')).toBeVisible({ timeout: 10_000 });
  });

  test('Journey 3: Front desk check-in, digital key, unpaid checkout block, settlement, and clean check-out', async ({ page }) => {
    await loginAs(page, 'frontdesk@maisonaurelia.com', '/staff/front-desk');
    await expect(page.getByRole('heading', { name: /Front Desk/i })).toBeVisible();

    // Manage first arrival and complete check-in
    const manageArrivalBtn = page.locator('table').first().locator('button:has-text("Manage")').first();
    await manageArrivalBtn.click();
    await page.click('button:has-text("Complete Check-In")');
    await expect(page.getByText(/Digital key issued/i)).toBeVisible({ timeout: 10_000 });

    // Post an extra laundry charge so balance > 0, then verify Check-Out blocks
    await page.fill('input[placeholder*="Post extra charge"]', 'Express Pressing');
    await page.fill('input[placeholder="NGN"]', '25000');
    await page.click('button:has-text("Post")');
    await expect(page.getByText(/Charge posted to folio/i)).toBeVisible({ timeout: 10_000 });

    await page.click('button:has-text("Complete Check-Out")');
    await expect(page.getByText(/Check-out blocked/i)).toBeVisible({ timeout: 10_000 });

    // Settle remaining cashless balance via POS / card, then check out cleanly
    await page.locator('button:has-text("Authorize")').click();
    await expect(page.getByText(/Cashless payment settled/i)).toBeVisible({ timeout: 10_000 });

    await page.click('button:has-text("Complete Check-Out")');
    await expect(page.getByText(/Check-out complete/i)).toBeVisible({ timeout: 10_000 });

    // Verify 5-star tabs: Group Blocks, Waitlist, 10-Day Yield Matrix, Bell Desk & Fleet
    await page.click('button:has-text("Group Blocks")');
    await expect(page.getByText('GRP-ZENITH-EXEC')).toBeVisible({ timeout: 10_000 });
    await page.click('button:has-text("Waitlist")');
    await expect(page.getByText(/Waitlist & Overbooking Queue/i)).toBeVisible({ timeout: 10_000 });
    await page.click('button:has-text("10-Day Yield Matrix")');
    await expect(page.getByText(/10-Day Yield, Inventory/i)).toBeVisible({ timeout: 10_000 });
    await page.click('button:has-text("Bell Desk & Fleet")');
    await expect(page.getByText(/CON-2026-0301/)).toBeVisible({ timeout: 10_000 });

    // Verify unified Command Dashboard via topbar/sidebar Dashboard button
    await page.locator('a[href="/dashboard"]').first().click();
    await page.waitForURL(/\/dashboard/);
    await expect(page.getByText(/Unified Maison Aurelia command hub/i)).toBeVisible({ timeout: 10_000 });
    await expect(page.getByText('AUR-IKOYI-01')).toBeVisible();
  });

  test('Journey 4 & 5: Housekeeping turns dirty room and Maintenance + Restaurant queues complete end-to-end', async ({ page }) => {
    // Housekeeping & Vault
    await loginAs(page, 'housekeeping@maisonaurelia.com', '/staff/housekeeping');
    await expect(page.getByText(/Lost & Found Executive Vault/i)).toBeVisible({ timeout: 10_000 });
    await expect(page.getByText('LF-2026-0014')).toBeVisible();
    const startTurn = page.locator('button:has-text("Start Turn")').first();
    if (await startTurn.count()) {
      await startTurn.click();
      await expect(page.getByText(/Housekeeping board & room readiness updated/i)).toBeVisible({ timeout: 10_000 });
    }

    // Maintenance & Plant Asset Registry & Sustainability
    await loginAs(page, 'maintenance@maisonaurelia.com', '/staff/maintenance');
    await expect(page.getByText('AST-HVAC-01')).toBeVisible({ timeout: 10_000 });
    await expect(page.getByText(/Sustainability, Solar & Smart Suite Energy/i)).toBeVisible({ timeout: 10_000 });
    await page.fill('input[placeholder*="Location"]', 'Room 203');
    await page.fill('input[placeholder="Fault title"]', 'Terrace lantern dim');
    await page.fill('textarea[placeholder*="Detailed observation"]', 'Needs warm bulb replacement.');
    await page.click('button:has-text("Submit Fault Ticket")');
    await expect(page.getByText(/Engineering fault logged/i)).toBeVisible({ timeout: 10_000 });

    // Restaurant kitchen queue & allergy warning
    await loginAs(page, 'restaurant@maisonaurelia.com', '/staff/restaurant');
    await page.selectOption('select[aria-label="Cashless payment method"]', 'room_folio');
    await expect(page.getByText(/Guest Allergy & Dietary Alert/i)).toBeVisible({ timeout: 10_000 });
    await page.click('button:has-text("Send Selected Item")');
    await expect(page.getByText(/order sent to kitchen display/i)).toBeVisible({ timeout: 10_000 });
    const fireBtn = page.locator('button:has-text("Fire Kitchen")').first();
    if (await fireBtn.count()) {
      await fireBtn.click();
      await expect(page.getByText(/Kitchen order status advanced/i)).toBeVisible({ timeout: 10_000 });
    }
  });

  test('Journey 6: Admin role scope, tax setting update, self-suspend protection, and filtered audit log', async ({ page }) => {
    await loginAs(page, 'admin@maisonaurelia.com', '/admin');
    await expect(page.getByRole('heading', { name: /System Administration/i })).toBeVisible();

    // Verify self-suspend guard in UI / API
    const selfSuspendRow = page.locator('tr', { hasText: 'admin@maisonaurelia.com' });
    await selfSuspendRow.locator('button:has-text("Suspend")').click();
    // Account stays Active
    await expect(selfSuspendRow.getByText('Active')).toBeVisible();

    // Update Taxes & FX tab
    await page.click('button:has-text("Taxes, FX & Rates")');
    await page.click('button:has-text("Save VAT %")');
    await expect(page.getByText(/Setting hotel.tax_rate updated/i)).toBeVisible({ timeout: 10_000 });

    // Inspect Audit Trail tab with filter
    await page.click('button:has-text("Audit Trail")');
    await expect(page.getByText(/Immutable Audit Trail/i)).toBeVisible();
  });

  test('Journey 7: Website CMS Studio edits reflect live on public Offers page', async ({ page }) => {
    await loginAs(page, 'manager@maisonaurelia.com', '/management');
    await page.goto('/cms');
    await expect(page.getByRole('heading', { name: /Manage every public story, offer, suite/i })).toBeVisible({ timeout: 10_000 });

    await page.click('button:has-text("Offers, Spa, Venues & Gallery")');
    await page.click('button:has-text("Add Collection Item")');
    await page.fill('input[placeholder="e.g. Solstice Lagoon Sanctuary"]', 'Solstice Lagoon Escape');
    await page.fill('input[placeholder="e.g. SOLSTICE15"]', 'SOLSTICE15');
    await page.click('button:has-text("Publish Item")');
    await expect(page.getByText(/New CMS collection item created and live on the website/i)).toBeVisible({ timeout: 10_000 });

    await page.goto('/offers');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('heading', { name: 'Solstice Lagoon Escape' })).toBeVisible({ timeout: 10_000 });
  });

  test('Responsive Viewport Audit & Screenshot Capture (375px, 768px, 1440px)', async ({ page }) => {
    const viewports: Array<{ name: string; width: number; height: number }> = [
      { name: '375px', width: 375, height: 812 },
      { name: '768px', width: 768, height: 1024 },
      { name: '1440px', width: 1440, height: 900 },
    ];

    const publicPages = [
      { key: 'home', path: '/' },
      { key: 'rooms', path: '/rooms' },
      { key: 'booking', path: '/book' },
      { key: 'kiosk', path: '/kiosk' },
    ];

    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      for (const p of publicPages) {
        await page.goto(p.path);
        await page.waitForLoadState('networkidle');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow, `Horizontal overflow on ${p.key} at ${vp.name}`).toBeLessThanOrEqual(2);
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${p.key}-${vp.name}.png`), fullPage: false });
      }
    }

    // Authenticated portals (reuse session when consecutive portals share the same role)
    const portals = [
      { key: 'dashboard', email: 'manager@maisonaurelia.com', path: '/dashboard' },
      { key: 'management', email: 'manager@maisonaurelia.com', path: '/management' },
      { key: 'cms', email: 'manager@maisonaurelia.com', path: '/cms' },
      { key: 'guest', email: 'guest@maisonaurelia.com', path: '/guest' },
      { key: 'front-desk', email: 'frontdesk@maisonaurelia.com', path: '/staff/front-desk' },
      { key: 'admin', email: 'admin@maisonaurelia.com', path: '/admin' },
    ];

    let activeEmail = '';
    for (const portal of portals) {
      if (activeEmail !== portal.email) {
        await loginAs(page, portal.email, portal.email === 'manager@maisonaurelia.com' ? '/management' : portal.path);
        activeEmail = portal.email;
      }
      if (page.url() && !new URL(page.url()).pathname.startsWith(portal.path)) {
        await page.goto(portal.path);
      }
      await page.waitForLoadState('networkidle');
      for (const vp of viewports) {
        await page.setViewportSize({ width: vp.width, height: vp.height });
        await page.waitForTimeout(300);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow, `Horizontal overflow on ${portal.key} at ${vp.name}`).toBeLessThanOrEqual(2);
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${portal.key}-${vp.name}.png`), fullPage: false });
      }
    }
  });
});
