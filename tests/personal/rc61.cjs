/* global process, document, console */
const { chromium } = require("playwright");
const { AxeBuilder } = require("@axe-core/playwright");
const assert = require("node:assert/strict");
const url = process.env.PERSONAL_TEST_URL || "http://127.0.0.1:8123";
const folder = "docs/personal-site/screens/rc61/";
require("node:fs").mkdirSync(folder, { recursive: true });
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM,
  });
  const issues = [];
  try {
    for (const lang of ["ar", "en"]) {
      for (const width of [1518, 768, 390]) {
        const ctx = await browser.newContext({
          viewport: { width, height: width === 390 ? 844 : 1024 },
          hasTouch: width < 1000,
        });
        const p = await ctx.newPage();
        p.on("pageerror", (e) => issues.push(e.message));
        p.on("response", (r) => {
          if (r.status() >= 400) issues.push([r.status(), r.url()]);
        });
        async function visit(path) {
          const res = await p.goto(url + path + "?lang=" + lang);
          assert.equal(res.status(), 200);
          await p.evaluate(async () => {
            await document.fonts.ready;
            await Promise.all(
              [...document.images]
                .filter((i) => i.hasAttribute("src"))
                .map((i) => i.decode()),
            );
          });
          assert.equal(
            await p.evaluate(() => document.documentElement.scrollWidth),
            width,
          );
        }
        const shot = (tag) =>
          p.screenshot({
            path: folder + lang + "-" + width + "-" + tag + ".png",
            fullPage: true,
          });
        await visit("/");
        for (const mode of ["light", "dark"]) {
          if (mode === "dark") await p.click("#palette");
          await p.locator("body." + mode).waitFor();
          assert.equal(await p.locator(".social a").count(), 4);
          assert.equal(await p.locator(".projects-tiles img").count(), 3);
          await shot(mode);
          const { violations } = await new AxeBuilder({ page: p })
            .withTags(["wcag2a", "wcag2aa", "wcag21aa"])
            .analyze();
          for (const v of violations)
            issues.push([lang, width, mode, v.id, v.nodes[0].target]);
        }
        for (const slug of ["cx-cloud", "mobile-quality", "rankforge"]) {
          await visit("/projects/" + slug);
          const img = p.locator(".project-images a").first();
          if (width === 390) await img.tap();
          else await img.click();
          const viewer = p.locator("dialog[open] img");
          await viewer.evaluate((i) => i.decode());
          const original = await viewer.boundingBox();
          await p.click("[data-zoom]");
          assert.ok((await viewer.boundingBox()).width > original.width * 1.9);
          await p.click("[data-zoom]");
          if (slug === "mobile-quality" && width === 1518)
            await shot("gallery");
          await p.keyboard.press("Escape");
          assert.equal(await p.locator("dialog[open]").count(), 0);
          if (slug === "rankforge" && width === 390) await shot("project");
        }
        for (const id of ["24525493", "24524599", "24523856"]) {
          await visit("/publications/zenodo-" + id);
          for (const key of [
            "summary",
            "abstract",
            "methodology",
            "findings",
            "conclusions",
          ])
            assert.ok((await p.locator("#" + key).innerText()).trim());
          assert.equal(
            await p.locator("a.original").getAttribute("href"),
            "https://zenodo.org/doi/10.5281/zenodo." + id,
          );
          assert.equal(
            await p.locator('a[href^="https://doi.org/"]').count(),
            1,
          );
          if (id === "24525493" && width === 768) await shot("paper");
        }
        console.log(lang, width, "OK");
        await ctx.close();
      }
    }
    assert.deepEqual(issues, []);
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
