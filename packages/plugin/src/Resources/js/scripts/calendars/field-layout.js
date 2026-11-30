/** global: Craft, Garnish, $ */
(() => {
  const prototype = Craft.FieldLayoutDesigner?.prototype;
  if (!prototype?.addTab) return;

  const addNativeTab = prototype.addTab;
  const t = (message) => Craft.t("app", message);

  prototype.addTab = function (...args) {
    if (!this.$container.closest("[data-calendar-field-layout]").length) {
      return addNativeTab.apply(this, args);
    }
    if (!this.settings.customizableTabs || this.settings.readOnly) return;

    const titleId = `calendar-layout-tab-${Craft.randomString(10)}`;
    const inputId = `${titleId}-name`;
    const $form = $("<form>", {
      class: "modal fitted calendar-add-layout-tab",
      "aria-labelledby": titleId,
    }).appendTo(Garnish.$bod);
    const $body = $("<div>", { class: "body" }).appendTo($form);
    $("<h2>", { id: titleId, text: t("New Tab") }).appendTo($body);
    $("<label>", { for: inputId, text: t("Name") }).appendTo($body);
    const $input = $("<input>", {
      id: inputId,
      type: "text",
      class: "text fullwidth",
      required: true,
      value: this.tabGrid.$items.length ? "" : t("Content"),
    }).appendTo($body);
    const $footer = $("<div>", { class: "footer" }).appendTo($form);
    const $buttons = $("<div>", { class: "buttons right" }).appendTo($footer);
    const $cancel = $("<button>", {
      type: "button",
      class: "btn",
      text: t("Cancel"),
    }).appendTo($buttons);
    $("<button>", {
      type: "submit",
      class: "btn submit",
      text: t("Add"),
    }).appendTo($buttons);

    const modal = new Garnish.Modal($form, {
      triggerElement: this.$newTabBtn[0],
      onFadeIn: () => {
        $input[0].focus();
        $input[0].select();
      },
      onFadeOut: () => {
        modal.destroy();
        $form.remove();
      },
    });
    $cancel.on("click", () => modal.hide());
    $form.on("submit", (event) => {
      event.preventDefault();
      const name = $input.val().trim();
      if (!name) {
        $input.val("")[0].reportValidity();
        return;
      }

      // Match Craft’s tab markup, then let the designer register and serialize the tab.
      const $tab = $(
        '<div class="fld-tab"><div class="tabs"><div class="tab sel draggable"></div></div><div class="fld-tabcontent"></div></div>'
      );
      $("<h3>", { class: "fld-tab__name", text: name }).appendTo(
        $tab.find(".tab")
      );
      $("<button>", {
        type: "button",
        class: "btn add icon dashed fullwidth fld-add-btn",
        text: t("Add"),
      }).appendTo($tab.find(".fld-tabcontent"));
      $tab.appendTo(this.$tabContainer);
      this.tabGrid.addItems($tab);
      this.tabDrag.addItems($tab);
      this.initTab($tab).updatePositionInConfig();
      modal.hide();
    });
  };
})();
