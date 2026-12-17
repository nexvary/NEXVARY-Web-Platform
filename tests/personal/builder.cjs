/* global process, console */
const { chromium } = require("playwright");
(async () => {
  const browser = await chromium.launch({
    executablePath: "/usr/bin/chromium",
  });
  try {
    const p = await browser.newPage({
      ignoreHTTPSErrors: true,
      baseURL: "https://localhost:8444",
    });
    p.setDefaultTimeout(30000);
    p.on("response", (r) => {
      if (r.status() >= 400 || r.url().includes("passkey"))
        console.log(r.status(), r.url().split("?")[0]);
    });
    p.on("pageerror", (e) => console.log(e.message));
    await p.goto("/secure-access/login?lang=en");
    await p.waitForTimeout(600);
    const secret = process.env.LOCAL_OWNER_PASSWORD;
    await p.fill("input[name=email]", "owner@example.test");
    await p.fill("input[name=password]", secret);
    await p.locator("input[name=password]").press("Enter");
    await p.waitForURL("**/secure-control");
    const input = p.locator('input[name="en[title]"]');
    await input.fill("Preview Only");
    for (const [size, width, theme] of [
      ["desktop", 1536, "dark"],
      ["tablet", 768, "light"],
      ["mobile", 390, "dark"],
    ]) {
      await input.fill("Preview Only");
      await p.selectOption('[name="size"]', size);
      await p.selectOption('[name="theme"]', theme);
      const preview = p.waitForEvent("popup");
      await p.click("button[name=preview][value=en]");
      const popup = await preview;
      popup.setDefaultTimeout(20000);
      await popup.locator('h1:text("Preview Only")').waitFor();
      await popup.locator("body." + theme).waitFor();
      require("node:assert/strict").equal(popup.viewportSize().width, width);
      console.log("Preview", popup.viewportSize(), theme);
      await input.fill("Second Draft");
      await popup.locator('h1:text("Second Draft")').waitFor();
      await popup.close();
    }
    await p.goto("/?lang=en");
    await p.locator('h1:text("Ahmed Mahmoud")').waitFor();
    console.log("PASS live preview and isolation");
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.log(e.message);
  process.exitCode = 1;
});
