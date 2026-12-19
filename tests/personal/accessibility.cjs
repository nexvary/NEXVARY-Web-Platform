/* global process, console, document */
const { chromium } = require("playwright");
const { AxeBuilder } = require("@axe-core/playwright");
const assert = require("node:assert/strict");
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM || undefined,
  });
  try {
    for (const lang of ["en", "ar"])
      for (const width of [1536, 390]) {
        const ctx = await browser.newContext({
          ignoreHTTPSErrors: true,
          viewport: { width, height: 844 },
          hasTouch: width === 390,
          reducedMotion: "reduce",
        });
        const page = await ctx.newPage();
        await page.goto("https://localhost:8444/?lang=" + lang);
        await page.evaluate(() => document.fonts.ready);
        if (!process.env.LIGHT_MODE) {
          if (width === 390) {
            await page.tap("#menu");
            await page.locator("#nav.open").waitFor();
            await page.tap("#menu");
            await page.tap("#palette");
          } else {
            await page.focus("#palette");
            await page.keyboard.press("Space");
          }
          await page.locator("body.dark").waitFor();
        }
        const { violations } = await new AxeBuilder({ page })
          .withTags(["wcag2a", "wcag2aa", "wcag21aa"])
          .analyze();
        console.log(
          lang,
          width,
          JSON.stringify(
            violations.map((v) => [
              v.id,
              v.nodes.length,
              v.nodes[0].target,
              v.nodes[0].failureSummary,
            ]),
          ),
        );
        if (violations.length) process.exitCode = 1;
        await page.keyboard.press("Tab");
        assert.ok(
          await page.evaluate(() => document.activeElement !== document.body),
        );
        await page.evaluate(() => {
          document.body.style.zoom = "200%";
        });
        assert.equal(
          width,
          await page.evaluate(() => document.documentElement.scrollWidth),
        );
        await ctx.close();
      }
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
