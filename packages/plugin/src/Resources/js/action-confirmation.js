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

  Craft.Calendar.confirmSlideoutDiscard = (screen, { dirtySelector, ...confirmation }) => {
    if (!screen) return;

    let pending = false;
    screen.closeMeMaybe = async () => {
      if (!screen.isOpen || pending) return;

      const container = screen.$container[0];
      if (!screen.isDirty() && !(dirtySelector && container.querySelector(dirtySelector))) {
        screen.close();
        return;
      }

      const focused = document.activeElement;
      const trigger = container.contains(focused) ? focused : screen.$cancelBtn[0];
      pending = true;
      try {
        const discard = await Craft.Calendar.confirmAction(trigger, confirmation);
        if (discard && screen.isOpen) screen.close();
      } finally {
        pending = false;
      }
    };
  };

  Craft.Calendar.confirmEventDraftDiscard = (container, confirmation) => {
    if (!container) return;

    let pending = false;
    // Craft adds this button when an editor becomes a provisional draft.
    container.addEventListener("click", async (event) => {
      const trigger = event.target.closest(".discard-changes-btn");
      const editor = $(container).data("elementEditor");
      if (!trigger || !editor?.isFullPage || !editor.settings.isProvisionalDraft || !editor.queue) {
        return;
      }

      event.preventDefault();
      event.stopImmediatePropagation();
      if (pending) return;

      const { draftId } = editor.settings;
      pending = true;
      try {
        if (!(await Craft.Calendar.confirmAction(trigger, confirmation))) return;

        await editor.queue.unshift(() => {
          const settings = editor.settings;
          if (!container.isConnected || !settings.isProvisionalDraft || settings.draftId !== draftId) {
            return Promise.resolve();
          }

          // As in Craft's editor, keep later autosaves queued until the form redirects.
          return new Promise(() => {
            Craft.submitForm(editor.$container, {
              action: "elements/delete-draft",
              redirect: settings.hashedCpEditUrl,
              params: {
                draftId,
                fieldId: settings.fieldId,
                ownerId: settings.ownerId,
                provisional: 1,
              },
            });
          });
        });
      } catch {
        Craft.cp.displayError();
      } finally {
        pending = false;
      }
    }, true);
  };

  Craft.Calendar.confirmOccurrenceReset = (triggerElement, detail) =>
    Craft.Calendar.confirmAction(triggerElement, {
      title: Craft.t("calendar", "Discard occurrence changes?"),
      description: Craft.t("calendar", "This occurrence will use the series settings again."),
      confirmLabel: Craft.t("calendar", "Discard"),
      detail,
    });
})();
