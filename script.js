// Posts to YOUR server (submit.php), never directly to the CRM.
// The API key lives only in submit.php, so visitors can't see it.
const form = document.getElementById("leadForm");
const btn = document.getElementById("submitBtn");
const statusEl = document.getElementById("status");

const setErr = (field, msg) => {
  const el = form.querySelector(`.err[data-for="${field}"]`);
  const input = form.elements[field];
  if (el) el.textContent = msg || "";
  if (input) input.setAttribute("aria-invalid", msg ? "true" : "false");
};

function validate(d) {
  let ok = true;
  const rules = {
    name: v => v.length < 2 && "Enter your full name.",
    email: v => !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) && "Enter a valid email address.",
    phone: v => v && !/^[+\d][\d\s\-()]{6,}$/.test(v) && "Enter a valid phone number.",
    message: v => v.length < 5 && "Tell us a little about what you need."
  };
  for (const [k, rule] of Object.entries(rules)) {
    const msg = rule(d[k] || "");
    setErr(k, msg || "");
    if (msg) ok = false;
  }
  return ok;
}

form.addEventListener("submit", async (e) => {
  e.preventDefault();
  statusEl.className = ""; statusEl.textContent = "";

  const d = Object.fromEntries(
    [...new FormData(form)].map(([k, v]) => [k, String(v).trim()])
  );
  if (!validate(d)) return;

  btn.disabled = true; btn.textContent = "Sending…";
  try {
    const res = await fetch("submit.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(d)
    });
    const out = await res.json().catch(() => ({}));
    if (!res.ok || out.ok === false) throw new Error(out.error || "Request failed");
    form.reset();
    statusEl.className = "ok";
    statusEl.textContent = "Thanks! We've received your request and will reply soon.";
  } catch (err) {
    statusEl.className = "fail";
    statusEl.textContent = "We couldn't send your request. Please try again or email us directly.";
  } finally {
    btn.disabled = false; btn.textContent = "Send my request";
  }
});
