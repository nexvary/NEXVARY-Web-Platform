/* global process, console, document, Image, XMLSerializer */
const { chromium } = require("playwright");
const assert = require("node:assert/strict");
const url = "https://localhost:8444";
const target = "docs/personal-site/screens/";
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM || undefined,
  });
  try {
    const p = await browser.newPage({ ignoreHTTPSErrors: true });
    const errors = [];
    p.on("pageerror", (e) => errors.push(e.message));
    p.on("response", (r) => {
      if (r.status() === 409 && r.headers()["x-inertia-location"]) return;
      if (r.status() >= 400) errors.push(r.status() + " " + r.url());
    });
    for (const lang of process.env.ONLY_ADMIN ? [] : ["en", "ar"]) {
      for (const [width, height] of [
        [1920, 1080],
        [1536, 864],
        [1440, 900],
        [1366, 768],
        [1280, 720],
        [1024, 768],
        [768, 1024],
        [430, 932],
        [390, 844],
        [360, 800],
      ]) {
        await p.setViewportSize({ width, height });
        await p.goto(url + "/?lang=" + lang);
        await p.evaluate(() => document.fonts.ready);
        assert.equal(
          await p.locator("html").getAttribute("dir"),
          lang === "ar" ? "rtl" : "ltr",
        );
        assert.equal(await p.locator(".areas .card").count(), 5);
        assert.equal(
          await p.evaluate(() => document.documentElement.scrollWidth),
          width,
        );
        if (width === 1536 && lang === "en") {
          const bounds = {};
          for (const [selector, top, height] of [
            ["header", 0, 46],
            [".hero", 46, 201],
            [".bio", 247, 77],
            [".areas", 369, 131],
            [".projects", 538, 77],
            [".profiles", 620, 67],
            ["footer", 687, 121],
          ]) {
            const box = await p.locator(selector).first().boundingBox();
            bounds[selector] = {
              reference: [top, height],
              rendered: [Math.round(box.y), Math.round(box.height)],
            };
            assert.ok(
              Math.abs(box.y - top) < 20 && Math.abs(box.height - height) < 24,
              selector + JSON.stringify(box),
            );
          }
          require("node:fs").writeFileSync(
            target + "geometry.json",
            JSON.stringify(bounds, null, 2) + "\n",
          );
        }
        if (width === 1536 || width === 390)
          await p.screenshot({
            path: target + lang + "-" + width + ".png",
            fullPage: true,
          });
        console.log(lang, width, "OK");
      }
      await p.locator("#menu").click();
      await p.locator("nav a").first().waitFor();
      for (const path of [
        "/research",
        "/research/nuclear",
        "/publications",
        "/projects",
        "/achievements",
        "/search?q=AI",
        "/about",
        "/contact",
      ]) {
        await p.goto(url + path);
        assert.equal(
          await p.evaluate(() => document.documentElement.scrollWidth),
          360,
          path,
        );
      }
    }
    if (process.env.LOCAL_OWNER_PASSWORD) {
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(url + "/secure-access/login?lang=en");
      await p.fill("[name=email]", "owner@example.test");
      await p.fill("[name=password]", process.env.LOCAL_OWNER_PASSWORD);
      await p.waitForTimeout(500);
      await p.locator("[name=password]").press("Enter");
      await p.waitForURL("**/secure-control", { timeout: 8000 });
      for (const lang of ["en", "ar"]) {
        await p.goto(url + "/secure-control?kind=projects&lang=" + lang);
        await p.locator(".studio").waitFor({ timeout: 4000 });
        await p.screenshot({ path: target + "admin-" + lang + ".png" });
        if (process.env.CHECK_FOLIO) {
          await p.goto(url + "/portfolio/bahrain?lang=" + lang);
          await p.locator("[data-qr] svg").first().waitFor({ timeout: 5000 });
          const qr = await p
            .locator("[data-qr] svg")
            .first()
            .evaluate(async (svg) => {
              const img = new Image();
              img.src =
                "data:image/svg+xml;charset=utf-8," +
                encodeURIComponent(new XMLSerializer().serializeToString(svg));
              await img.decode();
              const canvas = document.createElement("canvas");
              canvas.width = canvas.height = 300;
              const ctx = canvas.getContext("2d");
              ctx.fillStyle = "white";
              ctx.fillRect(0, 0, 300, 300);
              ctx.drawImage(img, 0, 0, 300, 300);
              return {
                rgba: Array.from(ctx.getImageData(0, 0, 300, 300).data),
                expected: svg.closest("[data-qr]").dataset.qr,
              };
            });
          assert.ok(qr.expected.startsWith("https://"));
          assert.equal(
            require("jsqr")(Uint8ClampedArray.from(qr.rgba), 300, 300)?.data,
            qr.expected,
          );
          const pdf = await p.pdf({
            format: "A4",
            path: "artifacts/folio-" + lang + ".pdf",
          });
          assert.ok(pdf.length > 10000);
        }
      }
    }
    assert.deepEqual(errors, []);
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
