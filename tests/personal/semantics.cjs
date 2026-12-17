/* global process, console, document */
const { chromium } = require("playwright");
const assert = require("node:assert/strict");
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM,
  });
  try {
    for (const lang of ["en", "ar"]) {
      const p = await browser.newPage({
        ignoreHTTPSErrors: true,
        baseURL: "https://localhost:8444",
      });
      const session = await p.context().newCDPSession(p);
      await session.send("Accessibility.enable");
      for (const route of ["/", "/search", "/contact", "/projects/missing"]) {
        const response = await p.goto(route + "?lang=" + lang);
        assert.equal(response.status(), route.includes("missing") ? 404 : 200);
        assert.equal(await p.locator("html").getAttribute("lang"), lang);
        const nodes = (
          await session.send("Accessibility.getFullAXTree")
        ).nodes.filter((n) => !n.ignored);
        const roles = (r) => nodes.filter((n) => n.role?.value === r);
        assert.equal(roles("main").length, 1);
        assert.ok(roles("heading").some((n) => n.name?.value));
        for (const role of ["button", "link", "textbox", "combobox"])
          for (const n of roles(role))
            assert.ok(n.name?.value?.trim(), route + " " + role);
        if (route === "/") {
          await p.keyboard.press("Tab");
          await p.keyboard.press("Enter");
          assert.equal(
            await p.evaluate(() => document.activeElement.id),
            "content",
          );
        }
        console.log(lang, route, "PASS");
      }
      await p.close();
    }
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
