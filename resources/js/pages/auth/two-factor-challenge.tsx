import { Head, useForm, usePage } from "@inertiajs/react";
import type { FormEvent } from "react";
import { useState } from "react";

export default function TwoFactorChallenge() {
  const ar = usePage().props.locale === "ar";
  const [recovery, setRecovery] = useState(false);
  const form = useForm({ code: "", recovery_code: "" });

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.post(location.pathname);
  };

  return (
    <main className="nx-auth-page">
      <Head
        title={
          ar ? "التحقق بخطوتين — NEXVARY" : "Two-Factor Challenge — NEXVARY"
        }
      >
        <meta name="robots" content="noindex,nofollow,noarchive" />
      </Head>
      <section className="nx-auth-card">
        <p className="nx-kicker">
          {ar ? "المصادقة متعددة العوامل" : "MULTI-FACTOR AUTHENTICATION"}
        </p>
        <h1>{ar ? "تحقّق من هويتك" : "Verify your identity"}</h1>
        <p className="nx-auth-note">
          {ar
            ? "استخدم رمز تطبيق المصادقة أو رمز استرداد لمرة واحدة."
            : "Use your authenticator code or a single-use recovery code."}
        </p>
        <form onSubmit={submit}>
          {recovery ? (
            <label>
              {ar ? "رمز الاسترداد" : "Recovery code"}
              <input
                autoComplete="one-time-code"
                value={form.data.recovery_code}
                onChange={(event) =>
                  form.setData("recovery_code", event.target.value)
                }
                required
              />
            </label>
          ) : (
            <label>
              {ar ? "رمز المصادقة" : "Authentication code"}
              <input
                autoComplete="one-time-code"
                inputMode="numeric"
                value={form.data.code}
                onChange={(event) => form.setData("code", event.target.value)}
                required
              />
            </label>
          )}
          {Object.values(form.errors).map((error) => (
            <p role="alert" className="nx-auth-error" key={error}>
              {ar
                ? recovery
                  ? "تحقق من رمز الاسترداد أو استخدم رمزًا آخر."
                  : "تحقق من الرمز ووقت جهازك ثم أعد المحاولة."
                : error}
            </p>
          ))}
          <button
            className="nx-btn nx-btn-primary nx-auth-submit"
            disabled={form.processing}
            type="submit"
          >
            {ar ? "تحقّق" : "Verify"}
          </button>
          <button
            className="nx-auth-switch"
            type="button"
            onClick={() => {
              setRecovery((value) => !value);
              form.clearErrors();
            }}
          >
            {ar
              ? recovery
                ? "استخدام تطبيق المصادقة"
                : "استخدام رمز استرداد"
              : recovery
                ? "Use authenticator code"
                : "Use recovery code"}
          </button>
        </form>
      </section>
    </main>
  );
}
