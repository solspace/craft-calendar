/** global: Craft, Garnish, $ */
(() => {
  const t = (message) => Craft.t("calendar", message);
  const pending = new WeakSet();
  const editorSwitch = '[data-ics-action="toggle"]';

  function setSwitchState(trigger, enabled) {
    const lightswitch = $(trigger).data("lightswitch");
    if (enabled) {
      lightswitch.turnOn(true);
    } else {
      lightswitch.turnOff(true);
    }
  }

  function showFeedLink(trigger) {
    const titleId = `calendar-ics-link-${Craft.randomString(10)}`;
    const $container = $("<div>", {
      class: "modal fitted calendar-ics-link-modal",
      "aria-labelledby": titleId,
    }).hide();
    const $layout = $("<div>", { class: "calendar-ics-link-layout" }).appendTo($container);
    const $body = $("<div>", { class: "body" }).appendTo($layout);
    $("<h2>", { id: titleId, text: t("ICS feed link") }).appendTo($body);
    const $input = $("<textarea>", {
      class: "text fullwidth prevent-autofocus",
      rows: 2,
      readonly: true,
      spellcheck: false,
      "aria-labelledby": titleId,
    })
      .val(trigger.dataset.icsCopy)
      .appendTo($body);
    const $status = $("<div>", { class: "light", role: "status" }).appendTo(
      $body
    );
    const $footer = $("<div>", { class: "footer" }).appendTo($layout);
    const $buttons = $("<div>", { class: "buttons right" }).appendTo($footer);
    const $close = $("<button>", {
      type: "button",
      class: "btn",
      text: Craft.t("app", "Close"),
    }).appendTo($buttons);
    const $copy = $("<button>", {
      type: "button",
      class: "btn submit",
      text: Craft.t("app", "Copy"),
    }).appendTo($buttons);

    const selectLink = () => {
      $input[0].focus();
      $input[0].select();
    };
    const modal = new Garnish.Modal($container.appendTo(Garnish.$bod), {
      triggerElement: trigger,
      onFadeOut: () => {
        modal.destroy();
        $container.remove();
      },
    });
    $close.on("click", () => modal.hide());
    $copy.on("click", async () => {
      try {
        await navigator.clipboard.writeText($input.val());
        $status.text(t("Feed link copied."));
      } catch {
        selectLink();
        $status.text(t("Copy the selected link using your keyboard."));
      }
    });
  }

  async function updateFeed(trigger) {
    const editor = trigger.closest("[data-ics-editor]");
    const context = editor ?? trigger.closest("tr");
    if (pending.has(context)) return;

    const enable = editor
      ? trigger.getAttribute("aria-checked") === "false"
      : trigger.dataset.icsAction === "enable";
    pending.add(context);

    try {
      const confirmed = await Craft.Calendar.confirmAction(trigger, {
        title: t(enable ? "Enable ICS feed?" : "Disable ICS feed?"),
        detail: editor ? editor.dataset.calendarName : context.dataset.name,
        description: t(
          enable
            ? "Anyone with the link will be able to subscribe to this calendar."
            : "The existing subscription link will stop working."
        ),
        confirmLabel: t(enable ? "Enable ICS feed" : "Disable feed"),
      });
      if (!confirmed) return;

      trigger.setAttribute("aria-busy", "true");
      const action = enable ? "enable-ics-sharing" : "disable-ics-sharing";
      const { data } = await Craft.sendActionRequest(
        "POST",
        `calendar/calendars/${action}`,
        {
          data: { calendar_id: trigger.dataset.calendarId },
        }
      );
      if (enable ? !data.feedUrl : data.success !== true) {
        throw new Error(data.message);
      }

      if (!editor) {
        window.location.reload();
        return;
      }

      const copyButton = editor.querySelector("[data-ics-copy]");
      setSwitchState(trigger, enable);
      copyButton.dataset.icsCopy = enable ? data.feedUrl : "";
      copyButton.hidden = !enable;
      Craft.cp.displayNotice(
        t(enable ? "ICS feed enabled." : "ICS feed disabled.")
      );
    } catch (error) {
      Craft.cp.displayError(
        error.response?.data?.message ||
          error.message ||
          t("Couldn’t update the ICS feed.")
      );
    } finally {
      trigger.removeAttribute("aria-busy");
      pending.delete(context);
    }
  }

  $(document).on("change", editorSwitch, function () {
    // Only show the new state once the confirmed server update succeeds.
    setSwitchState(this, this.getAttribute("aria-checked") === "false");
    void updateFeed(this);
  });

  document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-ics-action], [data-ics-copy]");
    if (!trigger) return;

    if (trigger.hasAttribute("data-ics-copy")) {
      if (trigger.dataset.icsCopy) showFeedLink(trigger);
    } else if (!trigger.matches(editorSwitch) || event.detail === 0) {
      void updateFeed(trigger);
    }
  });
})();
