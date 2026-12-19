/* global document */
document.querySelectorAll(".atlas").forEach((tree) => {
  const viewport = tree.querySelector(".atlas-scroll");
  const map = tree.querySelector(".atlas-map");
  const popup = tree.querySelector("dialog");
  let zoom = 1,
    drag;
  function center() {
    viewport.scrollLeft = (viewport.scrollWidth - viewport.clientWidth) / 2;
    viewport.scrollTop = 0;
  }
  center();
  tree.querySelectorAll("[data-op]").forEach((button) => {
    button.onclick = () => {
      const op = button.dataset.op;
      if (op === "full") {
        if (document.fullscreenElement) document.exitFullscreen();
        else if (tree.requestFullscreen) tree.requestFullscreen();
        else tree.classList.toggle("expanded");
        return;
      }
      zoom =
        op === "reset"
          ? 1
          : Math.max(0.45, Math.min(2, zoom + (op === "in" ? 0.15 : -0.15)));
      map.style.zoom = zoom;
      center();
    };
  });
  viewport.onpointerdown = (e) => {
    if (e.pointerType !== "mouse" || e.target.closest("a,summary")) return;
    drag = [e.clientX + viewport.scrollLeft, e.clientY + viewport.scrollTop];
    viewport.setPointerCapture(e.pointerId);
    e.preventDefault();
  };
  viewport.onpointermove = (e) => {
    if (drag) viewport.scrollTo(drag[0] - e.clientX, drag[1] - e.clientY);
  };
  viewport.onlostpointercapture = () => {
    drag = null;
  };
  tree.querySelectorAll(".atlas-leaf").forEach((link) => {
    link.onclick = (e) => {
      if (e.ctrlKey || e.metaKey) return;
      e.preventDefault();
      popup.querySelector("h2").textContent =
        link.querySelector(".leaf-title").textContent;
      popup.querySelector("p").textContent = link.dataset.text;
      popup.querySelector("a").href = link.href;
      const image = popup.querySelector("img");
      image.hidden = !link.dataset.image;
      if (!image.hidden) image.src = link.dataset.image;
      popup.showModal();
    };
  });
  popup.querySelector("button").onclick = () => popup.close();
});
