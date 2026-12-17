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
    p.setDefaultTimeout(25000);
    const session = await p.context().newCDPSession(p);
    await session.send("WebAuthn.enable");
    await session.send("WebAuthn.addVirtualAuthenticator", {
      options: {
        protocol: "ctap2",
        transport: "internal",
        hasResidentKey: true,
        hasUserVerification: true,
        isUserVerified: true,
        automaticPresenceSimulation: true,
      },
    });
    p.on("response", (r) => {
      if (r.status() >= 400 || r.url().includes("passkey"))
        console.log(r.status(), r.url().split("?")[0]);
    });
    p.on("pageerror", (e) => console.log(e.message));
    await p.goto("/secure-access/login?lang=en");
    await p.waitForTimeout(600);
    const label = "QA-" + Date.now();
    const secret = process.env.LOCAL_OWNER_PASSWORD;
    await p.fill("input[name=email]", "owner@example.test");
    await p.fill("input[name=password]", secret);
    await p.locator("input[name=password]").press("Enter");
    await p.waitForURL("**/secure-control");
    await p.locator("#access summary").click();
    await p.locator("#access input[name=current_password]").fill(secret);
    await p.locator("[value=unlock]").click();
    await p.locator("#register-key input[name=name]").fill(label);
    const registered = p.waitForResponse(
      (r) =>
        r.request().method() === "POST" && r.url().endsWith("/user/passkeys"),
    );
    await p.locator("#register-key button").click();
    require("node:assert/strict").ok((await registered).ok());
    await p.waitForSelector("text=" + label, { state: "attached" });
    await p.locator('button:text("Sign out")').click();
    await p.goto("/secure-access/login?lang=en");
    await p.waitForTimeout(550);
    await p.locator('button:text("Sign in with passkey")').click();
    await p.waitForURL("**/secure-control");
    await p.locator(".studio").waitFor();
    console.log("PASS WebAuthn");
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.log(e.message);
  process.exitCode = 1;
});
