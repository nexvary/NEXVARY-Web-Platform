/* global process, console, document, URL */
const { chromium } = require("playwright");
const fs = require("node:fs");
const path = require("node:path");
(async () => {
  const slug = process.argv[2];
  if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug || ""))
    throw Error("Supply a portfolio slug");
  const local = process.argv[3] === "--local-test";
  const baseURL = local ? "https://localhost:8444" : "https://me.nexvary.com";
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM || undefined,
    headless: local,
  });
  try {
    const p = await browser.newPage({ baseURL, ignoreHTTPSErrors: local });
    await p.goto("/secure-access/login?lang=en");
    if (local) {
      if (new URL(p.url()).origin !== baseURL) throw Error("Unexpected origin");
      await p.fill("[name=email]", "owner@example.test");
      await p.fill("[name=password]", process.env.LOCAL_OWNER_PASSWORD);
      await p.locator("[name=password]").press("Enter");
    } else
      console.log(
        "Sign in and complete any security challenge in the browser.",
      );
    await p.waitForURL(baseURL + "/secure-control**", { timeout: 180000 });
    const dir = path.resolve("artifacts");
    fs.mkdirSync(dir, { recursive: true, mode: 0o700 });
    const dest = fs.mkdtempSync(path.join(dir, slug + "-"));
    for (const lang of ["en", "ar"]) {
      const response = await p.goto("/portfolio/" + slug + "?lang=" + lang);
      if (!response.ok() || new URL(p.url()).origin !== baseURL)
        throw Error("Cannot access portfolio");
      await p.locator(".folio").waitFor();
      if (!(await p.locator("[data-qr]").count()))
        throw Error("Select published entries first");
      await p.waitForFunction(() =>
        Array.from(document.querySelectorAll("[data-qr]")).every((q) =>
          q.querySelector("svg"),
        ),
      );
      await p.evaluate(() => document.fonts.ready);
      const pdf = await p.pdf({ format: "A4", tagged: true, outline: true });
      fs.writeFileSync(path.join(dest, lang + ".pdf"), pdf, {
        flag: "wx",
        mode: 0o600,
      });
    }
    console.log(dest);
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e.message);
  process.exitCode = 1;
});
