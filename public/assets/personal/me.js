/* global Event, document, navigator, window, location, addEventListener */
const menu = document.querySelector("#menu");
const mainNav = document.querySelector("#nav");
const navGroups = Array.from(mainNav.querySelectorAll(".nav-group"));
function closeNavGroups(except) {
  navGroups.forEach((group) => {
    if (group !== except) group.open = false;
  });
}
menu.onclick = () => {
  const open = mainNav.classList.toggle("open");
  menu.setAttribute("aria-expanded", String(open));
  if (!open) closeNavGroups();
};
navGroups.forEach((group) => {
  group.addEventListener("toggle", () => {
    if (group.open) closeNavGroups(group);
  });
});
document.addEventListener("click", (event) => {
  if (!mainNav.contains(event.target)) {
    closeNavGroups();
    if (!menu.contains(event.target)) {
      mainNav.classList.remove("open");
      menu.setAttribute("aria-expanded", "false");
    }
  }
});
document.addEventListener("keydown", (event) => {
  if (event.key !== "Escape") return;
  const open = navGroups.find((group) => group.open);
  if (open) {
    open.open = false;
    open.querySelector("summary").focus();
  } else if (menu.getAttribute("aria-expanded") === "true") {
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
        window.prompt(
          document.documentElement.lang === "ar" ? "نسخ" : "Copy",
          button.dataset.copy,
        );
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
      .querySelectorAll("#records .record")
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
let activePreview;
let previewTimer;
const editor = document.querySelector("#edit");
editor?.addEventListener("submit", (event) => {
  if (!event.submitter || event.submitter.name !== "preview") {
    window.clearTimeout(previewTimer);
    activePreview = null;
    if (
      editor.elements.status.value === "deleted" &&
      !window.confirm(
        document.documentElement.lang === "ar"
          ? "حذف السجل؟"
          : "Delete this entry?",
      )
    )
      event.preventDefault();
    return;
  }

  const width = { desktop: 1536, tablet: 768, mobile: 390 }[
    event.target.elements.size.value
  ];
  const popup = window.open(
    "",
    "portfolioPreview",
    "popup,width=" + width + ",height=844",
  );
  if (popup) {
    event.submitter.formTarget = "portfolioPreview";
    activePreview = { popup, button: event.submitter };
  }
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
document.querySelectorAll(".order-fields").forEach((box) => {
  const output = box.querySelector("[type=hidden]");
  function sync() {
    const checked = box.querySelectorAll(":checked");
    if (!checked.length)
      box.querySelector("input[type=checkbox]").checked = true;
    output.value = Array.from(
      box.querySelectorAll(":checked"),
      (x) => x.value,
    ).join(",");
    output.dispatchEvent(new Event("input", { bubbles: true }));
  }
  let drag;
  box.querySelectorAll("span").forEach((row) => {
    row.querySelector("input").onchange = sync;
    const [up, down] = row.querySelectorAll("button");
    up.onclick = () => {
      if (row.previousElementSibling !== output) {
        box.insertBefore(row, row.previousElementSibling);
        sync();
      }
    };
    down.onclick = () => {
      if (row.nextElementSibling) {
        row.nextElementSibling.after(row);
        sync();
      }
    };
    row.ondragstart = () => (drag = row);
    row.ondragover = (e) => e.preventDefault();
    row.ondrop = (e) => {
      e.preventDefault();
      if (drag && drag !== row) {
        box.insertBefore(drag, row);
        sync();
      }
    };
    row.ondragend = () => (drag = null);
  });
});

editor?.addEventListener("input", () => {
  window.clearTimeout(previewTimer);
  previewTimer = window.setTimeout(() => {
    if (!activePreview || activePreview.popup.closed) return;
    const { popup, button } = activePreview;
    try {
      if (popup.document.body.dataset.preview !== "yes") return;
      const clone = editor.cloneNode(true);
      clone.id = "preview-copy";
      clone.hidden = true;
      clone.target = "portfolioPreview";
      clone.action = button.formAction;
      const flag = document.createElement("input");
      flag.name = "preview";
      flag.value = button.value;
      clone.append(flag);
      document.body.append(clone);
      const values = new window.FormData(editor);
      for (const field of clone.elements) {
        if (field.tagName === "SELECT") field.value = values.get(field.name);
      }
      clone.submit();
      clone.remove();
    } catch {
      activePreview = null;
    }
  }, 1100);
});
document.querySelectorAll(".linked-picker").forEach((box) => {
  box.onchange = () => {
    box.previousElementSibling.value = Array.from(
      box.querySelectorAll(":checked"),
      (el) => el.value,
    ).join(",");
  };
});

const palette = document.querySelector("#palette");
function setPalette(light) {
  document.body.classList.toggle("light", light);
  document.body.classList.toggle("dark", !light);
  palette.setAttribute("aria-pressed", String(light));
  palette.textContent = light ? "☾" : "☼";
}
if (palette) {
  let light = document.body.classList.contains("light");
  try {
    if (document.body.dataset.preview !== "yes")
      light = (window.localStorage.getItem("me-theme") ?? "light") === "light";
  } catch {
    /* Storage may be disabled in private browsing. */
  }
  setPalette(light);
  palette.onclick = () => {
    setPalette(!document.body.classList.contains("light"));
    try {
      if (document.body.dataset.preview !== "yes")
        window.localStorage.setItem(
          "me-theme",
          document.body.classList.contains("light") ? "light" : "dark",
        );
    } catch {
      /* Storage may be disabled in private browsing. */
    }
  };
}
records?.querySelectorAll("[data-shift]").forEach((button) => {
  button.onclick = () => {
    const row = button.closest(".record");
    const up = button.dataset.shift === "-1";
    const other = up ? row.previousElementSibling : row.nextElementSibling;
    if (other) records.insertBefore(up ? row : other, up ? other : row);
    button.focus();
  };
});
const upload = document.querySelector('input[name="assets[]"]');
if (upload) {
  const zone = upload.closest("form");
  zone.ondragover = (e) => {
    e.preventDefault();
    zone.classList.add("dropping");
  };
  zone.ondragleave = () => zone.classList.remove("dropping");
  zone.ondrop = (e) => {
    e.preventDefault();
    zone.classList.remove("dropping");
    if (e.dataTransfer.files.length) upload.files = e.dataTransfer.files;
  };
}

document.querySelectorAll(".project-images").forEach((gallery) => {
  const dialog = gallery.querySelector("dialog");
  if (!dialog?.showModal) return;
  const links = [...gallery.querySelectorAll("a")];
  const image = dialog.querySelector("img");
  const zoom = dialog.querySelector("[data-zoom]");
  const counter = dialog.querySelector("output");
  let index = 0;
  function scale(on) {
    zoom.setAttribute("aria-pressed", String(on));
    image.classList.toggle("enlarged", on);
    image.parentElement.scrollTo(0, 0);
  }
  function show(next) {
    index = (next + links.length) % links.length;
    image.src = links[index].href;
    image.alt = links[index].querySelector("img").alt;
    if (counter) counter.textContent = index + 1 + " / " + links.length;
    scale(false);
  }
  links.forEach((link, i) =>
    link.addEventListener("click", (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey) return;
      event.preventDefault();
      dialog.showModal();
      show(i);
    }),
  );
  dialog.querySelector("[data-close]").onclick = () => dialog.close();
  dialog.querySelectorAll("[data-step]").forEach((button) => {
    button.onclick = () => show(index + Number(button.dataset.step));
  });
  zoom.onclick = () => scale(!image.classList.contains("enlarged"));
  image.onclick = () => zoom.click();
  dialog.addEventListener("keydown", (event) => {
    if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") return;
    if (image.classList.contains("enlarged")) return;
    event.preventDefault();
    const forward =
      document.documentElement.dir === "rtl" ? "ArrowLeft" : "ArrowRight";
    show(index + (event.key === forward ? 1 : -1));
  });
});

// Keep submitted text plain, including when pasting from external editors.
document.querySelectorAll("#edit [data-prose]").forEach((field) => {
  const surface = document.createElement("div");
  surface.contentEditable = "plaintext-only";
  if (surface.contentEditable !== "plaintext-only") return;
  surface.className = "prose-editor";
  surface.setAttribute("role", "textbox");
  surface.setAttribute("aria-multiline", "true");
  surface.setAttribute(
    "aria-label",
    field.parentElement.firstChild.textContent.trim(),
  );
  surface.textContent = field.value;
  field.after(surface);
  field.hidden = true;
  surface.addEventListener("input", () => {
    field.value = surface.innerText;
    field.dispatchEvent(new Event("input", { bubbles: true }));
  });
  field.form.addEventListener("reset", () => {
    surface.textContent = field.defaultValue;
  });
});
