/** global: Craft, Garnish, $ */
(() => {
  Craft.Calendar = Craft.Calendar || {};

  Craft.Calendar.confirmAction = (triggerElement, { title, description, confirmLabel, detail }) =>
    new Promise((resolve) => {
      let confirmed = false;
      const titleId = `calendar-action-confirm-${Craft.randomString(10)}`;
      const detailId = `${titleId}-detail`;
      const descriptionId = `${titleId}-description`;
      const $container = $("<div>", {
        class: "modal fitted calendar-action-confirmation",
        "aria-labelledby": titleId,
        "aria-describedby": detail ? `${detailId} ${descriptionId}` : descriptionId,
      }).appendTo(Garnish.$bod);
      const $body = $("<div>", { class: "body" }).appendTo($container);
      $("<h2>", {
        id: titleId,
        text: title,
      }).appendTo($body);
      if (detail) {
        const $detail = $("<p>", { id: detailId }).appendTo($body);
        $("<strong>", { text: detail }).appendTo($detail);
      }
      $("<p>", {
        id: descriptionId,
        class: "light",
        text: description,
      }).appendTo($body);
      const $footer = $("<div>", { class: "footer" }).appendTo($container);
      const $buttons = $("<div>", { class: "buttons right" }).appendTo($footer);
      const $cancel = $("<button>", {
        type: "button",
        class: "btn",
        text: Craft.t("app", "Cancel"),
      }).appendTo($buttons);
      const $discard = $("<button>", {
        type: "button",
        class: "btn submit",
        text: confirmLabel,
      }).appendTo($buttons);

      const modal = new Garnish.Modal($container, {
        triggerElement,
        onFadeIn: () => $cancel.trigger("focus"),
        onHide: () => resolve(confirmed),
        onFadeOut: () => {
          modal.destroy();
          $container.remove();
        },
      });
      $cancel.on("click", () => modal.hide());
      $discard.on("click", () => {
        confirmed = true;
        modal.hide();
      });
    });

  Craft.Calendar.confirmOccurrenceReset = (triggerElement, detail) =>
    Craft.Calendar.confirmAction(triggerElement, {
      title: Craft.t("calendar", "Discard occurrence changes?"),
      description: Craft.t("calendar", "This occurrence will use the series settings again."),
      confirmLabel: Craft.t("calendar", "Discard"),
      detail,
    });
})();
