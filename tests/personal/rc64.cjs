/* global process, document, console, window */
const { chromium } = require("playwright");
const assert = require("node:assert/strict");
const fs = require("node:fs");
const output = process.env.RC64_SCREEN_DIR || "artifacts/rc64-ui";
fs.mkdirSync(output, { recursive: true });
(async () => {
  const browser = await chromium.launch();
  try {
    for (const lang of ["ar", "en"]) {
      for (const width of [1518, 1366, 1280, 768, 390, 360]) {
        const ctx = await browser.newContext({ viewport: { width, height: 900 } });
        const p = await ctx.newPage();
        const response = await p.goto("http://127.0.0.1:8123/memberships?lang=" + lang);
        assert.equal(response.status(), 200);
        await p.evaluate(() => document.fonts.ready);
        assert.equal(await p.locator("html").getAttribute("dir"), lang === "ar" ? "rtl" : "ltr");
        assert.equal(await p.locator(".membership-shelves .credential").count(), 6);
        assert.ok(await p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
        const switcher = p.locator(".language-switch");
        assert.equal(await switcher.evaluate(el => window.getComputedStyle(el).color), "rgb(255, 250, 240)");
        await p.locator("#palette").click();
        assert.equal(await switcher.evaluate(el => window.getComputedStyle(el).color), "rgb(255, 250, 240)");
        await p.locator("#palette").click();
        if (width > 1160) {
          const bounds = await p.locator("#nav > *").evaluateAll(nodes => nodes.map(el => el.getBoundingClientRect().top));
          assert.ok(Math.max(...bounds) - Math.min(...bounds) < 8, "Navigation wrapped");
          assert.ok(await p.locator("#nav").isVisible());
        } else {
          assert.ok(!(await p.locator("#nav").isVisible()));
          await p.locator("#menu").click();
        }
        const about = p.locator("#nav details").filter({has: p.locator('a[href="/memberships"]')});
        await about.locator("summary").click();
        assert.ok(await about.locator('a[href="/memberships"]').isVisible());
        await p.keyboard.press("Escape");
        assert.equal(await about.getAttribute("open"), null);
        if (width <= 1160) await p.keyboard.press("Escape");
        await p.screenshot({path: output + "/" + lang + "-" + width + ".png", fullPage: true});
        console.log(lang, width, "OK");
        await ctx.close();
      }
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
