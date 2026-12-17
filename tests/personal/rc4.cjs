/* global process,console,document,Image,XMLSerializer,URL */
const { chromium } = require("playwright");
const assert = require("node:assert/strict");
const url = "https://localhost:8445";
const fs = require("node:fs");
async function scan(p) {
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
  return qr.expected;
}
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM || undefined,
  });
  try {
    const ctx = await browser.newContext({
      baseURL: url,
      ignoreHTTPSErrors: true,
      viewport: { width: 1536, height: 844 },
    });
    const p = await ctx.newPage();
    p.setDefaultTimeout(12000);
    const errors = [];
    p.on("pageerror", (e) => errors.push(e.message));
    await p.goto("/?lang=en");
    const cards = await p
      .locator(".projects .card")
      .evaluateAll((nodes) => nodes.map((n) => n.getBoundingClientRect().top));
    assert.equal(cards.length, 4);
    assert.equal(new Set(cards).size, 1);
    await p.keyboard.press("Tab");
    await p.keyboard.press("Enter");
    await p.locator("#content:focus").waitFor();
    await p.click("#palette");
    await p.reload();
    await p.locator("body.light").waitFor();
    await p.click("#palette");
    await p.goto("/verify/AM-TEST?lang=ar");
    const record = await scan(p);
    assert.equal(new URL(record).pathname, "/verify/AM-TEST");
    await p.goto(record);
    await p.getByText("إقرار ذاتي", { exact: true }).waitFor();
    console.log("grid, theme, keyboard, verification QR passed");
    await p.goto("/secure-access/login?lang=en");
    await p.waitForTimeout(600);
    await p.fill("[name=email]", "owner@example.test");
    await p.fill("[name=password]", process.env.LOCAL_OWNER_PASSWORD);
    await p.locator("[name=password]").press("Enter");
    await p.waitForURL("**/secure-control");
    await p.goto("/secure-control?kind=projects&lang=en");
    await p.fill("#filter", "QA 2");
    assert.equal(await p.locator("#records .record:visible").count(), 1);
    await p.locator("#records .record:visible a").last().click();
    await p.locator("[name=slug]").waitFor();
    assert.equal(await p.inputValue("[name=slug]"), "");
    assert.equal(await p.inputValue("[name=status]"), "draft");
    await p.goto("/secure-control?kind=projects&lang=en");
    const rows = p.locator("#records .record");
    const original = await rows.first().innerText();
    await rows.nth(2).dragTo(rows.first(), { targetPosition: { x: 10, y: 5 } });
    assert.notEqual(await rows.first().innerText(), original);
    await rows.first().locator('[data-shift="1"]').click();
    assert.equal(await rows.first().innerText(), original);
    await p.goto("/secure-control?kind=projects&lang=en#files");
    await p.setInputFiles("input[type=file]", [
      process.env.TEST_VIDEO,
      "public/assets/personal/ai.webp",
      "public/assets/personal/green.webp",
    ]);
    await p
      .locator("#files form")
      .first()
      .locator("[name=folder]")
      .fill("Fixture");
    await p.check("input[name=public]");
    await p.click("#files form:first-of-type button");
    await p.waitForLoadState("domcontentloaded");
    await p.goto("/secure-control?kind=projects&lang=en#files");
    await p.fill("#file-filter", "rc4.mp4");
    assert.equal(await p.locator(".media-row:visible").count(), 1);
    const video = p.locator("video").first();
    await video.evaluate((e) => {
      e.muted = true;
      return e.play();
    });
    assert.ok(await video.evaluate((e) => e.videoWidth > 0));
    const gallery = p
      .locator(".gallery-picker")
      .first()
      .locator("[data-photo]");
    await gallery.first().click();
    await gallery.nth(1).click();
    const last = await gallery.nth(1).getAttribute("data-photo");
    await gallery.nth(1).dragTo(gallery.first());
    assert.equal(
      (await p.locator("[data-order]").first().inputValue()).split(",")[0],
      last,
    );
    console.log("filters, duplicate, reorder, video and gallery passed");
    const out = fs.mkdtempSync("artifacts/rc4-");
    for (const program of [
      "Residence",
      "Talent",
      "Research",
      "Employment",
      "Entrepreneurship",
    ]) {
      for (const lang of ["en", "ar"]) {
        await p.goto(
          "/portfolio/test-" + program.toLowerCase() + "?lang=" + lang,
        );
        await p.locator('[data-program="' + program + '"]').waitFor();
        await p.locator("[data-qr] svg").last().waitFor();
        assert.equal(await p.locator("[data-qr] svg").count(), 2);
        await p.evaluate(() => document.fonts.ready);
        const pdf = await p.pdf({
          format: "A4",
          tagged: true,
          outline: true,
          path: out + "/" + program + "-" + lang + ".pdf",
        });
        assert.ok(pdf.length > 10000);
      }
    }
    console.log("10 PDFs", out);
    assert.deepEqual(errors, []);
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
