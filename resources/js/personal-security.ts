import { Passkeys } from "@laravel/passkeys";

const form = document.querySelector<HTMLFormElement>("#register-key");
form?.addEventListener("submit", async (event) => {
  event.preventDefault();
  const submit = form.querySelector("button")!;
  submit.disabled = true;
  const submitUrl = form.dataset.endpoint!;
  try {
    await Passkeys.register({
      name: String(new FormData(form).get("name")),
      routes: { options: submitUrl + "/options", submit: submitUrl },
    });
    location.reload();
  } catch {
    form.querySelector("output")!.textContent =
      document.documentElement.lang === "ar"
        ? "لم يتم تسجيل المفتاح."
        : "Passkey registration did not complete.";
    submit.disabled = false;
  }
});
