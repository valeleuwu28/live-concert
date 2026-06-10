document.addEventListener("DOMContentLoaded", function () {
  const panelView = document.getElementById("panel-view");
  if (!panelView) {
    return;
  }

  attachPanelLinks(document);

  function attachPanelLinks(container) {
    const links = container.querySelectorAll(".panel-link");
    links.forEach((link) => {
      if (link.dataset.panelBound === "1") {
        return;
      }
      link.dataset.panelBound = "1";
      link.addEventListener("click", function (event) {
        event.preventDefault();
        const url = this.dataset.panelUrl;
        if (!url) {
          return;
        }
        loadPanel(url, this);
      });
    });
  }

  function initPanelContent() {
    attachPanelLinks(panelView);

    const forms = panelView.querySelectorAll("form");
    forms.forEach((form) => {
      if (form.dataset.panelFormBound === "1") {
        return;
      }
      form.dataset.panelFormBound = "1";
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        submitPanelForm(form);
      });
    });

    const fileInputs = panelView.querySelectorAll('input[type="file"]');
    fileInputs.forEach((input) => {
      if (input.dataset.fileInputBound === "1") {
        return;
      }
      input.dataset.fileInputBound = "1";
      input.addEventListener("change", function () {
        const textContainer =
          this.closest(".file-dropzone")?.querySelector(".dropzone-text p");
        if (textContainer && this.files && this.files.length > 0) {
          textContainer.textContent = "✓ Archivo listo: " + this.files[0].name;
          textContainer.style.color = "#b8baff";
        }
      });
    });

    const toggleButtons = panelView.querySelectorAll(".btn-toggle-key");
    toggleButtons.forEach((button) => {
      if (button.dataset.toggleBound === "1") {
        return;
      }
      button.dataset.toggleBound = "1";
      button.addEventListener("click", function () {
        const wrapper = this.closest(".copy-wrapper");
        const input = wrapper?.querySelector("input");
        if (input) {
          input.type = input.type === "password" ? "text" : "password";
        }
      });
    });
  }

  function loadPanel(url, activeLink) {
    panelView.classList.remove("hidden");
    panelView.innerHTML =
      '<div class="panel-loading">Cargando contenido...</div>';

    const allLinks = document.querySelectorAll(".panel-link");
    allLinks.forEach((link) => {
      link.parentElement?.classList.remove("active");
    });
    if (activeLink) {
      activeLink.parentElement?.classList.add("active");
    }

    fetch(url)
      .then((response) => {
        if (!response.ok) {
          throw new Error("Error al cargar los datos");
        }
        return response.text();
      })
      .then((html) => {
        panelView.innerHTML = html;
        initPanelContent();
      })
      .catch(() => {
        panelView.innerHTML =
          '<div class="panel-error">No se pudo cargar la información. Intenta de nuevo.</div>';
      });
  }

  function submitPanelForm(form) {
    const action = form.action || window.location.href;
    const method = (form.method || "POST").toUpperCase();
    const formData = new FormData(form);

    fetch(action, {
      method,
      body: formData,
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error("Error en la solicitud");
        }
        return response.text();
      })
      .then((html) => {
        panelView.innerHTML = html;
        initPanelContent();
      })
      .catch(() => {
        panelView.innerHTML =
          '<div class="panel-error">No se pudo enviar el formulario. Intenta de nuevo.</div>';
      });
  }
});
