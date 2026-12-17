/* global document, navigator, window, location, addEventListener */
const menu = document.querySelector("#menu");
menu.onclick = () =>
  menu.setAttribute(
    "aria-expanded",
    document.querySelector("nav").classList.toggle("open"),
  );
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && menu.getAttribute("aria-expanded") === "true") {
    menu.click();
    menu.focus();
  }
});
document.querySelectorAll("[data-copy]").forEach(
  (button) =>
    (button.onclick = async () => {
      try {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = "✓";
      } catch {
        window.prompt("Copy", button.dataset.copy);
      }
    }),
);
document
  .querySelector("#print")
  ?.addEventListener("click", () => window.print());
if (document.querySelector("[data-qr]")) {
  import("/assets/personal/qr.mjs").then(({ default: generate }) => {
    document.querySelectorAll("[data-qr]").forEach((el) => {
      const code = generate(0, "M");
      code.addData(el.dataset.qr);
      code.make();
      el.innerHTML = code.createSvgTag(3, 12);
    });
  });
}
document
  .querySelector("#filter")
  ?.addEventListener("input", (e) =>
    document
      .querySelectorAll(".record")
      .forEach(
        (r) =>
          (r.hidden = !r.textContent
            .toLowerCase()
            .includes(e.target.value.toLowerCase())),
      ),
  );
function reveal() {
  document.querySelectorAll("details[id]").forEach((d) => {
    if ("#" + d.id === location.hash) d.open = true;
  });
}
addEventListener("hashchange", reveal);
reveal();
const records = document.querySelector("#records");
let dragging;
records?.addEventListener("dragstart", (event) => {
  dragging = event.target.closest(".record");
});
records?.addEventListener("dragover", (event) => {
  const row = event.target.closest(".record");
  if (!dragging || !row || row === dragging) return;
  event.preventDefault();
  const box = row.getBoundingClientRect();
  records.insertBefore(
    dragging,
    event.clientY < box.top + box.height / 2 ? row : row.nextSibling,
  );
});
document.querySelector("#batch")?.addEventListener("submit", (e) => {
  if (e.submitter.value === "reorder")
    records.querySelectorAll("input").forEach((box) => (box.checked = true));
});
document
  .querySelector("#file-filter")
  ?.addEventListener("input", (e) =>
    document
      .querySelectorAll(".media-row")
      .forEach(
        (r) =>
          (r.hidden = !r.textContent
            .toLowerCase()
            .includes(e.target.value.toLowerCase())),
      ),
  );
document.querySelector("#edit")?.addEventListener("submit", (event) => {
  if (event.submitter.name !== "preview") return;
  const width = { desktop: 1536, tablet: 768, mobile: 390 }[
    event.target.elements.size.value
  ];
  const popup = window.open(
    "",
    "portfolioPreview",
    "popup,width=" + width + ",height=844",
  );
  if (popup) event.submitter.formTarget = "portfolioPreview";
});
document.querySelectorAll("[data-confirm]").forEach((button) =>
  button.addEventListener("click", (event) => {
    if (!window.confirm(button.dataset.confirm)) event.preventDefault();
  }),
);
document.querySelectorAll(".gallery-picker").forEach((picker) => {
  const update = () =>
    (picker.previousElementSibling.value = Array.from(
      picker.querySelectorAll("[aria-pressed=true]"),
      (p) => p.dataset.photo,
    ).join(","));
  let selected;
  picker.querySelectorAll("button").forEach((button) => {
    button.onclick = () => {
      button.setAttribute(
        "aria-pressed",
        button.getAttribute("aria-pressed") !== "true",
      );
      update();
    };
    button.ondragstart = () => (selected = button);
    button.ondragover = (e) => e.preventDefault();
    button.ondrop = (e) => {
      e.preventDefault();
      if (selected) {
        picker.insertBefore(selected, button);
        update();
      }
    };
    button.ondragend = () => (selected = null);
  });
});
